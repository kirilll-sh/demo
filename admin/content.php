<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$pdo = getPDO();

function buildProjectPreset(array $input, array $allowedOptions): string
{
    $pick = static function (string $key, array $allowed, string $fallback) use ($input): string {
        $val = trim(scalarString($input[$key] ?? null));
        if (in_array($val, $allowed, true)) {
            return $val;
        }
        return $allowed[0] ?? $fallback;
    };

    $clampDim = static function (string $key, float $min, float $max, float $default) use ($input): float {
        $raw = str_replace(',', '.', scalarString($input[$key] ?? null, (string) $default));
        $num = is_numeric($raw) ? (float) $raw : $default;
        return round(min($max, max($min, $num)), 1);
    };

    $layout     = $pick('layout', array_keys($allowedOptions['layout']), 'straight');
    $height     = $pick('height', array_keys($allowedOptions['height']), 'standard');
    $facade     = $pick('facade', array_keys($allowedOptions['facade']), 'mdf');
    $countertop = $pick('countertop', array_keys($allowedOptions['countertop']), 'hpl');
    $hardware   = $pick('hardware', array_keys($allowedOptions['hardware']), 'standard');

    $wallA     = $clampDim('wallA', 1.8, 6.0, 3.4);
    $wallB     = $clampDim('wallB', 1.2, 4.5, 2.2);
    $wallC     = $clampDim('wallC', 1.2, 4.5, 2.0);
    $islandLen = $clampDim('islandLen', 1.2, 3.0, 1.8);

    $preset = [
        'layout' => $layout,
        'wallA'  => $wallA,
    ];
    if ($layout === 'corner' || $layout === 'u') {
        $preset['wallB'] = $wallB;
    }
    if ($layout === 'u') {
        $preset['wallC'] = $wallC;
    }
    if ($layout === 'island') {
        $preset['islandLen'] = $islandLen;
    }

    $preset['height']     = $height;
    $preset['facade']     = $facade;
    $preset['countertop'] = $countertop;
    $preset['hardware']   = $hardware;

    $allowedExtras = array_keys($allowedOptions['extras']);
    $rawExtras = is_array($input['extras'] ?? null) ? $input['extras'] : [];
    $extras = [];
    foreach ($rawExtras as $ex) {
        $key = trim(scalarString($ex));
        if (!in_array($key, $allowedExtras, true)) {
            continue;
        }
        if ($key === 'cornerMech' && $layout !== 'corner' && $layout !== 'u') {
            continue;
        }
        if (!in_array($key, $extras, true)) {
            $extras[] = $key;
        }
    }
    $preset['extras'] = $extras;

    return (string) json_encode($preset, JSON_UNESCAPED_UNICODE);
}

$optionLabels = [
    'layout'     => ['straight' => 'Прямая', 'corner' => 'Угловая', 'u' => 'П-образная', 'island' => 'С островом'],
    'height'     => ['standard' => 'Стандарт 720 мм', 'ceiling' => 'В потолок с антресолями'],
    'facade'     => ['mdf' => 'МДФ эмаль', 'fenix' => 'Пластик Fenix / HPL', 'veneer' => 'Шпон / массив дуба', 'consult' => 'Помогите выбрать'],
    'countertop' => ['hpl' => 'Влагостойкий HPL 38 мм', 'compact' => 'Компакт-плита 12 мм', 'acrylic' => 'Акриловый камень', 'quartz' => 'Кварцевый агломерат'],
    'hardware'   => ['standard' => 'Базовая с доводчиками', 'blum' => 'Blum / Hettich', 'gola' => 'Интегрированный профиль Gola + Blum'],
    'extras'     => ['led' => 'LED-подсветка', 'tall' => 'Колонна под технику', 'cornerMech' => 'Волшебный уголок', 'appliances' => 'Установка техники'],
];

