<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_guest();

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = t('error.csrf');
    } else {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $oldEmail = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = t('auth.err_email_invalid');
        }

        if ($password === '') {
            $errors[] = t('auth.err_password_empty');
        }

        if (empty($errors)) {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, (string) $user['password'])) {
                login_user($user);
                set_flash('success', tf('flash.welcome_back', $user['name']));
                redirect_to('dashboard/index.php');
            } else {
                $errors[] = t('auth.err_invalid_creds');
            }
        }
    }
}

$pageTitle         = t('auth.login_title');
$bodyClass         = 'page-auth';
$hideGlobalFlashes = true;
$pageFlashes       = consume_flashes();
require __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card glass-card">
        <div class="auth-lang-bar">
            <?= render_lang_switcher() ?>
        </div>

        <div class="text-center mb-4">
            <a href="<?= e(app_url('index.php')) ?>" class="brand-lockup justify-content-center mb-3">
                <img src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="<?= e(t('app.name')) ?>" class="brand-mark">
                <span class="brand-title"><?= e(t('app.name')) ?></span>
            </a>
            <h1 class="h3 mb-1"><?= e(t('auth.login_heading')) ?></h1>
            <p class="text-secondary-dr small mb-0"><?= e(t('app.tagline')) ?></p>
        </div>

        <?php foreach ($pageFlashes as $flash): ?>
            <div class="dr-alert dr-alert-<?= e($flash['type']) ?> mb-3" role="alert">
                <i data-lucide="info" class="icon-sm flex-shrink-0"></i>
                <span><?= e($flash['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if (!empty($errors)): ?>
            <div class="dr-alert dr-alert-danger mb-4" role="alert">
                <i data-lucide="alert-octagon" class="icon-sm flex-shrink-0"></i>
                <div>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(app_url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="email" class="form-label dr-label"><?= e(t('auth.email_label')) ?></label>
                <input
                    type="email"
                    class="form-control dr-input"
                    id="email"
                    name="email"
                    value="<?= e($oldEmail) ?>"
                    placeholder="<?= e(t('auth.email_placeholder')) ?>"
                    required
                    autocomplete="email"
                >
            </div>

            <div class="mb-4">
                <label for="password" class="form-label dr-label"><?= e(t('auth.password_label')) ?></label>
                <input
                    type="password"
                    class="form-control dr-input"
                    id="password"
                    name="password"
                    placeholder="<?= e(t('auth.password_placeholder')) ?>"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn btn-dr-primary w-100 py-2">
                <?= e(t('nav.sign_in')) ?>
                <i data-lucide="log-in" class="icon-xs"></i>
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top border-dr">
            <span class="small text-secondary-dr"><?= e(t('auth.new_prompt')) ?></span>
            <a href="<?= e(app_url('register.php')) ?>" class="small fw-semibold ms-1"><?= e(t('auth.create_link')) ?></a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
