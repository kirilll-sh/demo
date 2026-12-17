<?php
declare(strict_types=1);

ini_set('display_errors', '0');

$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
} else {
    spl_autoload_register(static function (string $class): void {
        if (!str_starts_with($class, 'App\\')) {
            return;
        }
        $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4));
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}

use App\Http\RequestContext;
use App\Repository\PricingRepository;
use App\Security\RateLimiter;
use App\Service\TelegramNotifier;
use App\Support\Sanitizer;

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $envHost = getenv('DB_HOST');
    if (is_string($envHost) && $envHost !== '') {
        $cfg = [
            'db_host' => $envHost,
            'db_port' => getenv('DB_PORT') ?: '3306',
            'db_name' => getenv('DB_NAME') ?: 'monolit_kitchen',
            'db_user' => getenv('DB_USER') ?: 'root',
            'db_pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        ];
    } else {
        $configPath = __DIR__ . '/config.php';
        if (!is_file($configPath)) {
            throw new RuntimeException('Файл api/config.php не найден и переменные окружения DB_HOST не заданы.');
        }
        $cfg = require $configPath;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $cfg['db_host'],
        $cfg['db_port'],
        $cfg['db_name']
    );

    $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getClientIp(): string
{
    return RequestContext::clientIp($_SERVER);
}

function scalarString(mixed $value, string $default = ''): string
{
    return Sanitizer::scalarString($value, $default);
}

function stripNewlines(string $text): string
{
    return Sanitizer::stripNewlines($text);
}

function formatRuPhone(string $raw): ?string
{
    return Sanitizer::formatRuPhone($raw);
}

function sanitizeImagePath(string $path): string
{
    return Sanitizer::sanitizeImagePath($path);
}

function loadPricingAndOptions(PDO $pdo, array $defaultPricing = []): array
{
    $loaded = (new PricingRepository($pdo))->load($defaultPricing);
    return [
        'pricing' => $loaded['pricing'],
        'options' => $loaded['options'],
    ];
}

function checkRateLimit(
    string $namespace,
    string $key,
    int $maxRequests,
    int $windowSeconds,
    bool $consume = true,
    bool $failClosed = false
): array {
    return RateLimiter::default(__DIR__)->check($namespace, $key, $maxRequests, $windowSeconds, $consume, $failClosed);
}

function clearRateLimit(string $namespace, string $key): void
{
    RateLimiter::default(__DIR__)->clear($namespace, $key);
}

function sendTelegramMessage(string $botToken, string $chatId, string $text): array
{
    return (new TelegramNotifier())->send($botToken, $chatId, $text);
}

function displayText(string $text): string
{
    return strtr($text, [
        "\u{2014}" => '-',
        "\u{2013}" => '-',
        'Текст CTA-кнопки' => 'Текст кнопки',
        'Заголовок первого экрана (H1)' => 'Главный заголовок',
        'Заголовок вкладки (Title)' => 'Заголовок вкладки',
        'Разброс вилки сметы (±)' => 'Допустимое отклонение цены',
        'Базовый погонный метр кухни' => 'Цена за метр кухни',
        "Монолит Кухни \u{2014} проектирование и производство по размерам" => 'Кухни на заказ в Ижевске | Монолит Кухни',
        "Ежедневно 09:00\u{2013}21:00" => 'Ежедневно с 9:00 до 21:00',
    ]);
}