$dbOptions = [];
foreach ($pdo->query('SELECT category, option_key, title FROM quiz_options ORDER BY sort_order ASC')->fetchAll() as $row) {
    $cat = (string) $row['category'];
    $key = (string) $row['option_key'];
    $title = displayText(trim((string) $row['title']));
    if ($title !== '' && isset($optionLabels[$cat])) {
        $dbOptions[$cat][$key] = $title;
    }
}
foreach ($dbOptions as $cat => $items) {
    $optionLabels[$cat] = $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $deleteFactId = (int) scalarString($_POST['delete_fact_id'] ?? null, '0');
    $formAction = $deleteFactId > 0 ? 'delete_fact' : scalarString($_POST['form_action'] ?? null);

    if ($formAction === 'delete_fact' && $deleteFactId > 0) {
        $stmt = $pdo->prepare('DELETE FROM facts WHERE id = ?');
        $stmt->execute([$deleteFactId]);
        $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Факт удален.'];
    } elseif ($formAction === 'save_facts') {
        $factsInput = is_array($_POST['facts'] ?? null) ? $_POST['facts'] : [];
        $stmt = $pdo->prepare('UPDATE facts SET value_text = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?');
        foreach ($factsInput as $id => $item) {
            $factId = (int) $id;
            if ($factId <= 0 || !is_array($item)) {
                continue;
            }
            $valueText = mb_substr(trim(scalarString($item['value_text'] ?? null)), 0, 80);
            $desc      = mb_substr(trim(scalarString($item['description'] ?? null)), 0, 255);
            if ($valueText === '' || $desc === '') {
                continue;
            }
            $sortOrder = (int) scalarString($item['sort_order'] ?? null, '0');
            $isActive  = isset($item['is_active']) ? 1 : 0;
            $stmt->execute([$valueText, $desc, $sortOrder, $isActive, $factId]);
        }
        $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Факты сохранены.'];
    } elseif ($formAction === 'create_fact') {
        $valueText = mb_substr(trim(scalarString($_POST['value_text'] ?? null)), 0, 80);
        $desc      = mb_substr(trim(scalarString($_POST['description'] ?? null)), 0, 255);
        $sortOrder = (int) scalarString($_POST['sort_order'] ?? null, '0');
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($valueText === '' || $desc === '') {
            $_SESSION['content_flash'] = ['type' => 'error', 'text' => 'Заполните заголовок и описание факта.'];
        } else {
            $stmt = $pdo->prepare('INSERT INTO facts (value_text, description, sort_order, is_active) VALUES (?, ?, ?, ?)');
            $stmt->execute([$valueText, $desc, $sortOrder, $isActive]);
            $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Факт добавлен.'];
        }
    } elseif ($formAction === 'delete_project') {
        $projectId = (int) scalarString($_POST['project_id'] ?? null, '0');
        if ($projectId > 0) {
            $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
            $stmt->execute([$projectId]);
            $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Проект удален.'];
        }
    } elseif ($formAction === 'update_project' || $formAction === 'create_project') {
        $projectId    = (int) scalarString($_POST['project_id'] ?? null, '0');
        $title        = mb_substr(trim(scalarString($_POST['title'] ?? null)), 0, 160);
        $subtitle     = mb_substr(trim(scalarString($_POST['subtitle'] ?? null)), 0, 255);
        $imagePath    = sanitizeImagePath(scalarString($_POST['image_path'] ?? null));
        if ($imagePath === '') {
            $imagePath = 'assets/img/layout-straight.jpg';
        }
        $priceDisplay = mb_substr(trim(scalarString($_POST['price_display'] ?? null)), 0, 64);
        $daysCount    = max(1, min(365, (int) scalarString($_POST['days_count'] ?? null, '21')));
        $sortOrder    = (int) scalarString($_POST['sort_order'] ?? null, '0');
        $isActive     = isset($_POST['is_active']) ? 1 : 0;
        $presetInput  = is_array($_POST['preset'] ?? null) ? $_POST['preset'] : [];
        $presetJson   = buildProjectPreset($presetInput, $optionLabels);

        if ($title === '' || $subtitle === '' || $priceDisplay === '') {
            $_SESSION['content_flash'] = ['type' => 'error', 'text' => 'Заполните название, состав и цену проекта.'];
        } elseif ($formAction === 'update_project' && $projectId > 0) {
            $stmt = $pdo->prepare('
                UPDATE projects
                SET title = ?, subtitle = ?, image_path = ?, price_display = ?,
                    days_count = ?, preset_json = ?, sort_order = ?, is_active = ?
                WHERE id = ?
            ');
            $stmt->execute([$title, $subtitle, $imagePath, $priceDisplay, $daysCount, $presetJson, $sortOrder, $isActive, $projectId]);
            $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Проект обновлен.'];
        } elseif ($formAction === 'create_project') {
            $stmt = $pdo->prepare('
                INSERT INTO projects (title, subtitle, image_path, price_display, days_count, preset_json, sort_order, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$title, $subtitle, $imagePath, $priceDisplay, $daysCount, $presetJson, $sortOrder, $isActive]);
            $_SESSION['content_flash'] = ['type' => 'success', 'text' => 'Проект добавлен.'];
        }
    }

    header('Location: content.php');
    exit;
}

$flash = $_SESSION['content_flash'] ?? null;
unset($_SESSION['content_flash']);

$facts    = $pdo->query('SELECT * FROM facts ORDER BY sort_order ASC, id ASC')->fetchAll();
$projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, id ASC')->fetchAll();

function renderProjectPresetFields(array $preset, array $optionLabels): void
{
    $layout     = (string) ($preset['layout'] ?? 'straight');
    $height     = (string) ($preset['height'] ?? 'standard');
    $facade     = (string) ($preset['facade'] ?? 'mdf');
    $countertop = (string) ($preset['countertop'] ?? 'hpl');
    $hardware   = (string) ($preset['hardware'] ?? 'standard');
    $wallA      = (float) ($preset['wallA'] ?? 3.4);
    $wallB      = (float) ($preset['wallB'] ?? 2.2);
    $wallC      = (float) ($preset['wallC'] ?? 2.0);
    $islandLen  = (float) ($preset['islandLen'] ?? 1.8);
    $extras     = is_array($preset['extras'] ?? null) ? $preset['extras'] : [];
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-top: 12px;">
      <div class="field" style="margin-bottom: 0;">
        <label>Планировка</label>
        <select class="select" name="preset[layout]">
          <?php foreach ($optionLabels['layout'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $layout === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Стена A (м)</label>
        <input class="input tabular" type="number" step="0.1" min="1.8" max="6.0" name="preset[wallA]" value="<?= e((string) $wallA) ?>" />
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Стена B (м)</label>
        <input class="input tabular" type="number" step="0.1" min="1.2" max="4.5" name="preset[wallB]" value="<?= e((string) $wallB) ?>" />
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Стена C (м)</label>
        <input class="input tabular" type="number" step="0.1" min="1.2" max="4.5" name="preset[wallC]" value="<?= e((string) $wallC) ?>" />
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Остров (м)</label>
        <input class="input tabular" type="number" step="0.1" min="1.2" max="3.0" name="preset[islandLen]" value="<?= e((string) $islandLen) ?>" />
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Высота шкафов</label>
        <select class="select" name="preset[height]">
          <?php foreach ($optionLabels['height'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $height === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Фасады</label>
        <select class="select" name="preset[facade]">
          <?php foreach ($optionLabels['facade'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $facade === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Столешница</label>
        <select class="select" name="preset[countertop]">
          <?php foreach ($optionLabels['countertop'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $countertop === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="margin-bottom: 0;">
        <label>Фурнитура</label>
        <select class="select" name="preset[hardware]">
          <?php foreach ($optionLabels['hardware'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $hardware === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 14px; margin-top: 12px;">
      <?php foreach ($optionLabels['extras'] as $k => $label): ?>
        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
          <input type="checkbox" name="preset[extras][]" value="<?= e($k) ?>" <?= in_array($k, $extras, true) ? 'checked' : '' ?> />
          <span><?= e($label) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <?php
}

$activeNav = 'content';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Проекты и условия | Монолит Кухни CRM</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261215" />
  <script src="../js/admin.js" defer></script>
</head>
<body>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <main class="admin-main">
    <div class="admin-container">
      <div class="page-head">
        <h1 class="page-title">Проекты и условия</h1>
      </div>

      <?php if (is_array($flash) && !empty($flash['text'])): ?>
        <div class="alert alert--<?= ($flash['type'] ?? 'success') === 'error' ? 'error' : 'success' ?>">
          <?= e((string) $flash['text']) ?>
        </div>
      <?php endif; ?>

      <section class="panel" style="margin-bottom: 24px;">
        <h2 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Условия работы</h2>

        <?php if (!empty($facts)): ?>
          <form method="POST" action="content.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
            <input type="hidden" name="form_action" value="save_facts" />
            <table class="admin-table">
              <thead>
                <tr>
                  <th style="width: 210px;">Заголовок</th>
                  <th>Описание</th>
                  <th style="width: 90px;">Порядок</th>
                  <th style="width: 80px;">Активно</th>
                  <th style="width: 100px;">Действие</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($facts as $fact): ?>
                  <tr>
                    <td>
                      <input class="input" type="text" maxlength="80"
                        name="facts[<?= (int) $fact['id'] ?>][value_text]"
                        value="<?= e($fact['value_text']) ?>" required />
                    </td>
                    <td>
                      <input class="input" type="text" maxlength="255"
                        name="facts[<?= (int) $fact['id'] ?>][description]"
                        value="<?= e($fact['description']) ?>" required />
                    </td>
                    <td>
                      <input class="input tabular" type="number"
                        name="facts[<?= (int) $fact['id'] ?>][sort_order]"
                        value="<?= (int) $fact['sort_order'] ?>" />
                    </td>
                    <td>
                      <input type="checkbox" name="facts[<?= (int) $fact['id'] ?>][is_active]" value="1"
                        <?= (int) $fact['is_active'] === 1 ? 'checked' : '' ?> />
                    </td>
                    <td>
                      <button type="submit" name="delete_fact_id" value="<?= (int) $fact['id'] ?>"
                        class="btn btn--danger"
                        data-confirm="Удалить факт «<?= e($fact['value_text']) ?>»?">Удалить</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div style="margin-top: 14px;">
              <button type="submit" class="btn btn--primary">Сохранить факты</button>
            </div>
          </form>
        <?php else: ?>
          <p style="color: #71717a; margin-bottom: 14px;">Факты еще не добавлены.</p>
        <?php endif; ?>

        <form method="POST" action="content.php" style="margin-top: 20px; padding-top: 16px; border-top: 1px solid #e4e6eb;">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="form_action" value="create_fact" />
          <div style="font-size: 13px; font-weight: 600; margin-bottom: 10px;">Добавить факт</div>
          <div style="display: grid; grid-template-columns: 1fr 2fr 90px auto auto; gap: 10px; align-items: end;">
            <div class="field" style="margin-bottom: 0;">
              <label>Заголовок</label>
              <input class="input" type="text" name="value_text" maxlength="80" placeholder="Напр. Монтаж 1 день" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Описание</label>
              <input class="input" type="text" name="description" maxlength="255" placeholder="Краткое пояснение условия" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Порядок</label>
              <input class="input tabular" type="number" name="sort_order" value="<?= count($facts) + 1 ?>" />
            </div>
            <label style="display: inline-flex; align-items: center; gap: 6px; padding-bottom: 9px; cursor: pointer;">
              <input type="checkbox" name="is_active" value="1" checked />
              <span>Активно</span>
            </label>
            <button type="submit" class="btn btn--outline">Добавить</button>
          </div>
        </form>
      </section>

      <div class="page-head" style="margin-bottom: 14px;">
        <h2 style="font-size: 18px; font-weight: 600;">Примеры проектов</h2>
      </div>

      <?php if (empty($projects)): ?>
        <div class="empty-state" style="margin-bottom: 16px;">Проектов пока нет. Добавьте первый проект ниже.</div>
      <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 20px;">
          <?php foreach ($projects as $project):
            $preset = json_decode((string) $project['preset_json'], true) ?: [];
            $imgPath = sanitizeImagePath((string) $project['image_path']);
            $previewSrc = preg_match('/^(https?:\/\/|\/)/i', $imgPath) ? $imgPath : '../' . ltrim($imgPath, '/');
          ?>
            <section class="panel">
              <form method="POST" action="content.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                <input type="hidden" name="form_action" value="update_project" />
                <input type="hidden" name="project_id" value="<?= (int) $project['id'] ?>" />

                <div style="display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap;">
                  <?php if ($imgPath !== ''): ?>
                    <img src="<?= e($previewSrc) ?>" alt="<?= e($project['title']) ?>"
                      style="width: 112px; height: 74px; object-fit: cover; border-radius: 4px; border: 1px solid #e4e6eb; flex-shrink: 0;" />
                  <?php endif; ?>

                  <div style="flex: 1; min-width: 260px; display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px;">
                    <div class="field" style="margin-bottom: 0;">
                      <label>Название проекта</label>
                      <input class="input" type="text" name="title" maxlength="160" value="<?= e($project['title']) ?>" required />
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                      <label>Состав / материалы</label>
                      <input class="input" type="text" name="subtitle" maxlength="255" value="<?= e($project['subtitle']) ?>" required />
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                      <label>Адрес изображения</label>
                      <input class="input" type="text" name="image_path" maxlength="255" value="<?= e($project['image_path']) ?>" />
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                      <label>Цена для архива (на сайте считается автоматически)</label>
                      <input class="input tabular" type="text" name="price_display" maxlength="64" value="<?= e($project['price_display']) ?>" required />
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                      <label>Срок (дней)</label>
                      <input class="input tabular" type="number" min="1" max="365" name="days_count" value="<?= (int) $project['days_count'] ?>" required />
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                      <label>Порядок и статус</label>
                      <div style="display: flex; gap: 10px; align-items: center;">
                        <input class="input tabular" type="number" name="sort_order" value="<?= (int) $project['sort_order'] ?>" style="width: 90px;" />
                        <label style="display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: 13px; color: #18181b; cursor: pointer;">
                          <input type="checkbox" name="is_active" value="1" <?= (int) $project['is_active'] === 1 ? 'checked' : '' ?> />
                          <span>Активен</span>
                        </label>
                      </div>
                    </div>
                  </div>
                </div>

                <details style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e4e6eb;">
                  <summary style="cursor: pointer; font-size: 13px; font-weight: 500; color: #3f3f46;">
                    Параметры кухни для расчёта
                  </summary>
                  <?php renderProjectPresetFields($preset, $optionLabels); ?>
                </details>

                <div class="btn-row" style="margin-top: 14px;">
                  <button type="submit" class="btn btn--primary">Сохранить проект</button>
                  <button type="submit" name="form_action" value="delete_project" class="btn btn--danger"
                    data-confirm="Удалить проект «<?= e($project['title']) ?>»?">Удалить</button>
                </div>
              </form>
            </section>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <details class="panel">
        <summary style="cursor: pointer; font-size: 15px; font-weight: 600;">+ Добавить новый проект</summary>
        <form method="POST" action="content.php" style="margin-top: 16px;">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="form_action" value="create_project" />

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px;">
            <div class="field" style="margin-bottom: 0;">
              <label>Название проекта</label>
              <input class="input" type="text" name="title" maxlength="160" placeholder="Напр. Скандинавская угловая кухня" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Состав / материалы</label>
              <input class="input" type="text" name="subtitle" maxlength="255" placeholder="МДФ эмаль · HPL 38 мм · Blum" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Адрес изображения</label>
              <input class="input" type="text" name="image_path" maxlength="255" value="assets/img/layout-straight.jpg" />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Цена для архива (на сайте считается автоматически)</label>
              <input class="input tabular" type="text" name="price_display" maxlength="64" placeholder="240 000 ₽" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Срок (дней)</label>
              <input class="input tabular" type="number" min="1" max="365" name="days_count" value="21" required />
            </div>
            <div class="field" style="margin-bottom: 0;">
              <label>Порядок и статус</label>
              <div style="display: flex; gap: 10px; align-items: center;">
                <input class="input tabular" type="number" name="sort_order" value="<?= count($projects) + 1 ?>" style="width: 90px;" />
                <label style="display: inline-flex; align-items: center; gap: 6px; margin: 0; font-size: 13px; color: #18181b; cursor: pointer;">
                  <input type="checkbox" name="is_active" value="1" checked />
                  <span>Активен</span>
                </label>
              </div>
            </div>
          </div>

          <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e4e6eb;">
            <div style="font-size: 13px; font-weight: 500; color: #3f3f46;">Параметры кухни для расчёта</div>
            <?php renderProjectPresetFields([], $optionLabels); ?>
          </div>

          <div style="margin-top: 16px;">
            <button type="submit" class="btn btn--primary">Добавить проект</button>
          </div>
        </form>
      </details>
    </div>
  </main>
</body>
</html>
