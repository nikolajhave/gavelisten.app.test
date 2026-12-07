<?php

use App\Exceptions\ProductScraper\ProductScrapeException;
use App\Exceptions\ProductScraper\UnsafeUrlException;
use App\Services\ProductScraper\HostIpResolver;
use App\Services\ProductScraper\ProductHtmlParser;
use App\Services\ProductScraper\ProductScraperService;
use App\Services\ProductScraper\UrlSafetyValidator;
use Illuminate\Support\Facades\Http;

/**
 * Create a deterministic HostIpResolver mapping hostnames to fixed IP addresses.
 *
 * @param  array<string, array<int, string>>  $map
 */
function fakeHostResolver(array $map): HostIpResolver
{
    return new class($map) extends HostIpResolver
    {
        /**
         * @param  array<string, array<int, string>>  $map
         */
        public function __construct(private readonly array $map) {}

        public function resolve(string $host): array
        {
            $normalized = strtolower(trim($host, '[]'));

            if (array_key_exists($normalized, $this->map)) {
                return $this->map[$normalized];
            }

            if (filter_var($normalized, FILTER_VALIDATE_IP) !== false) {
                return [$normalized];
            }

            return [];
        }
    };
}

describe('UrlSafetyValidator', function () {
    test('allows valid public http and https URLs on standard ports', function (string $url) {
        $validator = new UrlSafetyValidator(fakeHostResolver([
            'www.imerco.dk' => ['93.184.216.34'],
            'shop.example.dk' => ['2606:2800:220:1:248:1893:25c8:1946'],
        ]));

        expect(fn () => $validator->validate($url))->not->toThrow(UnsafeUrlException::class);
    })->with([
        'https default port' => ['https://www.imerco.dk/product?id=100'],
        'http port 80' => ['http://www.imerco.dk:80/product'],
        'https port 443' => ['https://shop.example.dk:443/item'],
    ]);

    test('blocks unsafe schemes, credentials, ports, and internal hostnames', function (string $url) {
        $validator = new UrlSafetyValidator(fakeHostResolver([
            'www.imerco.dk' => ['93.184.216.34'],
            'localhost' => ['127.0.0.1'],
            'app.internal' => ['93.184.216.34'],
        ]));

        expect(fn () => $validator->validate($url))->toThrow(UnsafeUrlException::class);
    })->with([
        'file scheme' => ['file:///etc/passwd'],
        'ftp scheme' => ['ftp://www.imerco.dk/file'],
        'javascript scheme' => ['javascript:alert(1)'],
        'userinfo credentials' => ['https://user:pass@www.imerco.dk/product'],
        'non-standard port' => ['https://www.imerco.dk:6379/product'],
        'localhost' => ['http://localhost/admin'],
        'subdomain localhost' => ['http://api.localhost/admin'],
        'dot local' => ['http://printer.local/status'],
        'dot internal' => ['https://app.internal/secret'],
    ]);

    test('blocks private, loopback, link-local, CGNAT, and mapped private IPs', function (string $ip) {
        $validator = new UrlSafetyValidator(fakeHostResolver([
            'evil.example' => [$ip],
        ]));

        expect(fn () => $validator->validate('https://evil.example/product'))
            ->toThrow(UnsafeUrlException::class);
    })->with([
        'ipv4 loopback' => ['127.0.0.1'],
        'ipv4 private 10' => ['10.0.0.5'],
        'ipv4 private 172' => ['172.16.0.1'],
        'ipv4 private 192' => ['192.168.1.10'],
        'cloud metadata link-local' => ['169.254.169.254'],
        'cgnat range' => ['100.64.0.1'],
        'ipv4 zero' => ['0.0.0.0'],
        'ipv6 loopback' => ['::1'],
        'ipv6 unique local' => ['fc00::1'],
        'ipv6 link local' => ['fe80::1'],
        'ipv4-mapped loopback' => ['::ffff:127.0.0.1'],
        'ipv4-mapped cgnat' => ['::ffff:100.64.0.1'],
    ]);

    test('blocks hosts that resolve to both a public and a private IP or no IPs', function () {
        $mixedValidator = new UrlSafetyValidator(fakeHostResolver([
            'dual.example' => ['93.184.216.34', '10.0.0.1'],
            'unresolved.example' => [],
        ]));

        expect(fn () => $mixedValidator->validate('https://dual.example/item'))
            ->toThrow(UnsafeUrlException::class);

        expect(fn () => $mixedValidator->validate('https://unresolved.example/item'))
            ->toThrow(UnsafeUrlException::class);
    });
});

