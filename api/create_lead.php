<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

use App\Repository\LeadRepository;
use App\Repository\PricingRepository;
use App\Service\PricingCalculator;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if (stripos($contentType, 'application/json') !== 0) {
    sendJson(['ok' => false, 'error' => 'Unsupported Media Type'], 415);
}

$origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($origin !== '') {
    $originParts = parse_url($origin);
    $originHost = isset($originParts['host']) ? strtolower($originParts['host']) : '';
    if (isset($originParts['port'])) {
        $originHost .= ':' . $originParts['port'];
    }
    $serverHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($originHost === '' || $serverHost === '' || $originHost !== $serverHost) {
        sendJson(['ok' => false, 'error' => 'Forbidden origin'], 403);
    }
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 16384) {
    sendJson(['ok' => false, 'error' => 'Превышен допустимый размер запроса'], 413);
}

$data = json_decode($raw, true);
if (!is_array($data)) {
    sendJson(['ok' => false, 'error' => 'Некорректный формат данных'], 400);
}

if (trim(scalarString($data['website'] ?? null)) !== '') {
    sendJson(['ok' => true, 'orderCode' => 'МК-' . random_int(1000, 9999)], 201);
}

$rl = checkRateLimit('lead', getClientIp(), 5, 600, true);
if (!$rl['allowed']) {
    sendJson(['ok' => false, 'error' => 'Слишком много заявок. Попробуйте повторить через несколько минут.'], 429);
}

$phone = formatRuPhone(scalarString($data['phone'] ?? null));
if ($phone === null) {
    sendJson(['ok' => false, 'error' => 'Введите полный номер телефона из 11 цифр'], 422);
}

$name = mb_substr(stripNewlines(scalarString($data['name'] ?? null)), 0, 100);

$allowedChannels = ['Telegram', 'MAX', 'Звонок'];
$channel = scalarString($data['channel'] ?? null, 'Telegram');
if (!in_array($channel, $allowedChannels, true)) {
    $channel = 'Telegram';
}

$isCallback = scalarString($data['leadType'] ?? null, 'quiz') === 'callback';
$commentRaw = str_replace(["\r\n", "\r"], "\n", trim(scalarString($data['comment'] ?? null)));
$comment = mb_substr($commentRaw, 0, 500);

if ($isCallback) {
    $layout = 'callback';
    $timeline = 'callback';
    $specs = ['comment' => $comment];
} else {
    $layout = scalarString($data['layout'] ?? null, 'straight');
    $timeline = mb_substr(trim(scalarString($data['timeline'] ?? null, 'soon')), 0, 40);
    $extrasRaw = is_array($data['extras'] ?? null) ? $data['extras'] : [];
    $extras = array_values(array_unique(array_filter(
        array_map(static fn($v): string => mb_substr(trim(scalarString($v)), 0, 32), $extrasRaw),
        static fn(string $v): bool => $v !== ''
    )));

    $numVal = static fn(mixed $rawVal, float $default): float => is_numeric($rawVal) ? (float) $rawVal : $default;

    $specs = [
        'wallA'      => $numVal($data['wallA'] ?? null, 3.4),
        'wallB'      => $numVal($data['wallB'] ?? null, 2.2),
        'wallC'      => $numVal($data['wallC'] ?? null, 2.0),
        'islandLen'  => $numVal($data['islandLen'] ?? null, 1.8),
        'height'     => mb_substr(trim(scalarString($data['height'] ?? null, 'standard')), 0, 32),
        'facade'     => mb_substr(trim(scalarString($data['facade'] ?? null, 'mdf')), 0, 32),
        'countertop' => mb_substr(trim(scalarString($data['countertop'] ?? null, 'hpl')), 0, 32),
        'hardware'   => mb_substr(trim(scalarString($data['hardware'] ?? null, 'standard')), 0, 32),
        'extras'     => $extras,
    ];
}

