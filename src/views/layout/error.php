<?php
/** Страницы ошибок: 403, 404, заблокированный аккаунт (раздел 7.8). */
$code = $code ?? '404';
$title = $title ?? 'Ошибка';
$message = $message ?? '';
$user = current_user();
$homeHref = $user ? url(role_home($user['role_code'])) : url('index.php');
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($code) ?> — <?= e(setting('site_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app">
    <main class="error-page">
        <div class="error-code"><?= e($code) ?></div>
        <h1><?= e($title) ?></h1>
        <p style="color:var(--text-muted)"><?= e($message) ?></p>
        <p><a class="btn btn-primary" href="<?= e($homeHref) ?>">На главную</a></p>
    </main>
</body>
</html>
