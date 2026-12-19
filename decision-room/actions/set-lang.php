<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

$requested = isset($_GET['lang']) && is_string($_GET['lang'])
    ? strtolower(trim($_GET['lang']))
    : '';

if (in_array($requested, SUPPORTED_LANGS, true)) {
    $_SESSION['lang'] = $requested;

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    setcookie('dr_lang', $requested, [
        'expires'  => time() + (30 * 86400),
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['dr_lang'] = $requested;
}

// Safely redirect back to same-origin HTTP_REFERER, or fallback to index.php
$fallbackUrl = app_url('index.php');
$redirectUrl = $fallbackUrl;

$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (is_string($referer) && $referer !== '') {
    $parsed = parse_url($referer);
    $currentHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    if (
        is_array($parsed) &&
        isset($parsed['scheme'], $parsed['host']) &&
        in_array(strtolower($parsed['scheme']), ['http', 'https'], true)
    ) {
        $refererHost = strtolower($parsed['host']) . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        $path = $parsed['path'] ?? '/';

        if (
            $currentHost !== '' &&
            $refererHost === $currentHost &&
            str_starts_with($path, '/') &&
            !str_starts_with($path, '//') &&
            !str_contains($path, 'actions/set-lang.php')
        ) {
            $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';
            $redirectUrl = $path . $query;
        }
    }
}

header('Location: ' . $redirectUrl);
exit;
