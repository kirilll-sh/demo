<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/db.php';

use App\Http\RequestContext;
use App\Support\Sanitizer;

$isHttps = RequestContext::isHttps($_SERVER);

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => $isHttps,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' https:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");

const ADMIN_SESSION_TIMEOUT = 1800;

function destroyAdminSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?: '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => 'Strict',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function requireAuth(): void
{
    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_pwd_sig'])) {
        destroyAdminSession();
        header('Location: login.php');
        exit;
    }

    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    if ($lastActivity <= 0 || (time() - $lastActivity) > ADMIN_SESSION_TIMEOUT) {
        destroyAdminSession();
        header('Location: login.php?timeout=1');
        exit;
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT id, login, password_hash, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $user = $stmt->fetch();

    if (
        !$user ||
        !hash_equals((string) $_SESSION['admin_pwd_sig'], hash('sha256', (string) $user['password_hash']))
    ) {
        destroyAdminSession();
        header('Location: login.php');
        exit;
    }

    $_SESSION['admin_login']   = $user['login'];
    $_SESSION['admin_role']    = $user['role'];
    $_SESSION['last_activity'] = time();
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function regenerateCsrfToken(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $token = scalarString($_POST['csrf_token'] ?? null);
    if ($token === '' || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        exit('Обновите страницу и попробуйте ещё раз.');
    }
}

function e(?string $value): string
{
    return Sanitizer::escapeHtml($value);
}
