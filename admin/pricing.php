<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$pdo = getPDO();

$categoryNames = [
    'layout'     => '1. Планировки',
    'height'     => '2. Высота верхних шкафов',
    'facade'     => '3. Материалы фасадов',
    'countertop' => '4. Столешницы',
    'hardware'   => '5. Фурнитура',
    'extras'     => '6. Дополнительные опции',
    'timeline'   => '7. Сроки установки',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $submitted = $_POST['options'] ?? [];
    $groups = [];
    foreach ($pdo->query('SELECT id, category, is_active FROM quiz_options')->fetchAll() as $row) {
        $key = $row['category'];
        if ($key === 'extras') continue;
        $id = (int) $row['id'];
        $active = isset($submitted[$id]) ? isset($submitted[$id]['is_active']) : (bool) $row['is_active'];
        $groups[$key] = ($groups[$key] ?? false) || $active;
    }
    if (in_array(false, $groups, true)) {
        header('Location: pricing.php?empty_group=1');
        exit;
    }

    if (!empty($_POST['base']) && is_array($_POST['base'])) {
        $baseKeys = [];
        foreach ($pdo->query('SELECT id, param_key FROM pricing_base')->fetchAll() as $bRow) {
            $baseKeys[(int) $bRow['id']] = (string) $bRow['param_key'];
        }

        $stmtBase = $pdo->prepare('UPDATE pricing_base SET value = ? WHERE id = ?');
        foreach ($_POST['base'] as $id => $val) {
            $baseId = (int) $id;
            $valStr = scalarString($val, '0');
            $num = max(0.0, (float) str_replace(',', '.', $valStr));
            $paramKey = $baseKeys[$baseId] ?? '';
            if ($paramKey === 'spread') {
                $num = min(0.5, max(0.0, $num));
            } elseif ($paramKey === 'installmentMonths') {
                $num = max(1.0, round($num));
            }
            $stmtBase->execute([$num, $baseId]);
        }
    }

    if (!empty($_POST['options']) && is_array($_POST['options'])) {
        $typeRows = $pdo->query('SELECT id, price_type FROM quiz_options')->fetchAll();
        $priceTypes = [];
        foreach ($typeRows as $tr) {
            $priceTypes[(int) $tr['id']] = $tr['price_type'];
        }

        $stmtOpt = $pdo->prepare('
            UPDATE quiz_options
            SET title = ?, badge = ?, price_value = ?, is_active = ?
            WHERE id = ?
        ');
        foreach ($_POST['options'] as $id => $opt) {
            if (!is_array($opt)) {
                continue;
            }
            $optId    = (int) $id;
            $title    = mb_substr(trim(scalarString($opt['title'] ?? null)), 0, 120);
            $badge    = mb_substr(trim(scalarString($opt['badge'] ?? null)), 0, 40);
            $rawVal   = (float) str_replace(',', '.', scalarString($opt['price_value'] ?? null, '0'));
            $pType    = $priceTypes[$optId] ?? 'none';
            $priceVal = $pType === 'coeff' ? max(0.1, $rawVal) : max(0.0, $rawVal);
            $isActive = isset($opt['is_active']) ? 1 : 0;
            $stmtOpt->execute([$title, $badge, $priceVal, $isActive, $optId]);
        }
    }

    header('Location: pricing.php?saved=1');
    exit;
}

$saved = isset($_GET['saved']);
$baseParams = $pdo->query('SELECT * FROM pricing_base ORDER BY id ASC')->fetchAll();
$allOptions = $pdo->query('SELECT * FROM quiz_options ORDER BY category ASC, sort_order ASC')->fetchAll();

$groupedOptions = [];
foreach ($allOptions as $opt) {
    $groupedOptions[$opt['category']][] = $opt;
}

$activeNav = 'pricing';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Цены и расчёт | Монолит Кухни CRM</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261215" />
</head>
<body>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <main class="admin-main">
    <div class="admin-container">
      <form method="POST" action="pricing.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />

        <div class="page-head">
          <h1 class="page-title">Цены и варианты расчёта</h1>
          <button type="submit" class="btn btn--primary">Сохранить все изменения</button>
        </div>

        <?php if (isset($_GET["empty_group"])): ?><p role="alert">Изменения не сохранены. Оставьте хотя бы один вариант в каждой группе, кроме дополнительных опций.</p><?php endif; ?>
        <?php if ($saved): ?>
          <div class="alert alert--success">Тарифы и опции сохранены. Калькулятор на сайте уже использует новые цены.</div>
        <?php endif; ?>

        <section class="panel" style="margin-bottom: 20px;">
          <h2 style="font-size: 16px; font-weight: 600; margin-bottom: 12px;">Основные цены</h2>
          <table class="admin-table">
            <thead>
              <tr>
                <th>Параметр</th>
                <th style="width: 180px;">Значение</th>
                <th style="width: 90px;">Ед. изм.</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($baseParams as $row): ?>
                <tr>
                  <td><?= e(displayText($row['label'])) ?></td>
                  <td>
                    <input class="input tabular" type="number" step="any" min="0"
                      name="base[<?= (int) $row['id'] ?>]"
                      value="<?= e((string) (float) $row['value']) ?>" />
                  </td>
                  <td style="color: #71717a;"><?= e($row['unit']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>

        <?php foreach ($categoryNames as $catKey => $catTitle):
          if (empty($groupedOptions[$catKey])) {
              continue;
          }
        ?>
          <section class="panel" style="margin-bottom: 16px;">
            <h2 style="font-size: 15px; font-weight: 600; margin-bottom: 10px;"><?= e($catTitle) ?></h2>
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Название на карточке</th>
                  <th style="width: 140px;">Надпись на карточке</th>
                  <th style="width: 160px;">Цена или множитель</th>
                  <th style="width: 80px;">Активно</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($groupedOptions[$catKey] as $opt): ?>
                  <tr>
                    <td>
                      <input class="input" type="text"
                        name="options[<?= (int) $opt['id'] ?>][title]"
                        value="<?= e(displayText($opt['title'])) ?>" />
                    </td>
                    <td>
                      <input class="input" type="text"
                        name="options[<?= (int) $opt['id'] ?>][badge]"
                        value="<?= e($opt['badge']) ?>" />
                    </td>
                    <td>
                      <?php if ($opt['price_type'] === 'none'): ?>
                        <span style="color: #71717a; font-size: 12px;">Не влияет</span>
                        <input type="hidden" name="options[<?= (int) $opt['id'] ?>][price_value]" value="0" />
                      <?php else: ?>
                        <input class="input tabular" type="number" step="any"
                          min="<?= $opt['price_type'] === 'coeff' ? '0.1' : '0' ?>"
                          name="options[<?= (int) $opt['id'] ?>][price_value]"
                          value="<?= e((string) (float) $opt['price_value']) ?>"
                          title="<?= $opt['price_type'] === 'coeff' ? 'Множитель цены. Например, 1.15 увеличивает цену на 15%' : 'Доплата в ₽' ?>" />
                      <?php endif; ?>
                    </td>
                    <td>
                      <input type="checkbox"
                        name="options[<?= (int) $opt['id'] ?>][is_active]"
                        value="1" <?= (int) $opt['is_active'] === 1 ? 'checked' : '' ?> />
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </section>
        <?php endforeach; ?>

        <button type="submit" class="btn btn--primary">Сохранить все изменения</button>
      </form>
    </div>
  </main>
</body>
</html>