describe('ProductHtmlParser', function () {
    test('extracts JSON-LD Product data and prefers it over Open Graph tags', function () {
        $html = <<<'HTML'
        <!doctype html>
        <html>
        <head>
            <title>Fallback Title - Imerco</title>
            <meta property="og:title" content="OG Barsæt">
            <meta property="og:image" content="https://cdn.imerco.dk/og.jpg">
            <meta property="product:price:amount" content="399.00">
            <script type="application/ld+json">
            {
                "@context": "https://schema.org",
                "@graph": [
                    { "@type": "BreadcrumbList" },
                    {
                        "@type": "Product",
                        "name": "Casa Living Barsæt - 5 dele",
                        "description": "Flot barsæt i rustfrit stål",
                        "image": ["https://cdn.imerco.dk/barsaet-1.jpg", "https://cdn.imerco.dk/barsaet-2.jpg"],
                        "offers": {
                            "@type": "Offer",
                            "price": "299.95",
                            "priceCurrency": "DKK"
                        }
                    }
                ]
            }
            </script>
        </head>
        <body></body>
        </html>
        HTML;

        $product = (new ProductHtmlParser)->parse($html, 'https://www.imerco.dk/barsaet');

        expect($product->title)->toBe('Casa Living Barsæt - 5 dele')
            ->and($product->price)->toBe(299.95)
            ->and($product->editablePrice())->toBe('299,95')
            ->and($product->currency)->toBe('DKK')
            ->and($product->imageUrl)->toBe('https://cdn.imerco.dk/barsaet-1.jpg')
            ->and($product->description)->toBe('Flot barsæt i rustfrit stål')
            ->and($product->hasAnyData())->toBeTrue();
    });

    test('extracts AggregateOffer lowPrice, ProductGroup variants, and priceSpecification', function () {
        $html = <<<'HTML'
        <html>
        <head>
            <script type="application/ld+json">
            {
                "@type": "WebPage",
                "mainEntity": {
                    "@type": "ProductGroup",
                    "name": "Uldtrøje i merino",
                    "image": { "@type": "ImageObject", "url": "/images/merino.webp" },
                    "hasVariant": [
                        {
                            "@type": "Product",
                            "offers": [
                                {
                                    "@type": "Offer",
                                    "availability": "https://schema.org/OutOfStock",
                                    "price": "999.00",
                                    "priceCurrency": "DKK"
                                },
                                {
                                    "@type": "Offer",
                                    "availability": "https://schema.org/InStock",
                                    "priceSpecification": {
                                        "@type": "UnitPriceSpecification",
                                        "price": "749.00",
                                        "priceCurrency": "DKK"
                                    }
                                }
                            ]
                        }
                    ]
                }
            }
            </script>
        </head>
        </html>
        HTML;

        $product = (new ProductHtmlParser)->parse($html, 'https://shop.example.dk/vare/1');

        expect($product->title)->toBe('Uldtrøje i merino')
            ->and($product->price)->toBe(749.0)
            ->and($product->editablePrice())->toBe('749')
            ->and($product->currency)->toBe('DKK')
            ->and($product->imageUrl)->toBe('https://shop.example.dk/images/merino.webp');
    });

    test('falls back to Open Graph, microdata, and title tags when JSON-LD is missing or malformed', function () {
        $html = <<<'HTML'
        <html>
        <head>
            <title>Kaffekværn &amp; Brygger</title>
            <meta property="og:title" content="Wilfa Svart Kaffekværn">
            <meta property="og:image" content="//cdn.shop.dk/wilfa.png">
            <script type="application/ld+json">{ invalid json }</script>
        </head>
        <body>
            <span itemprop="price" content="1.299,50">1.299,50 kr.</span>
            <meta itemprop="priceCurrency" content="DKK">
        </body>
        </html>
        HTML;

        $product = (new ProductHtmlParser)->parse($html, 'https://shop.dk/wilfa');

        expect($product->title)->toBe('Wilfa Svart Kaffekværn')
            ->and($product->price)->toBe(1299.5)
            ->and($product->editablePrice())->toBe('1299,50')
            ->and($product->currency)->toBe('DKK')
            ->and($product->imageUrl)->toBe('https://cdn.shop.dk/wilfa.png');
    });

    test('normalizes Danish and international price formats accurately', function (mixed $raw, ?float $expected) {
        $parser = new ProductHtmlParser;

        expect($parser->normalizePrice($raw))->toBe($expected);
    })->with([
        'integer' => [299, 299.0],
        'float' => [299.95, 299.95],
        'dot decimal' => ['299.95', 299.95],
        'comma decimal' => ['299,95', 299.95],
        'danish thousand and comma decimal' => ['1.299,00', 1299.0],
        'us thousand and dot decimal' => ['1,299.95', 1299.95],
        'danish shorthand dash' => ['499,-', 499.0],
        'danish shorthand with currency' => ['499,- kr.', 499.0],
        'danish dot thousands only' => ['1.299', 1299.0],
        'space thousands with currency' => ['1 299,50 kr.', 1299.5],
        'negative price rejected' => ['-50', null],
        'non numeric rejected' => ['Gratis fragt', null],
    ]);

    test('converts non-UTF-8 charsets like ISO-8859-1 preserving Danish characters', function () {
        $utf8Html = '<html><head><title>Rødgrød med fløde</title></head></html>';
        $latin1Html = mb_convert_encoding($utf8Html, 'ISO-8859-1', 'UTF-8');

        $product = (new ProductHtmlParser)->parse($latin1Html, 'https://shop.dk/dessert', 'ISO-8859-1');

        expect($product->title)->toBe('Rødgrød med fløde');
    });
});

