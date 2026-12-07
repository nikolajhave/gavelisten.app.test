<?php

namespace App\Services\ProductScraper;

use Dom\Element;
use Dom\HTMLDocument;
use Throwable;

class ProductHtmlParser
{
    private const int MAX_TITLE_LENGTH = 255;

    private const int MAX_DESCRIPTION_LENGTH = 1000;

    private const float MAX_PRICE = 9999999.99;

    /**
     * Extract product metadata from an HTML document using JSON-LD, Open Graph, microdata, and title tags.
     */
    public function parse(string $html, string $url, ?string $charset = null): ScrapedProduct
    {
        $trimmedHtml = trim($html);
        if ($trimmedHtml === '') {
            return new ScrapedProduct(url: $url);
        }

        $utf8Html = $this->convertToUtf8($trimmedHtml, $charset);

        try {
            $dom = HTMLDocument::createFromString($utf8Html, LIBXML_NOERROR | LIBXML_COMPACT, 'UTF-8');
        } catch (Throwable) {
            return new ScrapedProduct(url: $url);
        }

        $title = $this->firstMetaContent($dom, [
            'meta[property="og:title"]',
            'meta[name="og:title"]',
            'meta[name="twitter:title"]',
            'meta[property="twitter:title"]',
        ]) ?? $this->queryText($dom, 'title');

        $imageUrl = $this->firstMetaContent($dom, [
            'meta[property="og:image"]',
            'meta[property="og:image:secure_url"]',
            'meta[name="twitter:image"]',
            'meta[property="twitter:image"]',
        ]);

        $description = $this->firstMetaContent($dom, [
            'meta[property="og:description"]',
            'meta[name="description"]',
            'meta[name="twitter:description"]',
        ]);

        $rawPrice = $this->firstMetaContent($dom, [
            'meta[property="product:price:amount"]',
            'meta[property="og:price:amount"]',
            'meta[name="product:price:amount"]',
        ]) ?? $this->extractMicrodataValue($dom, '[itemprop="price"]');

        $rawCurrency = $this->firstMetaContent($dom, [
            'meta[property="product:price:currency"]',
            'meta[property="og:price:currency"]',
            'meta[name="product:price:currency"]',
        ]) ?? $this->extractMicrodataValue($dom, '[itemprop="priceCurrency"]');

        $price = $this->normalizePrice($rawPrice);
        $currency = $this->normalizeCurrency($rawCurrency);

        $jsonLdProduct = $this->extractJsonLdProduct($dom);

        if ($jsonLdProduct !== null) {
            if ($jsonLdProduct['title'] !== null) {
                $title = $jsonLdProduct['title'];
            }

            if ($jsonLdProduct['image'] !== null) {
                $imageUrl = $jsonLdProduct['image'];
            }

            if ($jsonLdProduct['description'] !== null) {
                $description = $jsonLdProduct['description'];
            }

            if ($jsonLdProduct['price'] !== null) {
                $price = $jsonLdProduct['price'];
            }

            if ($jsonLdProduct['currency'] !== null) {
                $currency = $jsonLdProduct['currency'];
            }
        }

        return new ScrapedProduct(
            url: $url,
            title: $this->cleanText($title, self::MAX_TITLE_LENGTH),
            price: $price,
            currency: $currency,
            imageUrl: $this->resolveUrl($imageUrl, $url),
            description: $this->cleanText($description, self::MAX_DESCRIPTION_LENGTH),
        );
    }

    /**
     * Extract product metadata from JSON-LD script blocks if a Product or ProductGroup node is present.
     *
     * @return array{title: ?string, price: ?float, currency: ?string, image: ?string, description: ?string}|null
     */
    private function extractJsonLdProduct(HTMLDocument $dom): ?array
    {
        $title = null;
        $price = null;
        $currency = null;
        $image = null;
        $description = null;
        $foundProduct = false;

        foreach ($dom->querySelectorAll('script') as $script) {
            if (! $script instanceof Element) {
                continue;
            }

            $type = strtolower(trim((string) $script->getAttribute('type')));
            if (! str_contains($type, 'ld+json')) {
                continue;
            }

            $decoded = $this->decodeJsonLd($script->textContent);
            if ($decoded === null) {
                continue;
            }

            $product = $this->findProductNode($decoded);
            if ($product === null) {
                continue;
            }

            $foundProduct = true;

            if ($title === null && isset($product['name']) && is_string($product['name']) && trim($product['name']) !== '') {
                $title = $product['name'];
            }

            if ($image === null && isset($product['image'])) {
                $image = $this->extractImageUrl($product['image']);
            }

            if ($description === null && isset($product['description']) && is_string($product['description']) && trim($product['description']) !== '') {
                $description = $product['description'];
            }

            if ($price === null) {
                $offerData = $this->extractOfferPriceAndCurrency($product['offers'] ?? null);

                if ($offerData['price'] === null && isset($product['hasVariant'])) {
                    $offerData = $this->extractVariantOfferData($product['hasVariant']);
                }

                if ($offerData['price'] !== null) {
                    $price = $offerData['price'];
                }

                if ($currency === null && $offerData['currency'] !== null) {
                    $currency = $offerData['currency'];
                }
            }
        }

        if (! $foundProduct) {
            return null;
        }

        return [
            'title' => $title,
            'price' => $price,
            'currency' => $currency,
            'image' => $image,
            'description' => $description,
        ];
    }

