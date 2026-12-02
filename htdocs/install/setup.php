<?php
declare(strict_types=1);

// Creates the first admin account, then refuses to run again (PRD 10.8).
chdir(dirname(__DIR__));
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/lib/certificate.php';
start_session();

if (q_val("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")) {
    http_response_code(403);
    exit(t('setup.locked'));
}

$errors = [];
$name = $username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = in_str('name');
    $username = strtolower(in_str('username'));
    $password = (string) ($_POST['password'] ?? '');
    if ($name === '' || len($name) > 100) {
        $errors[] = t('users.err_name');
    }
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
        $errors[] = t('users.err_username');
    }
    if (mb_strlen($password) < 8) {
        $errors[] = t('pw.err_short');
    }
    if (!$errors) {
        tx(function () use ($name, $username, $password) {
            q("INSERT INTO users (name, username, password_hash, role, must_change_password) VALUES (?, ?, ?, 'admin', 0)",
                [$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $logo = null;
            foreach (['logo.svg', 'logo.png'] as $f) {
                if (is_file(ROOT_DIR . '/assets/brand/' . $f)) {
                    $logo = 'assets/brand/' . $f;
                    break;
                }
            }
            q("INSERT INTO settings (`key`, value) VALUES ('logo_path', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)", [$logo]);
            q('INSERT INTO certificate_design (id, background_path, fields) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE background_path = VALUES(background_path), fields = VALUES(fields)',
                ['assets/brand/certificate-bg.png', json_encode(cert_default_fields())]);
        });
        header('Location: ../index.php?r=auth/login');
        exit;
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('setup.title')) ?> · Just Speak</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<main id="main" class="auth-wrap">
  <div class="auth-card"><div class="inner">
    <h1><?= e(t('setup.title')) ?></h1>
    <p class="muted"><?= e(t('setup.intro')) ?></p>
    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert"><?= icon('alert') ?><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div>
    <?php endif ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label for="name"><?= e(t('users.name')) ?></label><input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required></div>
      <div class="field"><label for="username"><?= e(t('login.username')) ?></label><input type="text" id="username" name="username" value="<?= e($username) ?>" maxlength="30" autocapitalize="none" required><p class="hint"><?= e(t('users.username_hint')) ?></p></div>
      <div class="field"><label for="password"><?= e(t('login.password')) ?></label><input type="password" id="password" name="password" autocomplete="new-password" required><p class="hint"><?= e(t('pw.hint')) ?></p></div>
      <button class="btn btn-primary" type="submit"><?= e(t('setup.submit')) ?></button>
    </form>
  </div></div>
</main>
</body>
</html>