describe('ProductScraperService', function () {
    test('follows safe redirects and parses the destination product page', function () {
        Http::preventStrayRequests();
        Http::fake([
            'https://short.example.dk/abc' => Http::response('', 302, [
                'Location' => '/products/lego-set',
            ]),
            'https://short.example.dk/products/lego-set' => Http::response(
                '<html><head><meta property="og:title" content="LEGO Technic Bil"><meta property="product:price:amount" content="899.00"></head></html>',
                200,
                ['Content-Type' => 'text/html; charset=utf-8'],
            ),
        ]);

        $service = new ProductScraperService(
            new UrlSafetyValidator(fakeHostResolver(['short.example.dk' => ['93.184.216.34']])),
            new ProductHtmlParser,
        );

        $product = $service->scrape('https://short.example.dk/abc');

        expect($product->url)->toBe('https://short.example.dk/products/lego-set')
            ->and($product->title)->toBe('LEGO Technic Bil')
            ->and($product->price)->toBe(899.0);
    });

    test('blocks redirects from a public host to a private metadata endpoint', function () {
        Http::preventStrayRequests();
        Http::fake([
            'https://public.example.dk/go' => Http::response('', 302, [
                'Location' => 'http://169.254.169.254/latest/meta-data/',
            ]),
        ]);

        $service = new ProductScraperService(
            new UrlSafetyValidator(fakeHostResolver(['public.example.dk' => ['93.184.216.34']])),
            new ProductHtmlParser,
        );

        expect(fn () => $service->scrape('https://public.example.dk/go'))
            ->toThrow(UnsafeUrlException::class);
    });

    test('throws ProductScrapeException on HTTP errors, non-HTML responses, or connection failures', function () {
        Http::preventStrayRequests();
        Http::fake([
            'https://shop.example.dk/blocked' => Http::response('Forbidden', 403),
            'https://shop.example.dk/manual.pdf' => Http::response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf']),
            'https://shop.example.dk/timeout' => Http::failedConnection(),
        ]);

        $service = new ProductScraperService(
            new UrlSafetyValidator(fakeHostResolver(['shop.example.dk' => ['93.184.216.34']])),
            new ProductHtmlParser,
        );

        expect(fn () => $service->scrape('https://shop.example.dk/blocked'))
            ->toThrow(ProductScrapeException::class);

        expect(fn () => $service->scrape('https://shop.example.dk/manual.pdf'))
            ->toThrow(ProductScrapeException::class);

        expect(fn () => $service->scrape('https://shop.example.dk/timeout'))
            ->toThrow(ProductScrapeException::class);
    });

    test('throws ProductScrapeException when redirect chain exceeds limit', function () {
        Http::preventStrayRequests();
        Http::fake([
            'https://loop.example.dk/*' => Http::response('', 302, ['Location' => 'https://loop.example.dk/next']),
        ]);

        $service = new ProductScraperService(
            new UrlSafetyValidator(fakeHostResolver(['loop.example.dk' => ['93.184.216.34']])),
            new ProductHtmlParser,
        );

        expect(fn () => $service->scrape('https://loop.example.dk/start'))
            ->toThrow(ProductScrapeException::class);
    });
});
