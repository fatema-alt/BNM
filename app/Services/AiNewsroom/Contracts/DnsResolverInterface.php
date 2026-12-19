<?php

namespace App\Services\AiNewsroom\Contracts;

interface DnsResolverInterface
{
    /**
     * Resolve all IPv4 (A) and IPv6 (AAAA) addresses for a hostname.
     *
     * @return array<int, string>
     */
    public function resolve(string $host): array;
}
