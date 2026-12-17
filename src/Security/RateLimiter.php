<?php
declare(strict_types=1);

namespace App\Security;

final class RateLimiter
{
    public function __construct(private readonly string $storageDir)
    {
    }

    public static function default(string $saltPath): self
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'monolit_rl_' . substr(hash('sha256', $saltPath), 0, 12);
        return new self($dir);
    }

    /**
     * @return array{allowed: bool, retryAfter: int}
     */
    public function check(
        string $namespace,
        string $key,
        int $maxRequests,
        int $windowSeconds,
        bool $consume = true,
        bool $failClosed = false
    ): array {
        $dir = $this->ensureDir();
        if ($dir === null) {
            return $failClosed
                ? ['allowed' => false, 'retryAfter' => 30]
                : ['allowed' => true, 'retryAfter' => 0];
        }

        $file = $dir . DIRECTORY_SEPARATOR . 'monolit_rl_' . $namespace . '_' . sha1($key) . '.json';
        $now = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return $failClosed
                ? ['allowed' => false, 'retryAfter' => 30]
                : ['allowed' => true, 'retryAfter' => 0];
        }

        $allowed = !$failClosed;
        $retryAfter = $failClosed ? 30 : 0;

        if (flock($fp, LOCK_EX)) {
            $allowed = true;
            $retryAfter = 0;

            $raw = stream_get_contents($fp);
            $decoded = $raw !== false && $raw !== '' ? json_decode($raw, true) : null;
            /** @var list<int> $timestamps */
            $timestamps = [];
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                        $timestamps[] = $ts;
                    }
                }
            }

            if ($timestamps !== [] && count($timestamps) >= $maxRequests) {
                $allowed = false;
                $oldest = min($timestamps);
                $retryAfter = max(1, $windowSeconds - ($now - $oldest));
            } elseif ($consume) {
                $timestamps[] = $now;
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, (string) json_encode($timestamps));
                fflush($fp);
            }

            flock($fp, LOCK_UN);
        }

        fclose($fp);

        if (random_int(1, 50) === 1) {
            $this->pruneStaleFiles($dir, $now);
        }

        return ['allowed' => $allowed, 'retryAfter' => $retryAfter];
    }

    public function clear(string $namespace, string $key): void
    {
        $dir = $this->ensureDir();
        if ($dir === null) {
            return;
        }

        $file = $dir . DIRECTORY_SEPARATOR . 'monolit_rl_' . $namespace . '_' . sha1($key) . '.json';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function ensureDir(): ?string
    {
        if (!is_dir($this->storageDir)) {
            if (!@mkdir($this->storageDir, 0700, true) && !is_dir($this->storageDir)) {
                return null;
            }
        }
        if (is_link($this->storageDir) || !is_dir($this->storageDir)) {
            return null;
        }

        return $this->storageDir;
    }

    private function pruneStaleFiles(string $dir, int $now): void
    {
        $files = @glob($dir . DIRECTORY_SEPARATOR . 'monolit_rl_*.json');
        if (!is_array($files)) {
            return;
        }
        foreach ($files as $rlFile) {
            $mtime = @filemtime($rlFile);
            if ($mtime !== false && ($now - $mtime) > 3600) {
                @unlink($rlFile);
            }
        }
    }
}
