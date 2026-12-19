<?php

namespace App\Services\AiNewsroom;

use App\Services\AiNewsroom\Contracts\DnsResolverInterface;

class PhpDnsResolver implements DnsResolverInterface
{
    /**
     * @return array<int, string>
     */
    public function resolve(string $host): array
    {
        $normalizedHost = rtrim(strtolower(trim($host)), '.');
        if ($normalizedHost === '') {
            return [];
        }

        $ips = [];

        $aRecords = @dns_get_record($normalizedHost, DNS_A);
        if (is_array($aRecords)) {
            foreach ($aRecords as $record) {
                if (! empty($record['ip']) && filter_var($record['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ips[] = $record['ip'];
                }
            }
        }

        $aaaaRecords = @dns_get_record($normalizedHost, DNS_AAAA);
        if (is_array($aaaaRecords)) {
            foreach ($aaaaRecords as $record) {
                if (! empty($record['ipv6']) && filter_var($record['ipv6'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_values(array_unique($ips));
    }
}
