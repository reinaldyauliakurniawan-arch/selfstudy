<?php
/** @var string $content @var string $title */
$u = user();
$current = explode('/', (string) ($_GET['r'] ?? 'home/index'))[0];
$scripts = $scripts ?? [];
$bare = $bare ?? false;
$nav = [];
if ($u && !$u['must_change_password']) {
    $nav = match ($u['role']) {
        'student' => [['home', 'home/index', 'nav.home'], ['exam', 'exam/index', 'nav.tests'], ['progress', 'progress/me', 'nav.my_progress'], ['reports', 'reports/index', 'nav.reports']],
        'tutor' => [['home', 'home/index', 'nav.home'], ['classes', 'classes/index', 'nav.classes'], ['questions', 'questions/index', 'nav.question_bank'], ['tests', 'tests/index', 'nav.tests']],
        'admin' => [['home', 'home/index', 'nav.home'], ['classes', 'classes/index', 'nav.classes_admin'], ['questions', 'questions/index', 'nav.question_bank'], ['tests', 'tests/index', 'nav.tests'], ['users', 'users/index', 'nav.users'], ['programs', 'programs/index', 'nav.programs'], ['settings', 'settings/general', 'nav.settings']],
    };
}
$aliases = ['passages' => 'questions', 'progress' => $u && $u['role'] !== 'student' ? 'classes' : 'progress'];
$active = $aliases[$current] ?? $current;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title !== '' ? $title . ' · Just Speak' : 'Just Speak') ?></title>
<link rel="icon" type="image/png" href="assets/brand/favicon.png">
<link rel="preload" href="assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-csrf="<?= e(csrf_token()) ?>">
<a class="skip-link" href="#main"><?= e(t('a11y.skip')) ?></a>
<?php if ($u && !$bare): ?>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= e(url('home/index')) ?>"><?= logo_html('logo') ?></a>
    <?php if ($nav): ?>
    <button class="btn btn-ghost nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav"><?= icon('menu') ?><span><?= e(t('nav.menu')) ?></span></button>
    <nav id="main-nav" class="main-nav" aria-label="<?= e(t('nav.label')) ?>">
      <ul>
        <?php foreach ($nav as [$key, $route, $label]): ?>
        <li><a href="<?= e(url($route)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(t($label)) ?></a></li>
        <?php endforeach ?>
      </ul>
    </nav>
    <?php endif ?>
    <details class="profile">
      <summary aria-label="<?= e($u['name']) ?>"><?= icon('user') ?><span class="profile-name"><?= e($u['name']) ?></span></summary>
      <div class="profile-menu">
        <p class="muted small"><?= e('@' . $u['username']) ?> · <?= e(t('role.' . $u['role'])) ?></p>
        <a href="<?= e(url('auth/password')) ?>"><?= e(t('nav.change_password')) ?></a>
        <form method="post" action="<?= e(url('auth/logout')) ?>"><?= csrf_field() ?><button type="submit" class="linklike"><?= e(t('nav.logout')) ?></button></form>
      </div>
    </details>
  </div>
</header>
<?php endif ?>
<main id="main" tabindex="-1" class="<?= e($mainClass ?? 'container') ?>">
<?php foreach (take_flash() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= icon($f['type'] === 'error' ? 'alert' : ($f['type'] === 'warning' ? 'alert' : 'check')) ?><span><?= e($f['msg']) ?></span></div>
<?php endforeach ?>
<?= $content ?>
</main>
<?php if (!$bare): ?>
<footer class="site-footer"><div class="container"><span>© <?= date('Y') ?> Just Speak</span></div></footer>
<?php endif ?>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts as $s): ?>
<script src="<?= e(asset($s)) ?>"></script>
<?php endforeach ?>
</body>
</html>
