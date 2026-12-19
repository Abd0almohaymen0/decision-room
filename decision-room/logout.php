<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', t('error.csrf'));
        redirect_to('dashboard/index.php');
    }
    $activeLang = current_lang();
    logout_user();
    start_secure_session();
    $_SESSION['lang'] = $activeLang;
    set_flash('success', t('flash.signed_out'));
    redirect_to('login.php');
}

// Fallback GET guard: redirect authenticated users back to dashboard
if (is_logged_in()) {
    redirect_to('dashboard/index.php');
}

redirect_to('index.php');
