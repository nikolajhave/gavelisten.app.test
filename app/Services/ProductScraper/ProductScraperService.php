<?php

namespace App\Services\ProductScraper;

use App\Exceptions\ProductScraper\ProductScrapeException;
use App\Exceptions\ProductScraper\UnsafeUrlException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ProductScraperService
{
    private const int MAX_REDIRECTS = 5;

    private const int CONNECT_TIMEOUT_SECONDS = 3;

    private const int TIMEOUT_SECONDS = 6;

    private const int MAX_BODY_BYTES = 2 * 1024 * 1024;

    /**
     * @var array<int, int>
     */
    private const array REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    public function __construct(
        private readonly UrlSafetyValidator $urlSafetyValidator,
        private readonly ProductHtmlParser $htmlParser,
    ) {}

    /**
     * Fetch a product page safely and extract structured metadata.
     *
     * @throws UnsafeUrlException
     * @throws ProductScrapeException
     */
    public function scrape(string $url): ScrapedProduct
    {
        $currentUrl = trim($url);
        $response = null;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $this->urlSafetyValidator->validate($currentUrl);

            $response = $this->sendRequest($currentUrl);

            if (! in_array($response->status(), self::REDIRECT_STATUSES, true)) {
                break;
            }

            $location = trim($response->header('Location'));
            if ($location === '') {
                throw new ProductScrapeException('Redirect response missing Location header.');
            }

            if ($hop === self::MAX_REDIRECTS) {
                throw new ProductScrapeException('Too many redirects while fetching product URL.');
            }

            $currentUrl = $this->resolveRedirectUrl($location, $currentUrl);
        }

        if ($response === null || ! $response->successful()) {
            $status = $response?->status() ?? 0;

            throw new ProductScrapeException("Failed to fetch product page (HTTP {$status}).");
        }

        $contentType = $response->header('Content-Type');
        if ($contentType !== '' && ! $this->isHtmlContentType($contentType)) {
            throw new ProductScrapeException('Fetched resource is not an HTML document.');
        }

        $body = $response->body();
        if (strlen($body) > self::MAX_BODY_BYTES) {
            $body = substr($body, 0, self::MAX_BODY_BYTES);
        }

        return $this->htmlParser->parse(
            html: $body,
            url: $currentUrl,
            charset: $this->extractCharset($contentType),
        );
    }

    /**
     * Send a single non-redirecting HTTP GET request with browser-like headers and tight timeouts.
     *
     * @throws ProductScrapeException
     */
    private function sendRequest(string $url): Response
    {
        try {
            return Http::withoutRedirecting()
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'da-DK,da;q=0.9,en-US;q=0.8,en;q=0.7',
                ])
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new ProductScrapeException('Could not connect to product URL.', previous: $exception);
        }
    }

    /**
     * Resolve a redirect Location header against the current request URL.
     *
     * @throws UnsafeUrlException
     */
    private function resolveRedirectUrl(string $location, string $currentUrl): string
    {
        if (preg_match('#^[a-z][a-z0-9+\-.]*://#i', $location) === 1) {
            return $location;
        }

        $base = parse_url($currentUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            throw new UnsafeUrlException('Invalid redirect base URL.');
        }

        $scheme = strtolower((string) $base['scheme']);
        $host = (string) $base['host'];
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        if (str_starts_with($location, '//')) {
            return "{$scheme}:{$location}";
        }

        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$port}{$location}";
        }

        $basePath = (string) ($base['path'] ?? '/');
        $directory = str_contains($basePath, '/')
            ? substr($basePath, 0, (int) strrpos($basePath, '/') + 1)
            : '/';

        return "{$scheme}://{$host}{$port}{$directory}{$location}";
    }

    /**
     * Check whether the Content-Type header represents an HTML response.
     */
    private function isHtmlContentType(string $contentType): bool
    {
        $mimeType = strtolower(trim(explode(';', $contentType)[0]));

        return in_array($mimeType, ['text/html', 'application/xhtml+xml', 'text/plain'], true);
    }

    /**
     * Extract the charset parameter from a Content-Type header if present.
     */
    private function extractCharset(string $contentType): ?string
    {
        if (preg_match('/charset\s*=\s*["\']?([^"\'\s;]+)/i', $contentType, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
