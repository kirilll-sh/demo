<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Security\RateLimiter;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'monolit_rl_test_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            foreach ((array) glob($this->tmpDir . DIRECTORY_SEPARATOR . '*') as $file) {
                if (is_string($file) && is_file($file)) {
                    @unlink($file);
                }
            }
            @rmdir($this->tmpDir);
        }
    }

    public function testBlocksRequestsOverLimitAndAllowsAfterClear(): void
    {
        $limiter = new RateLimiter($this->tmpDir);

        self::assertTrue($limiter->check('test', 'client-1', 2, 60)['allowed']);
        self::assertTrue($limiter->check('test', 'client-1', 2, 60)['allowed']);

        $blocked = $limiter->check('test', 'client-1', 2, 60);
        self::assertFalse($blocked['allowed']);
        self::assertGreaterThan(0, $blocked['retryAfter']);

        $limiter->clear('test', 'client-1');
        self::assertTrue($limiter->check('test', 'client-1', 2, 60)['allowed']);
    }
}
