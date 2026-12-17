<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$pdo = getPDO();

$statusLabels = [
    'new'         => 'Новая',
    'in_progress' => 'В работе',
    'measured'    => 'Замер назначен',
    'contract'    => 'Договор',
    'rejected'    => 'Отказ',
];

$dict = [
    'layout'     => ['straight' => 'Прямая', 'corner' => 'Угловая', 'u' => 'П-образная', 'island' => 'С островом', 'callback' => 'Быстрая заявка'],
    'height'     => ['standard' => 'Стандарт 720 мм', 'ceiling' => 'В потолок'],
    'facade'     => ['mdf' => 'МДФ эмаль', 'fenix' => 'Fenix / HPL', 'veneer' => 'Шпон / массив', 'consult' => '2 сметы'],
    'countertop' => ['hpl' => 'HPL 38 мм', 'compact' => 'Компакт 12 мм', 'acrylic' => 'Акрил', 'quartz' => 'Кварц'],
    'hardware'   => ['standard' => 'Базовая', 'blum' => 'Blum / Hettich', 'gola' => 'Gola + Blum'],
    'extras'     => ['led' => 'LED', 'tall' => 'Пенал', 'cornerMech' => 'Волшебный уголок', 'appliances' => 'Монтаж техники'],
    'timeline'   => ['soon' => 'В ближайший месяц', 'rough' => 'Через 1-3 месяца, идёт ремонт', 'estimate' => 'Приценивается', 'callback' => 'Связаться напрямую'],
];

foreach ($pdo->query('SELECT category, option_key, title FROM quiz_options')->fetchAll() as $optRow) {
    $cat = (string) $optRow['category'];
    $key = (string) $optRow['option_key'];
    $title = displayText(trim((string) $optRow['title']));
    if ($title !== '') {
        $dict[$cat][$key] = $title;
    }
}

function phonePattern(string $query): string
{
    if (!preg_match('/^[+0-9() .-]+$/', $query)) return '%'.$query.'%';
    $digits = (string) preg_replace('/[^0-9]/', '', $query);
    if (strlen($digits) === 11 && $digits[0] === '8') $digits[0] = '7';
    return '%'.($digits !== '' ? $digits : $query).'%';
}

