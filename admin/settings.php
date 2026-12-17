<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$pdo = getPDO();

$groupTitles = [
    'general'  => 'Общие данные сайта',
    'hero'     => 'Первый экран (Hero)',
    'contacts' => 'Контакты и адрес',
    'legal'    => 'Политика конфиденциальности',
    'telegram' => 'Уведомления в Telegram',
];

$allRows = $pdo->query("SELECT * FROM site_settings ORDER BY id ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $formAction = scalarString($_POST['form_action'] ?? null, 'save_settings');

    if ($formAction === 'test_telegram') {
        $tg = [];
        foreach ($allRows as $row) {
            if ($row['setting_group'] === 'telegram') {
                $tg[$row['setting_key']] = trim((string) $row['value']);
            }
        }
        $botToken = $tg['tg_bot_token'] ?? '';
        $chatId = $tg['tg_chat_id'] ?? '';

        if ($botToken === '' || $chatId === '') {
            $_SESSION['settings_flash'] = [
                'type' => 'error',
                'text' => 'Сначала сохраните токен Telegram-бота и Chat ID.',
            ];
        } else {
            $res = sendTelegramMessage(
                $botToken,
                $chatId,
                "Тестовое сообщение от Монолит Кухни CRM\nВремя: " . date('d.m.Y H:i:s')
            );
            if ($res['ok']) {
                $_SESSION['settings_flash'] = [
                    'type' => 'success',
                    'text' => 'Тестовое сообщение успешно отправлено в Telegram.',
                ];
            } else {
                if (!empty($res['transportError'])) {
                    error_log('[telegram-test] ' . $res['error']);
                    $errMsg = 'Ошибка соединения с Telegram API. Подробности записаны в журнал сервера.';
                } else {
                    $errMsg = 'Ошибка отправки в Telegram: ' . $res['error'];
                }
                $_SESSION['settings_flash'] = ['type' => 'error', 'text' => $errMsg];
            }
        }

        header('Location: settings.php');
        exit;
    }

    if ($formAction === 'change_password') {
        $currentPass = scalarString($_POST['current_password'] ?? null);
        $newPass     = scalarString($_POST['new_password'] ?? null);
        $confirmPass = scalarString($_POST['confirm_password'] ?? null);

        $userStmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE id = ? LIMIT 1');
        $userStmt->execute([(int) $_SESSION['admin_id']]);
        $user = $userStmt->fetch();

        if (!$user || !password_verify($currentPass, $user['password_hash'])) {
            $_SESSION['settings_flash'] = ['type' => 'error', 'text' => 'Текущий пароль указан неверно.'];
        } elseif (mb_strlen($newPass) < 8) {
            $_SESSION['settings_flash'] = ['type' => 'error', 'text' => 'Пароль должен содержать не менее 8 символов.'];
        } elseif (strlen($newPass) > 72) {
            $_SESSION['settings_flash'] = ['type' => 'error', 'text' => 'Пароль слишком длинный. Сократите его и попробуйте ещё раз.'];
        } elseif ($newPass !== $confirmPass) {
            $_SESSION['settings_flash'] = ['type' => 'error', 'text' => 'Новый пароль и подтверждение не совпадают.'];
        } elseif ($newPass === $currentPass) {
            $_SESSION['settings_flash'] = ['type' => 'error', 'text' => 'Новый пароль должен отличаться от текущего.'];
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $updUser = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $updUser->execute([$newHash, (int) $user['id']]);
            session_regenerate_id(true);
            regenerateCsrfToken();
            $_SESSION['admin_pwd_sig'] = hash('sha256', $newHash);
            $_SESSION['last_activity'] = time();
            $_SESSION['settings_flash'] = ['type' => 'success', 'text' => 'Пароль администратора успешно изменен.'];
        }

        header('Location: settings.php');
        exit;
    }

    $posted = is_array($_POST['settings'] ?? null) ? $_POST['settings'] : [];
    $errors = [];

    $stmt = $pdo->prepare('UPDATE site_settings SET value = ? WHERE setting_key = ?');
    foreach ($allRows as $row) {
        if (!isset($groupTitles[$row['setting_group']])) {
            continue;
        }
        $key = $row['setting_key'];
        if ($row['field_type'] === 'checkbox') {
            $val = isset($posted[$key]) ? '1' : '0';
        } elseif ($key === 'tg_bot_token') {
            if (!empty($_POST['clear_tg_bot_token'])) {
                $val = '';
            } else {
                $submittedToken = trim(scalarString($posted[$key] ?? null));
                if ($submittedToken === '') {
                    continue;
                }
                if (!preg_match('/^\d+:[A-Za-z0-9_-]{20,100}$/', $submittedToken)) {
                    $errors[] = 'Проверьте токен бота Telegram.';
                    continue;
                }
                $val = $submittedToken;
            }
        } else {
            $val = trim(scalarString($posted[$key] ?? null));

            if ($key === 'hero_image' && $val !== '') {
                $cleanImg = sanitizeImagePath($val);
                if ($cleanImg === '') {
                    $errors[] = 'Укажите путь к файлу или ссылку на изображение с https://.';
                    continue;
                }
                $val = $cleanImg;
            } elseif ($key === 'email' && $val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Некорректный формат Email для заявок.';
                continue;
            } elseif ($key === 'tg_chat_id' && $val !== '' && !preg_match('/^-?\d+$|^@[A-Za-z0-9_]{5,}$/', $val)) {
                $errors[] = 'Проверьте номер чата Telegram.';
                continue;
            }
        }
        $stmt->execute([$val, $key]);
    }

    if (!empty($errors)) {
        $_SESSION['settings_flash'] = [
            'type' => 'error',
            'text' => 'Часть полей не сохранена: ' . implode(' ', $errors),
        ];
    } else {
        $_SESSION['settings_flash'] = ['type' => 'success', 'text' => 'Настройки сохранены.'];
    }
    header('Location: settings.php');
    exit;
}

