<?php
declare(strict_types=1);

namespace App\Service;

final class TelegramNotifier
{
    /**
     * @return array{ok: bool, error: string, transportError: bool}
     */
    public function send(string $botToken, string $chatId, string $text): array
    {
        $botToken = trim($botToken);
        $chatId = trim($chatId);

        if ($botToken === '' || $chatId === '') {
            return ['ok' => false, 'error' => 'Не заполнен токен бота или Chat ID.', 'transportError' => false];
        }

        if (preg_match('/^\d+:[A-Za-z0-9_-]{20,100}$/', $botToken) !== 1) {
            return ['ok' => false, 'error' => 'Некорректный формат токена Telegram-бота.', 'transportError' => false];
        }

        if (preg_match('/^-?\d+$|^@[A-Za-z0-9_]{5,}$/', $chatId) !== 1) {
            return ['ok' => false, 'error' => 'Некорректный формат Chat ID.', 'transportError' => false];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Расширение PHP cURL недоступно.', 'transportError' => false];
        }

        $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'Не удалось инициализировать cURL.', 'transportError' => true];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'chat_id' => $chatId,
                'text'    => $text,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);

        if (!is_string($response)) {
            $safeErr = str_replace($botToken, '[REDACTED]', $curlErr);
            return ['ok' => false, 'error' => 'cURL error: ' . $safeErr, 'transportError' => true];
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
            return [
                'ok'             => false,
                'error'          => (string) ($decoded['description'] ?? 'Unknown Telegram API error'),
                'transportError' => false,
            ];
        }

        return ['ok' => true, 'error' => '', 'transportError' => false];
    }
}
