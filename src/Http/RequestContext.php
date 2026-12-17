<?php
declare(strict_types=1);

namespace App\Http;

final class RequestContext
{
    /**
     * @param array<string, mixed> $server
     * @param list<string> $trustedProxies
     */
    public static function isTrustedProxy(array $server, array $trustedProxies = []): bool
    {
        $remoteAddr = trim((string) ($server['REMOTE_ADDR'] ?? ''));
        if ($remoteAddr === '') {
            return false;
        }

        $proxies = $trustedProxies !== [] ? $trustedProxies : self::envTrustedProxies();
        return in_array($remoteAddr, $proxies, true);
    }

    /**
     * @param array<string, mixed> $server
     * @param list<string> $trustedProxies
     */
    public static function clientIp(array $server, array $trustedProxies = []): string
    {
        $remoteAddr = trim((string) ($server['REMOTE_ADDR'] ?? ''));
        if (self::isTrustedProxy($server, $trustedProxies)) {
            $realIp = trim((string) ($server['HTTP_X_REAL_IP'] ?? ''));
            if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP) !== false) {
                return $realIp;
            }

            $xff = trim((string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''));
            if ($xff !== '') {
                $parts = array_map('trim', explode(',', $xff));
                foreach ($parts as $candidate) {
                    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) !== false) {
                        return $candidate;
                    }
                }
            }
        }

        return $remoteAddr !== '' ? $remoteAddr : 'unknown';
    }

    /**
     * @param array<string, mixed> $server
     * @param list<string> $trustedProxies
     */
    public static function isHttps(array $server, array $trustedProxies = []): bool
    {
        $https = strtolower(trim((string) ($server['HTTPS'] ?? '')));
        if ($https !== '' && $https !== 'off') {
            return true;
        }

        if ((string) ($server['SERVER_PORT'] ?? '') === '443') {
            return true;
        }

        if (self::isTrustedProxy($server, $trustedProxies)) {
            $proto = strtolower(trim((string) ($server['HTTP_X_FORWARDED_PROTO'] ?? '')));
            if ($proto === 'https') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private static function envTrustedProxies(): array
    {
        $raw = getenv('TRUSTED_PROXIES');
        if (!is_string($raw) || trim($raw) === '') {
            return ['127.0.0.1', '::1'];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            static fn(string $ip): bool => $ip !== ''
        ));
    }
}