    /**
     * Decode a JSON-LD script payload safely, stripping comments or CDATA wrappers if present.
     *
     * @return array<mixed>|null
     */
    private function decodeJsonLd(string $raw): ?array
    {
        $cleaned = trim($raw);
        if ($cleaned === '') {
            return null;
        }

        $cleaned = (string) preg_replace('/^\s*(?:<!--|\/\*\s*<!\[CDATA\[\s*\*\/|\/\/<!\[CDATA\[)/', '', $cleaned);
        $cleaned = (string) preg_replace('/(?:-->|\/\*\s*\]\]>\s*\*\/|\/\/\]\]>)\s*$/', '', $cleaned);
        $cleaned = trim($cleaned);

        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            $sanitized = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $cleaned);
            $decoded = json_decode($sanitized, true);
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Find the primary Product or ProductGroup node in a decoded JSON-LD structure.
     *
     * @param  array<mixed>  $node
     * @return array<string, mixed>|null
     */
    private function findProductNode(array $node): ?array
    {
        if (array_is_list($node)) {
            foreach ($node as $item) {
                if (is_array($item)) {
                    $found = $this->findProductNode($item);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }

            return null;
        }

        if ($this->isProductType($node['@type'] ?? null)) {
            return $node;
        }

        if (isset($node['@graph']) && is_array($node['@graph'])) {
            $found = $this->findProductNode($node['@graph']);
            if ($found !== null) {
                return $found;
            }
        }

        if (isset($node['mainEntity']) && is_array($node['mainEntity'])) {
            $found = $this->findProductNode($node['mainEntity']);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Determine whether a JSON-LD @type value represents a Product or ProductGroup.
     */
    private function isProductType(mixed $type): bool
    {
        $types = is_array($type) ? $type : [$type];

        foreach ($types as $entry) {
            if (! is_string($entry)) {
                continue;
            }

            $normalized = strtolower(basename(str_replace('\\', '/', $entry)));
            if (in_array($normalized, ['product', 'productgroup', 'individualproduct'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract offer price and currency from ProductGroup hasVariant items.
     *
     * @return array{price: ?float, currency: ?string}
     */
    private function extractVariantOfferData(mixed $variants): array
    {
        if (! is_array($variants)) {
            return ['price' => null, 'currency' => null];
        }

        $variantList = array_is_list($variants) ? $variants : [$variants];

        foreach ($variantList as $variant) {
            if (! is_array($variant) || ! isset($variant['offers'])) {
                continue;
            }

            $offerData = $this->extractOfferPriceAndCurrency($variant['offers']);
            if ($offerData['price'] !== null) {
                return $offerData;
            }
        }

        return ['price' => null, 'currency' => null];
    }

    /**
     * Extract the best price and currency from JSON-LD offers (Offer, AggregateOffer, or list).
     *
     * @return array{price: ?float, currency: ?string}
     */
    private function extractOfferPriceAndCurrency(mixed $offers): array
    {
        if (! is_array($offers)) {
            return ['price' => null, 'currency' => null];
        }

        $offerList = array_is_list($offers) ? $offers : [$offers];
        $fallback = ['price' => null, 'currency' => null];

        foreach ($offerList as $offer) {
            if (! is_array($offer)) {
                continue;
            }

            $extracted = $this->extractSingleOfferData($offer);
            if ($extracted['price'] === null) {
                continue;
            }

            $availability = strtolower((string) ($offer['availability'] ?? ''));
            if (str_contains($availability, 'instock')) {
                return $extracted;
            }

            if ($fallback['price'] === null) {
                $fallback = $extracted;
            }
        }

        return $fallback;
    }

    /**
     * Extract price and currency from a single Offer or AggregateOffer array.
     *
     * @param  array<string, mixed>  $offer
     * @return array{price: ?float, currency: ?string}
     */
    private function extractSingleOfferData(array $offer): array
    {
        $currency = $this->normalizeCurrency(is_string($offer['priceCurrency'] ?? null) ? $offer['priceCurrency'] : null);

        foreach (['price', 'lowPrice'] as $priceKey) {
            if (array_key_exists($priceKey, $offer)) {
                $price = $this->normalizePrice($offer[$priceKey]);
                if ($price !== null) {
                    return ['price' => $price, 'currency' => $currency];
                }
            }
        }

        if (isset($offer['priceSpecification']) && is_array($offer['priceSpecification'])) {
            $specs = array_is_list($offer['priceSpecification'])
                ? $offer['priceSpecification']
                : [$offer['priceSpecification']];

            foreach ($specs as $spec) {
                if (! is_array($spec)) {
                    continue;
                }

                $specCurrency = $this->normalizeCurrency(
                    is_string($spec['priceCurrency'] ?? null) ? $spec['priceCurrency'] : null
                ) ?? $currency;

                foreach (['price', 'minPrice'] as $specKey) {
                    if (array_key_exists($specKey, $spec)) {
                        $price = $this->normalizePrice($spec[$specKey]);
                        if ($price !== null) {
                            return ['price' => $price, 'currency' => $specCurrency];
                        }
                    }
                }
            }
        }

        if (isset($offer['offers']) && is_array($offer['offers'])) {
            $nested = $this->extractOfferPriceAndCurrency($offer['offers']);
            if ($nested['price'] !== null) {
                return [
                    'price' => $nested['price'],
                    'currency' => $nested['currency'] ?? $currency,
                ];
            }
        }

        return ['price' => null, 'currency' => $currency];
    }

    /**
     * Extract the first image URL from a JSON-LD image field (string, list, or ImageObject).
     */
    private function extractImageUrl(mixed $image): ?string
    {
        if (is_string($image) && trim($image) !== '') {
            return trim($image);
        }

        if (! is_array($image)) {
            return null;
        }

        if (array_is_list($image)) {
            foreach ($image as $item) {
                $extracted = $this->extractImageUrl($item);
                if ($extracted !== null) {
                    return $extracted;
                }
            }

            return null;
        }

        foreach (['url', 'contentUrl'] as $key) {
            if (isset($image[$key]) && is_string($image[$key]) && trim($image[$key]) !== '') {
                return trim($image[$key]);
            }
        }

        return null;
    }

    /**
     * Normalize a raw price string or number into a float (rounded to 2 decimals).
     */
    public function normalizePrice(mixed $raw): ?float
    {
        if ($raw === null || is_bool($raw) || is_array($raw) || is_object($raw)) {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            $value = round((float) $raw, 2);

            return (is_finite($value) && $value >= 0 && $value <= self::MAX_PRICE) ? $value : null;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        // Convert Danish shorthand like "499,-" or "499,–" to "499".
        $text = (string) preg_replace('/[,.]\s*[-–—]\s*(?=\D*$)/u', '', $text);

        if (preg_match('/(?:^|[^\d,.\w])-\s*\d/u', $text) === 1) {
            return null;
        }

        if (! preg_match('/\d[\d\s.,\x{00A0}]*\d|\d/u', $text, $match)) {
            return null;
        }

        $number = (string) preg_replace('/[\s\x{00A0}]+/u', '', $match[0]);

        $hasDot = str_contains($number, '.');
        $hasComma = str_contains($number, ',');

        if ($hasDot && $hasComma) {
            $lastDot = strrpos($number, '.');
            $lastComma = strrpos($number, ',');

            if ($lastComma > $lastDot) {
                // European format: 1.299,95
                $number = str_replace('.', '', $number);
                $number = str_replace(',', '.', $number);
            } else {
                // US/UK format: 1,299.95
                $number = str_replace(',', '', $number);
            }
        } elseif ($hasComma) {
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $number)) {
                $number = str_replace(',', '', $number);
            } elseif (substr_count($number, ',') === 1) {
                $number = str_replace(',', '.', $number);
            } else {
                return null;
            }
        } elseif ($hasDot) {
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $number)) {
                $number = str_replace('.', '', $number);
            } elseif (substr_count($number, '.') > 1) {
                return null;
            }
        }

        if (! is_numeric($number)) {
            return null;
        }

        $value = round((float) $number, 2);

        return (is_finite($value) && $value >= 0 && $value <= self::MAX_PRICE) ? $value : null;
    }

    /**
     * Normalize a currency string to an uppercase 3-letter ISO code when possible.
     */
    private function normalizeCurrency(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = strtoupper(trim($raw));
        if ($cleaned === '') {
            return null;
        }

        if (in_array($cleaned, ['KR', 'KR.', 'DKK'], true)) {
            return 'DKK';
        }

        if ($cleaned === '€') {
            return 'EUR';
        }

        if ($cleaned === '$') {
            return 'USD';
        }

        if ($cleaned === '£') {
            return 'GBP';
        }

        return preg_match('/^[A-Z]{3}$/', $cleaned) === 1 ? $cleaned : null;
    }

    /**
     * Return the first non-empty meta tag content matching the provided CSS selectors.
     *
     * @param  array<int, string>  $selectors
     */
    private function firstMetaContent(HTMLDocument $dom, array $selectors): ?string
    {
        foreach ($selectors as $selector) {
            $element = $dom->querySelector($selector);
            if (! $element instanceof Element) {
                continue;
            }

            $content = trim((string) $element->getAttribute('content'));
            if ($content !== '') {
                return $content;
            }
        }

        return null;
    }

    /**
     * Extract text content from the first element matching the CSS selector.
     */
    private function queryText(HTMLDocument $dom, string $selector): ?string
    {
        $element = $dom->querySelector($selector);
        if (! $element instanceof Element) {
            return null;
        }

        $text = trim($element->textContent);

        return $text !== '' ? $text : null;
    }

    /**
     * Extract a Schema.org microdata value from an element's content attribute or inner text.
     */
    private function extractMicrodataValue(HTMLDocument $dom, string $selector): ?string
    {
        $element = $dom->querySelector($selector);
        if (! $element instanceof Element) {
            return null;
        }

        $content = trim((string) $element->getAttribute('content'));
        if ($content !== '') {
            return $content;
        }

        $text = trim($element->textContent);

        return $text !== '' ? $text : null;
    }

    /**
     * Clean extracted text by decoding entities, stripping tags, collapsing whitespace, and capping length.
     */
    private function cleanText(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $decoded = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) preg_replace('/\s+/u', ' ', $decoded));

        if ($normalized === '') {
            return null;
        }

        if (mb_strlen($normalized, 'UTF-8') > $maxLength) {
            return rtrim(mb_substr($normalized, 0, $maxLength, 'UTF-8'));
        }

        return $normalized;
    }

    /**
     * Resolve a relative or protocol-relative URL against the page URL.
     */
    private function resolveUrl(?string $candidate, string $baseUrl): ?string
    {
        if ($candidate === null) {
            return null;
        }

        $trimmed = trim($candidate);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $trimmed) === 1) {
            return $trimmed;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        $scheme = strtolower((string) $base['scheme']);
        $host = (string) $base['host'];
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        if (str_starts_with($trimmed, '//')) {
            return "{$scheme}:{$trimmed}";
        }

        if (str_starts_with($trimmed, '/')) {
            return "{$scheme}://{$host}{$port}{$trimmed}";
        }

        $basePath = (string) ($base['path'] ?? '/');
        $directory = str_contains($basePath, '/')
            ? substr($basePath, 0, (int) strrpos($basePath, '/') + 1)
            : '/';

        return "{$scheme}://{$host}{$port}{$directory}{$trimmed}";
    }

    /**
     * Convert non-UTF-8 HTML payloads into UTF-8 before parsing.
     */
    private function convertToUtf8(string $html, ?string $charset): string
    {
        if ($charset !== null) {
            $normalizedCharset = strtoupper(trim($charset, " \t\n\r\0\x0B\"'"));
            if ($normalizedCharset !== '' && ! in_array($normalizedCharset, ['UTF-8', 'UTF8'], true)) {
                try {
                    $converted = @mb_convert_encoding($html, 'UTF-8', $normalizedCharset);
                    if (is_string($converted) && $converted !== '') {
                        return $converted;
                    }
                } catch (Throwable) {
                    // Fall through to UTF-8 validation below.
                }
            }
        }

        if (! mb_check_encoding($html, 'UTF-8')) {
            $converted = @mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        return $html;
    }
}