function sanitizeCsvCell(?string $value): string
{
    return \App\Support\Sanitizer::sanitizeCsvCell($value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = scalarString($_POST['action'] ?? null);

    if ($action === 'export_csv') {
        $exportFilter = scalarString($_POST['status'] ?? null, 'all');
        if (!isset($statusLabels[$exportFilter])) {
            $exportFilter = 'all';
        }
        $exportSearch = trim(scalarString($_POST['q'] ?? null));

        $exportWhere = [];
        $exportParams = [];
        if ($exportFilter !== 'all') {
            $exportWhere[] = 'status = ?';
            $exportParams[] = $exportFilter;
        }
        if ($exportSearch !== '') {
            $exportWhere[] = "(order_code LIKE ? OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone,'+',''),'(',''),')',''),' ',''),'-','') LIKE ? OR name LIKE ?)";
            $like = '%' . $exportSearch . '%';
            $exportParams[] = $like;
            $exportParams[] = phonePattern($exportSearch);
            $exportParams[] = $like;
        }
        $exportWhereSql = $exportWhere ? ' WHERE ' . implode(' AND ', $exportWhere) : '';

        $sql = 'SELECT * FROM leads' . $exportWhereSql . ' ORDER BY created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($exportParams);
        $exportLeads = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="monolit-leads-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        // UTF-8 BOM для корректного открытия кириллицы в Excel
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Код', 'Дата', 'Статус', 'Имя', 'Телефон', 'Канал', 'Планировка', 'Размеры', 'Цена от', 'Цена до', 'Заметка'], ';');
        foreach ($exportLeads as $l) {
            fputcsv($out, [
                sanitizeCsvCell($l['order_code']),
                $l['created_at'],
                sanitizeCsvCell($statusLabels[$l['status']] ?? $l['status']),
                sanitizeCsvCell($l['name']),
                sanitizeCsvCell($l['phone']),
                sanitizeCsvCell($l['channel']),
                sanitizeCsvCell($dict['layout'][$l['layout']] ?? $l['layout']),
                sanitizeCsvCell($l['size_summary']),
                $l['price_min'],
                $l['price_max'],
                sanitizeCsvCell($l['manager_note']),
            ], ';');
        }
        fclose($out);
        exit;
    }

    $leadId = (int) scalarString($_POST['lead_id'] ?? null, '0');

    if ($action === 'update_lead' && $leadId > 0) {
        $status = scalarString($_POST['status'] ?? null, 'new');
        $note   = mb_substr(trim(scalarString($_POST['manager_note'] ?? null)), 0, 1000);

        if (isset($statusLabels[$status])) {
            $stmt = $pdo->prepare('UPDATE leads SET status = ?, manager_note = ? WHERE id = ?');
            $stmt->execute([$status, $note, $leadId]);
        }
    } elseif ($action === 'delete_lead' && $leadId > 0) {
        $stmt = $pdo->prepare('DELETE FROM leads WHERE id = ?');
        $stmt->execute([$leadId]);
    }

    $queryParams = [];
    $getStatus = scalarString($_GET['status'] ?? null);
    if ($getStatus !== '' && isset($statusLabels[$getStatus])) {
        $queryParams['status'] = $getStatus;
    }
    $getSearch = trim(scalarString($_GET['q'] ?? null));
    if ($getSearch !== '') {
        $queryParams['q'] = $getSearch;
    }
    $redirectPage = max(1, (int) scalarString($_GET['page'] ?? null, '1'));
    if ($redirectPage > 1) {
        $queryParams['page'] = $redirectPage;
    }
    $redirectSuffix = $queryParams ? '?' . http_build_query($queryParams) : '';
    header('Location: index.php' . $redirectSuffix);
    exit;
}

$kpi = $pdo->query("
    SELECT
        COUNT(*) AS total_cnt,
        SUM(status = 'new') AS new_cnt,
        SUM(status IN ('in_progress', 'measured')) AS active_cnt,
        COALESCE(SUM(CASE WHEN status IN ('new','in_progress','measured') THEN price_min ELSE 0 END), 0) AS pipeline_sum
    FROM leads
")->fetch();

$filter = scalarString($_GET['status'] ?? null, 'all');
if (!isset($statusLabels[$filter])) {
    $filter = 'all';
}
$search = trim(scalarString($_GET['q'] ?? null));

$where = [];
$params = [];
if ($filter !== 'all') {
    $where[] = 'status = ?';
    $params[] = $filter;
}
if ($search !== '') {
    $where[] = "(order_code LIKE ? OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone,'+',''),'(',''),')',''),' ',''),'-','') LIKE ? OR name LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = phonePattern($search);
    $params[] = $like;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$perPage = 20;
$page = max(1, (int) scalarString($_GET['page'] ?? null, '1'));

$countSql = 'SELECT COUNT(*) FROM leads' . $whereSql;
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalFiltered = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT * FROM leads' . $whereSql . ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
$stmt = $pdo->prepare($sql);
$bindIdx = 1;
foreach ($params as $paramVal) {
    $stmt->bindValue($bindIdx++, $paramVal, PDO::PARAM_STR);
}
$stmt->bindValue($bindIdx++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($bindIdx++, $offset, PDO::PARAM_INT);
$stmt->execute();
$leads = $stmt->fetchAll();

$activeNav = 'leads';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Заявки | Монолит Кухни CRM</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261215" />
  <script src="../js/admin.js" defer></script>
</head>
<body>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <main class="admin-main">
    <div class="admin-container">
      <div class="page-head">
        <h1 class="page-title">Заявки с сайта</h1>
        <form method="POST" action="index.php" style="margin: 0;">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="action" value="export_csv" />
          <input type="hidden" name="status" value="<?= e($filter) ?>" />
          <input type="hidden" name="q" value="<?= e($search) ?>" />
          <button type="submit" class="btn btn--outline">Экспорт CSV</button>
        </form>
      </div>

      <section class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-card__label">Всего заявок</div>
          <div class="kpi-card__val tabular"><?= (int) $kpi['total_cnt'] ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-card__label">Новые (ждут ответа)</div>
          <div class="kpi-card__val kpi-card__val--accent tabular"><?= (int) $kpi['new_cnt'] ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-card__label">В работе / на замере</div>
          <div class="kpi-card__val tabular"><?= (int) $kpi['active_cnt'] ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-card__label">Сумма открытых заявок (минимум)</div>
          <div class="kpi-card__val tabular"><?= number_format((int) $kpi['pipeline_sum'], 0, '', ' ') ?> ₽</div>
        </div>
      </section>

      <div class="page-head" style="margin-bottom: 16px;">
        <div class="filter-bar" style="margin-bottom: 0;">
          <a href="index.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>"
             class="filter-pill <?= $filter === 'all' ? 'is-active' : '' ?>">Все</a>
          <?php foreach ($statusLabels as $key => $label):
            $qs = http_build_query(array_filter(['status' => $key, 'q' => $search !== '' ? $search : null]));
          ?>
            <a href="index.php?<?= e($qs) ?>" class="filter-pill <?= $filter === $key ? 'is-active' : '' ?>">
              <?= e($label) ?>
            </a>
          <?php endforeach; ?>
        </div>

        <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
          <?php if ($filter !== 'all'): ?>
            <input type="hidden" name="status" value="<?= e($filter) ?>" />
          <?php endif; ?>
          <input class="input" type="search" name="q" value="<?= e($search) ?>"
                 placeholder="Поиск: телефон, имя, код..." style="width: 240px;" />
          <button type="submit" class="btn btn--outline">Найти</button>
        </form>
      </div>

      <?php if (empty($leads)): ?>
        <div class="empty-state">Заявок по выбранным параметрам пока нет.</div>
      <?php else: ?>
        <div class="leads-list">
          <?php foreach ($leads as $lead):
            $specs = json_decode((string) $lead['specs_json'], true) ?: [];
            $utm   = json_decode((string) $lead['utm_json'], true) ?: [];
            $extrasList = array_map(
                static fn($k) => $dict['extras'][(string) $k] ?? (string) $k,
                is_array($specs['extras'] ?? null) ? $specs['extras'] : []
            );
            $utmPairs = [];
            foreach ($utm as $uKey => $uVal) {
                if (is_scalar($uVal) && (string) $uVal !== '') {
                    $utmPairs[] = $uKey . '=' . (string) $uVal;
                }
            }
            $cleanPhone = preg_replace('/\D+/', '', (string) $lead['phone']);
            $formQuery = http_build_query(array_filter([
                'status' => $filter !== 'all' ? $filter : null,
                'q'      => $search !== '' ? $search : null,
                'page'   => $page > 1 ? $page : null,
            ]));
          ?>
            <article class="lead-card">
              <div>
                <span class="lead-code tabular"><?= e($lead['order_code']) ?></span>
                <span class="lead-date tabular"><?= e(date('d.m.Y H:i', strtotime((string) $lead['created_at']))) ?></span>
                <a class="lead-phone tabular" href="tel:+<?= e($cleanPhone) ?>">
                  <?= e($lead['phone']) ?>
                </a>
                <div class="lead-meta">
                  <?= $lead['name'] !== '' ? e($lead['name']) . ' · ' : '' ?>Канал: <strong><?= e($lead['channel']) ?></strong>
                </div>
                <div class="lead-meta" style="margin-top:4px;">
                  Срок: <?= e($dict['timeline'][$lead['timeline']] ?? $lead['timeline']) ?>
                </div>
              </div>

              <div class="lead-specs">
                <?php if ($lead['layout'] === 'callback'): ?>
                  <div><span>Тип:</span> <strong>Быстрая заявка (без расчёта)</strong></div>
                  <div><span>Комментарий:</span> <strong><?= !empty($specs['comment']) ? e((string) $specs['comment']) : 'Без комментария' ?></strong></div>
                <?php else: ?>
                  <div><span>Планировка:</span> <strong><?= e($dict['layout'][$lead['layout']] ?? $lead['layout']) ?></strong> (<?= e($lead['size_summary']) ?>)</div>
                  <div><span>Высота:</span> <strong><?= e($dict['height'][$specs['height'] ?? ''] ?? 'Нет данных') ?></strong></div>
                  <div><span>Фасады:</span> <strong><?= e($dict['facade'][$specs['facade'] ?? ''] ?? 'Нет данных') ?></strong></div>
                  <div><span>Столешница:</span> <strong><?= e($dict['countertop'][$specs['countertop'] ?? ''] ?? 'Нет данных') ?></strong></div>
                  <div><span>Фурнитура:</span> <strong><?= e($dict['hardware'][$specs['hardware'] ?? ''] ?? 'Нет данных') ?></strong></div>
                  <div><span>Опции:</span> <strong><?= !empty($extrasList) ? e(implode(', ', $extrasList)) : 'Без доп. модулей' ?></strong></div>
                  <div class="lead-budget tabular">
                    <?= number_format((int) $lead['price_min'], 0, '', ' ') ?> - <?= number_format((int) $lead['price_max'], 0, '', ' ') ?> ₽
                  </div>
                <?php endif; ?>
              </div>

              <div>
                <form method="POST" action="index.php<?= $formQuery !== '' ? '?' . e($formQuery) : '' ?>">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
                  <input type="hidden" name="action" value="update_lead" />
                  <input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>" />

                  <div class="field">
                    <label>Статус</label>
                    <select class="select" name="status">
                      <?php foreach ($statusLabels as $sKey => $sLabel): ?>
                        <option value="<?= e($sKey) ?>" <?= $lead['status'] === $sKey ? 'selected' : '' ?>>
                          <?= e($sLabel) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="field">
                    <label>Заметка инженера</label>
                    <textarea class="textarea" name="manager_note" placeholder="Дата замера, пожелания..."><?= e($lead['manager_note']) ?></textarea>
                  </div>

                  <div class="btn-row">
                    <button type="submit" class="btn btn--primary">Сохранить</button>
                    <button type="submit" name="action" value="delete_lead" class="btn btn--danger"
                      data-confirm="Удалить заявку <?= e($lead['order_code']) ?>?">Удалить</button>
                  </div>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1):
          $pageBaseParams = array_filter([
              'status' => $filter !== 'all' ? $filter : null,
              'q'      => $search !== '' ? $search : null,
          ]);
        ?>
          <nav class="filter-bar" style="margin-top: 20px; justify-content: center;" aria-label="Страницы заявок">
            <?php if ($page > 1):
              $prevQs = http_build_query($pageBaseParams + ($page - 1 > 1 ? ['page' => $page - 1] : []));
            ?>
              <a href="index.php<?= $prevQs !== '' ? '?' . e($prevQs) : '' ?>" class="filter-pill">← Назад</a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++):
              $pQs = http_build_query($pageBaseParams + ($p > 1 ? ['page' => $p] : []));
            ?>
              <a href="index.php<?= $pQs !== '' ? '?' . e($pQs) : '' ?>"
                 class="filter-pill <?= $p === $page ? 'is-active' : '' ?> tabular"><?= $p ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages):
              $nextQs = http_build_query($pageBaseParams + ['page' => $page + 1]);
            ?>
              <a href="index.php?<?= e($nextQs) ?>" class="filter-pill">Вперед →</a>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
