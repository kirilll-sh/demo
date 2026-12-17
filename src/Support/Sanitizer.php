<?php
declare(strict_types=1);

namespace App\Support;

final class Sanitizer
{
    public static function scalarString(mixed $value, string $default = ''): string
    {
        if (is_string($value) || is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $default;
    }

    public static function stripNewlines(string $text): string
    {
        return trim((string) preg_replace('/[\r\n]+/', ' ', $text));
    }

    public static function formatRuPhone(string $raw): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', $raw);
        if (strlen($digits) !== 11) {
            return null;
        }

        if ($digits[0] === '8') {
            $digits[0] = '7';
        }

        if ($digits[0] === '7') {
            return sprintf(
                '+7 (%s) %s-%s-%s',
                substr($digits, 1, 3),
                substr($digits, 4, 3),
                substr($digits, 7, 2),
                substr($digits, 9, 2)
            );
        }

        return '+' . $digits;
    }

    public static function sanitizeImagePath(string $path): string
    {
        $clean = mb_substr(trim($path), 0, 255);
        $clean = str_replace('\\', '/', $clean);

        if (
            $clean === '' ||
            str_contains($clean, '..') ||
            str_starts_with($clean, '//') ||
            preg_match('/[\x00-\x1F\x7F]/', $clean) === 1 ||
            preg_match('/[\s"\'<>]/', $clean) === 1
        ) {
            return '';
        }

        if (preg_match('/^https:\/\/[^\s"\'<>]+$/', $clean) === 1) {
            return $clean;
        }

        if (preg_match('/^\/?[a-zA-Z0-9_-][a-zA-Z0-9_.\/-]*$/', $clean) === 1) {
            return $clean;
        }

        return '';
    }

    public static function sanitizeCsvCell(?string $value): string
    {
        $str = (string) $value;
        if ($str !== '' && preg_match('/^\s*[=+\-@|%]/', $str) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    public static function escapeHtml(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
