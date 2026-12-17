<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Http\RequestContext;
use PHPUnit\Framework\TestCase;

final class RequestContextTest extends TestCase
{
    public function testExtractsRealIpAndHttpsFromTrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR'            => '127.0.0.1',
            'HTTP_X_REAL_IP'         => '203.0.113.42',
            'HTTP_X_FORWARDED_FOR'   => '1.2.3.4, 203.0.113.42',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ];

        self::assertSame('203.0.113.42', RequestContext::clientIp($server, ['127.0.0.1']));
        self::assertTrue(RequestContext::isHttps($server, ['127.0.0.1']));
    }

    public function testIgnoresSpoofedProxyHeadersFromUntrustedClient(): void
    {
        $server = [
            'REMOTE_ADDR'            => '192.168.3.50',
            'HTTP_X_REAL_IP'         => '8.8.8.8',
            'HTTP_X_FORWARDED_FOR'   => '8.8.8.8',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ];

        self::assertSame('192.168.3.50', RequestContext::clientIp($server, ['127.0.0.1']));
        self::assertFalse(RequestContext::isHttps($server, ['127.0.0.1']));
    }
}