$allowedUtm = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
$utm = [];
if (is_array($data['utm'] ?? null)) {
    foreach ($allowedUtm as $key) {
        if (isset($data['utm'][$key])) {
            $val = mb_substr(stripNewlines(scalarString($data['utm'][$key])), 0, 120);
            if ($val !== '') {
                $utm[$key] = $val;
            }
        }
    }
}

try {
    $pdo = getPDO();

    if ($isCallback) {
        $sizeSummary = 'Быстрая заявка';
        $priceMin = 0;
        $priceMax = 0;
    } else {
        $loaded = (new PricingRepository($pdo))->load();
        $calc = (new PricingCalculator())->calculate(
            $layout,
            $timeline,
            $specs,
            $loaded['pricing'],
            $loaded['activeKeys']
        );
        $layout = $calc['layout'];
        $timeline = $calc['timeline'];
        $specs = $calc['specs'];
        $sizeSummary = $calc['sizeSummary'];
        $priceMin = $calc['priceMin'];
        $priceMax = $calc['priceMax'];
    }

    $orderCode = (new LeadRepository($pdo))->create([
        'name'        => $name,
        'phone'       => $phone,
        'channel'     => $channel,
        'layout'      => $layout,
        'sizeSummary' => $sizeSummary,
        'specs'       => $specs,
        'priceMin'    => $priceMin,
        'priceMax'    => $priceMax,
        'timeline'    => $timeline,
        'utm'         => $utm,
    ]);

    sendTelegramNotification($pdo, [
        'orderCode'   => $orderCode,
        'name'        => $name,
        'phone'       => $phone,
        'channel'     => $channel,
        'layout'      => $layout,
        'sizeSummary' => $sizeSummary,
        'priceMin'    => $priceMin,
        'priceMax'    => $priceMax,
        'isCallback'  => $isCallback,
        'comment'     => $comment,
    ]);

    sendJson([
        'ok'        => true,
        'orderCode' => $orderCode,
    ], 201);
} catch (Throwable $e) {
    error_log('[create_lead] ' . $e->getMessage());
    sendJson(['ok' => false, 'error' => 'Ошибка сохранения заявки'], 500);
}

function sendTelegramNotification(PDO $pdo, array $lead): void
{
    try {
        $rows = $pdo->query("SELECT setting_key, value FROM site_settings WHERE setting_group = 'telegram'")->fetchAll();
        $tg = [];
        foreach ($rows as $r) {
            $tg[$r['setting_key']] = trim((string) $r['value']);
        }

        if (($tg['tg_enabled'] ?? '0') !== '1') {
            return;
        }
        if (empty($tg['tg_bot_token']) || empty($tg['tg_chat_id'])) {
            error_log('[telegram] Уведомления включены, но не заполнен токен или Chat ID.');
            return;
        }

        if (!empty($lead['isCallback'])) {
            $lines = [
                "Быстрая заявка {$lead['orderCode']} (без квиза)",
                "Телефон: {$lead['phone']}",
                'Имя: ' . ($lead['name'] !== '' ? $lead['name'] : 'Не указано'),
                "Канал связи: {$lead['channel']}",
            ];
            if (($lead['comment'] ?? '') !== '') {
                $lines[] = "Комментарий: {$lead['comment']}";
            }
            $text = implode("\n", $lines);
        } else {
            $text = implode("\n", [
                "Новая заявка {$lead['orderCode']}",
                "Телефон: {$lead['phone']}",
                'Имя: ' . ($lead['name'] !== '' ? $lead['name'] : 'Не указано'),
                "Канал связи: {$lead['channel']}",
                "Конфигурация: {$lead['layout']} ({$lead['sizeSummary']})",
                'Бюджет: ' . number_format($lead['priceMin'], 0, '', ' ') . ' - ' . number_format($lead['priceMax'], 0, '', ' ') . ' ₽',
            ]);
        }

        $res = sendTelegramMessage($tg['tg_bot_token'], $tg['tg_chat_id'], $text);
        if (!$res['ok']) {
            error_log('[telegram] ' . $res['error']);
        }
    } catch (Throwable $e) {
        error_log('[telegram] Exception: ' . $e->getMessage());
    }
}
