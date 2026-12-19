<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_guest();

$errors = [];
$old    = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = t('error.csrf');
    } else {
        $name            = trim((string) ($_POST['name'] ?? ''));
        $email           = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $old['name']  = $name;
        $old['email'] = $email;

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = t('auth.err_name_len');
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = t('auth.err_email_invalid');
        }

        if (strlen($password) < 8) {
            $errors[] = t('auth.err_password_min');
        }

        if ($password !== $confirmPassword) {
            $errors[] = t('auth.err_password_mismatch');
        }

        if (empty($errors)) {
            $pdo = get_db();

            // Check email uniqueness
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $check->execute([':email' => $email]);
            if ($check->fetch()) {
                $errors[] = t('auth.err_email_exists');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    'INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'
                );
                $insert->execute([
                    ':name'     => $name,
                    ':email'    => $email,
                    ':password' => $hash,
                ]);

                $userId = (int) $pdo->lastInsertId();
                login_user([
                    'id'    => $userId,
                    'name'  => $name,
                    'email' => $email,
                ]);

                set_flash('success', tf('flash.welcome_new', $name));
                redirect_to('dashboard/index.php');
            }
        }
    }
}

$pageTitle         = t('auth.register_title');
$bodyClass         = 'page-auth';
$hideGlobalFlashes = true;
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
            <h1 class="h3 mb-1"><?= e(t('auth.register_heading')) ?></h1>
            <p class="text-secondary-dr small mb-0"><?= e(t('auth.register_subtitle')) ?></p>
        </div>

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

        <form method="POST" action="<?= e(app_url('register.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="name" class="form-label dr-label"><?= e(t('auth.name_label')) ?></label>
                <input
                    type="text"
                    class="form-control dr-input"
                    id="name"
                    name="name"
                    value="<?= e($old['name']) ?>"
                    placeholder="<?= e(t('auth.name_placeholder')) ?>"
                    required
                    minlength="2"
                    maxlength="100"
                    autocomplete="name"
                >
            </div>

            <div class="mb-3">
                <label for="email" class="form-label dr-label"><?= e(t('auth.email_label')) ?></label>
                <input
                    type="email"
                    class="form-control dr-input"
                    id="email"
                    name="email"
                    value="<?= e($old['email']) ?>"
                    placeholder="<?= e(t('auth.email_placeholder')) ?>"
                    required
                    maxlength="150"
                    autocomplete="email"
                >
            </div>

            <div class="mb-3">
                <label for="password" class="form-label dr-label"><?= e(t('auth.password_label')) ?></label>
                <input
                    type="password"
                    class="form-control dr-input"
                    id="password"
                    name="password"
                    placeholder="<?= e(t('auth.new_password_placeholder')) ?>"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </div>

            <div class="mb-4">
                <label for="confirm_password" class="form-label dr-label"><?= e(t('auth.confirm_password_label')) ?></label>
                <input
                    type="password"
                    class="form-control dr-input"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="<?= e(t('auth.confirm_password_placeholder')) ?>"
                    required
                    minlength="8"
                    autocomplete="new-password"
                >
            </div>

            <button type="submit" class="btn btn-dr-primary w-100 py-2">
                <?= e(t('auth.register_title')) ?>
                <i data-lucide="arrow-right" class="icon-xs"></i>
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top border-dr">
            <span class="small text-secondary-dr"><?= e(t('auth.already_prompt')) ?></span>
            <a href="<?= e(app_url('login.php')) ?>" class="small fw-semibold ms-1"><?= e(t('nav.sign_in')) ?></a>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
