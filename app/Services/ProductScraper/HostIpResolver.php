<?php

namespace App\Services\ProductScraper;

class HostIpResolver
{
    /**
     * Resolve a hostname or IP literal to its list of IPv4/IPv6 addresses.
     *
     * @return array<int, string>
     */
    public function resolve(string $host): array
    {
        $normalizedHost = trim($host, " \t\n\r\0\x0B[]");

        if ($normalizedHost === '') {
            return [];
        }

        if (filter_var($normalizedHost, FILTER_VALIDATE_IP) !== false) {
            return [$normalizedHost];
        }

        $ips = [];

        $records = @dns_get_record($normalizedHost, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip']) && is_string($record['ip'])) {
                    $ips[] = $record['ip'];
                }

                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $ipv4Records = @gethostbynamel($normalizedHost);
            if (is_array($ipv4Records)) {
                foreach ($ipv4Records as $ip) {
                    if (is_string($ip)) {
                        $ips[] = $ip;
                    }
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
