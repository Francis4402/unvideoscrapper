<?php

namespace App\Support;

/**
 * Small helpers that stop the server-side proxies from being used as an
 * SSRF gateway (internal services, cloud metadata, LAN hosts).
 */
class SafeUrl
{
    /**
     * Return true only for absolute http(s) URLs that resolve to public IPs.
     */
    public static function isPublicHttpUrl(string $url): bool
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = trim(strtolower($parts['host']), '[]');

        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
            return false;
        }

        // Resolve the hostname and reject anything that is not a public address.
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            $public = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );

            if ($public === false) {
                return false;
            }
        }

        return true;
    }
}
