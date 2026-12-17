<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

try {
    $pdo = getPDO();

    $settingsStmt = $pdo->query("SELECT setting_key, value FROM site_settings WHERE setting_group != 'telegram'");
    $settings = [];
    foreach ($settingsStmt->fetchAll() as $row) {
        $settings[$row['setting_key']] = displayText((string) $row['value']);
    }

    $facts = $pdo->query('SELECT id, value_text, description FROM facts WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
    ['pricing' => $pricing, 'options' => $options] = loadPricingAndOptions($pdo);

    $projectsRows = $pdo->query('SELECT id, title, subtitle, image_path, price_display, days_count, preset_json FROM projects WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
    $projects = array_map(static function (array $p): array {
        $p['preset'] = json_decode($p['preset_json'], true) ?: [];
        unset($p['preset_json']);
        return $p;
    }, $projectsRows);

    foreach ($options as &$category) {
        foreach ($category as &$option) {
            $option['title'] = displayText($option['title']);
        }
        unset($option);
    }
    unset($category);

    sendJson([
        'ok'       => true,
        'settings' => $settings,
        'facts'    => $facts,
        'pricing'  => $pricing,
        'options'  => $options,
        'projects' => $projects,
    ]);
} catch (Throwable $e) {
    error_log('[get_site_data] ' . $e->getMessage());
    sendJson(['ok' => false, 'error' => 'Database error'], 500);
}
