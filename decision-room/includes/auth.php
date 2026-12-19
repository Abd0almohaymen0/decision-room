<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/**
 * Starts a hardened PHP session if not already active.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Returns the full application URL for a relative path.
 */
function app_url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return (APP_BASE_URL !== '' ? APP_BASE_URL : '') . '/' . $clean;
}

/**
 * Redirects safely to an internal path and terminates execution.
 */
function redirect_to(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Checks whether a user is currently authenticated.
 */
function is_logged_in(): bool
{
    start_secure_session();
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/**
 * Returns the authenticated user's ID, or null if not signed in.
 */
function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Returns the authenticated user's session profile array.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'    => (int) $_SESSION['user_id'],
        'name'  => (string) ($_SESSION['user_name'] ?? (function_exists('t') ? t('common.user') : 'User')),
        'email' => (string) ($_SESSION['user_email'] ?? ''),
    ];
}

/**
 * Logs in a user and regenerates the session ID to prevent session fixation.
 */
function login_user(array $user): void
{
    start_secure_session();
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = (string) $user['name'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroys the current user session completely.
 */
function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Protects authenticated routes; redirects guests to login.php.
 */
function require_auth(): void
{
    if (!is_logged_in()) {
        $msg = function_exists('t') ? t('flash.auth_required') : 'Please sign in to access your Decision Room workspace.';
        set_flash('warning', $msg);
        redirect_to('login.php');
    }
}

/**
 * Redirects already-authenticated users away from login/register pages.
 */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect_to('dashboard/index.php');
    }
}

/**
 * Generates or returns the active CSRF token for the session.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validates a submitted CSRF token against the session token.
 */
function verify_csrf(?string $submittedToken): bool
{
    start_secure_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submittedToken) || $submittedToken === '' || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $submittedToken);
}

/**
 * Stores a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears all queued flash notifications.
 */
function consume_flashes(): array
{
    start_secure_session();
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return is_array($flashes) ? $flashes : [];
}
