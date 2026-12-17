<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (
    !empty($_SESSION['admin_id']) &&
    !empty($_SESSION['admin_pwd_sig']) &&
    !empty($_SESSION['last_activity']) &&
    (time() - (int) $_SESSION['last_activity']) <= ADMIN_SESSION_TIMEOUT
) {
    header('Location: index.php');
    exit;
}

$error = '';
$notice = isset($_GET['timeout']) ? 'Сессия завершена из-за длительного бездействия. Войдите снова.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $notice = '';

    $login = trim(scalarString($_POST['login'] ?? null));
    $pass  = scalarString($_POST['password'] ?? null);
    $ip    = getClientIp();
    $loginKey = $ip . '|' . mb_strtolower($login);

    $rlIp    = checkRateLimit('login_ip', $ip, 20, 300, false, true);
    $rlLogin = checkRateLimit('login', $loginKey, 5, 60, false, true);

    if (!$rlIp['allowed'] || !$rlLogin['allowed']) {
        $waitSec = max($rlIp['retryAfter'], $rlLogin['retryAfter']);
        $error = "Слишком много попыток входа. Повторите через {$waitSec} сек.";
    } elseif ($login === '' || $pass === '') {
        $error = 'Введите логин и пароль.';
    } else {
        $dummyHash = '$2y$12$VhbjO3ss4ta3Nv2tf32jy.bFXNM8/SVTYsCC8zay8wVmha2dmCvM2';
        $user = false;
        $hashToVerify = $dummyHash;

        if (strlen($pass) <= 128) {
            $pdo = getPDO();
            $stmt = $pdo->prepare('SELECT id, login, password_hash, role FROM users WHERE login = ? LIMIT 1');
            $stmt->execute([$login]);
            $user = $stmt->fetch();
            if ($user) {
                $hashToVerify = (string) $user['password_hash'];
            }
        }

        $verified = strlen($pass) <= 128 && password_verify($pass, $hashToVerify);

        if ($user && $verified) {
            clearRateLimit('login', $loginKey);
            session_regenerate_id(true);
            regenerateCsrfToken();
            $_SESSION['admin_id']      = (int) $user['id'];
            $_SESSION['admin_login']   = $user['login'];
            $_SESSION['admin_role']    = $user['role'];
            $_SESSION['admin_pwd_sig'] = hash('sha256', (string) $user['password_hash']);
            $_SESSION['last_activity'] = time();
            header('Location: index.php');
            exit;
        }

        checkRateLimit('login', $loginKey, 5, 60, true, true);
        checkRateLimit('login_ip', $ip, 20, 300, true, true);

        $rlLoginAfter = checkRateLimit('login', $loginKey, 5, 60, false, true);
        $rlIpAfter    = checkRateLimit('login_ip', $ip, 20, 300, false, true);
        if (!$rlLoginAfter['allowed'] || !$rlIpAfter['allowed']) {
            $waitSec = max($rlLoginAfter['retryAfter'], $rlIpAfter['retryAfter']);
            $error = "Слишком много неудачных попыток. Вход заблокирован на {$waitSec} сек.";
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Вход | Монолит Кухни CRM</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg" />
  <link rel="stylesheet" href="../assets/css/admin.css?v=20261215" />
</head>
<body class="auth-page">
  <form class="auth-card" method="POST" action="login.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>" />
    <div class="auth-card__brand">Монолит Кухни</div>
    <h1 class="auth-card__title">Вход в панель управления</h1>

    <?php if ($error !== ''): ?>
      <div class="alert alert--error"><?= e($error) ?></div>
    <?php elseif ($notice !== ''): ?>
      <div class="alert alert--error"><?= e($notice) ?></div>
    <?php endif; ?>

    <div class="field">
      <label for="login">Логин</label>
      <input class="input" type="text" id="login" name="login" autocomplete="username" required autofocus />
    </div>

    <div class="field">
      <label for="password">Пароль</label>
      <input class="input" type="password" id="password" name="password" maxlength="128" autocomplete="current-password" required />
    </div>

    <button class="btn btn--primary" type="submit" style="width:100%; margin-top:8px;">Войти</button>
  </form>
</body>
</html>
