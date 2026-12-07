<?php

namespace App\Services\ProductScraper;

use App\Exceptions\ProductScraper\UnsafeUrlException;

class UrlSafetyValidator
{
    /**
     * @var array<int, string>
     */
    private const array ALLOWED_SCHEMES = ['http', 'https'];

    /**
     * @var array<int, int>
     */
    private const array ALLOWED_PORTS = [80, 443];

    public function __construct(
        private readonly HostIpResolver $hostIpResolver,
    ) {}

    /**
     * Validate that a URL is safe to fetch server-side without SSRF risk.
     *
     * @throws UnsafeUrlException
     */
    public function validate(string $url): void
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            throw new UnsafeUrlException('Malformed URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            throw new UnsafeUrlException('Only HTTP and HTTPS URLs are allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeUrlException('URLs containing credentials are not allowed.');
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], self::ALLOWED_PORTS, true)) {
            throw new UnsafeUrlException('URL port is not allowed.');
        }

        $rawHost = (string) ($parts['host'] ?? '');
        $host = strtolower(rtrim(trim($rawHost, '[]'), '.'));

        if ($host === '' || $this->isBlockedHostname($host)) {
            throw new UnsafeUrlException('URL host is not allowed.');
        }

        $resolvedIps = $this->hostIpResolver->resolve($host);

        if ($resolvedIps === []) {
            throw new UnsafeUrlException('URL host could not be resolved.');
        }

        foreach ($resolvedIps as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new UnsafeUrlException('URL resolves to a non-public IP address.');
            }
        }
    }

    /**
     * Determine whether an IP address is publicly routable.
     */
    public function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return ! $this->isCgnatIpv4($ip);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $packed = @inet_pton($ip);
            if ($packed === false || strlen($packed) !== 16) {
                return false;
            }

            // Guard IPv4-mapped IPv6 addresses (::ffff:0:0/96) against CGNAT and private ranges.
            if (substr($packed, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
                $mappedIpv4 = @inet_ntop(substr($packed, 12, 4));
                if (! is_string($mappedIpv4)) {
                    return false;
                }

                return $this->isPublicIp($mappedIpv4);
            }
        }

        return true;
    }

    /**
     * Check whether a hostname targets local or internal infrastructure.
     */
    private function isBlockedHostname(string $host): bool
    {
        if ($host === 'localhost') {
            return true;
        }

        foreach (['.localhost', '.local', '.internal', '.home.arpa'] as $blockedSuffix) {
            if (str_ends_with($host, $blockedSuffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether an IPv4 address falls inside the RFC 6598 CGNAT range (100.64.0.0/10).
     */
    private function isCgnatIpv4(string $ip): bool
    {
        $long = ip2long($ip);

        if ($long === false) {
            return true;
        }

        return ($long & 0xFFC00000) === 0x64400000;
    }
}