$flash = $_SESSION['settings_flash'] ?? null;
unset($_SESSION['settings_flash']);
if (!$flash && isset($_GET['saved'])) {
    $flash = ['type' => 'success', 'text' => 'Настройки сохранены.'];
}
$grouped = [];
foreach ($allRows as $row) {
    $grouped[$row['setting_group']][] = $row;
}

$activeNav = 'settings';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Настройки | Монолит Кухни CRM</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261215" />
</head>
<body>
  <?php require __DIR__ . '/partials/header.php'; ?>

  <main class="admin-main">
    <div class="admin-container">
      <form method="POST" action="settings.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
        <input type="hidden" name="form_action" value="save_settings" />

        <div class="page-head">
          <h1 class="page-title">Настройки сайта и уведомлений</h1>
          <button type="submit" class="btn btn--primary">Сохранить настройки</button>
        </div>

        <?php if (is_array($flash) && !empty($flash['text'])): ?>
          <div class="alert alert--<?= ($flash['type'] ?? 'success') === 'error' ? 'error' : 'success' ?>">
            <?= e((string) $flash['text']) ?>
          </div>
        <?php endif; ?>

        <?php foreach ($groupTitles as $gKey => $gTitle):
          if (empty($grouped[$gKey])) {
              continue;
          }
        ?>
          <section class="panel" style="margin-bottom: 16px;">
            <h2 style="font-size: 15px; font-weight: 600; margin-bottom: 14px;"><?= e($gTitle) ?></h2>

            <?php foreach ($grouped[$gKey] as $row):
              $key = $row['setting_key'];
              $val = in_array($key, ['meta_title', 'work_hours'], true) ? displayText((string) $row['value']) : $row['value'];
              $isSecret = $key === 'tg_bot_token';
            ?>
              <div class="field">
                <?php if ($row['field_type'] === 'checkbox'): ?>
                  <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #18181b;">
                    <input type="checkbox" name="settings[<?= e($key) ?>]" value="1" <?= $val === '1' ? 'checked' : '' ?> />
                    <span><?= e(displayText($row['label'])) ?></span>
                  </label>
                <?php elseif ($row['field_type'] === 'textarea'): ?>
                  <label for="s_<?= e($key) ?>"><?= e(displayText($row['label'])) ?></label>
                  <textarea class="textarea" id="s_<?= e($key) ?>" name="settings[<?= e($key) ?>]" rows="3"><?= e($val) ?></textarea>
                <?php elseif ($isSecret): ?>
                  <label for="s_<?= e($key) ?>"><?= e(displayText($row['label'])) ?></label>
                  <input class="input" type="password" autocomplete="new-password"
                    id="s_<?= e($key) ?>" name="settings[<?= e($key) ?>]" value=""
                    placeholder="<?= $val !== '' ? 'Токен сохранен (оставьте пустым, чтобы не менять)' : 'Введите токен бота' ?>" />
                  <?php if ($val !== ''): ?>
                    <label style="display: flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 12px; color: #71717a; cursor: pointer;">
                      <input type="checkbox" name="clear_tg_bot_token" value="1" />
                      <span>Очистить сохраненный токен</span>
                    </label>
                  <?php endif; ?>
                <?php else: ?>
                  <label for="s_<?= e($key) ?>"><?= e(displayText($row['label'])) ?></label>
                  <input class="input" type="text"
                    id="s_<?= e($key) ?>" name="settings[<?= e($key) ?>]" value="<?= e($val) ?>" />
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </section>
        <?php endforeach; ?>

        <button type="submit" class="btn btn--primary">Сохранить настройки</button>
      </form>

      <section class="panel" style="margin-top: 24px;">
        <h2 style="font-size: 15px; font-weight: 600; margin-bottom: 6px;">Проверка уведомлений Telegram</h2>
        <p style="font-size: 13px; color: #71717a; margin-bottom: 14px;">
          Отправит сообщение в указанный чат, чтобы проверить работу уведомлений.
        </p>
        <form method="POST" action="settings.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="form_action" value="test_telegram" />
          <button type="submit" class="btn btn--outline">Отправить тестовое сообщение</button>
        </form>
      </section>

      <section class="panel" style="margin-top: 16px;">
        <h2 style="font-size: 15px; font-weight: 600; margin-bottom: 14px;">Смена пароля</h2>
        <form method="POST" action="settings.php" style="max-width: 420px;">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
          <input type="hidden" name="form_action" value="change_password" />

          <div class="field">
            <label for="current_password">Текущий пароль</label>
            <input class="input" type="password" id="current_password" name="current_password" autocomplete="current-password" required />
          </div>

          <div class="field">
            <label for="new_password">Новый пароль (не менее 8 символов)</label>
            <input class="input" type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required />
          </div>

          <div class="field">
            <label for="confirm_password">Повторите новый пароль</label>
            <input class="input" type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required />
          </div>

          <button type="submit" class="btn btn--primary">Обновить пароль</button>
        </form>
      </section>
    </div>
  </main>
</body>
</html>
