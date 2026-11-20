<?php
/**
 * Общий каркас страницы (раздел 7): сайдбар 280px, верхняя панель 72px,
 * контент максимум 1280px. Доступные переменные: $user, $title, $active.
 */
if (!isset($user)) {
    $user = current_user();
}
$title = $title ?? 'Опора';
$active = $active ?? '';
$notifCount = null;
if ($user && notifications_enabled()) {
    $notifCount = (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — <?= e(setting('site_name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="logo-mark">Оп</div>
            <div>
                <div class="brand-name"><?= e(setting('site_name')) ?></div>
                <div class="brand-tagline">учиться получается</div>
            </div>
        </div>
        <?php render('layout/sidebar.php', ['user' => $user, 'active' => $active]); ?>
    </aside>
    <div class="main">
        <?php render('layout/topbar.php', ['user' => $user, 'notifCount' => $notifCount]); ?>
        <main class="content">
            <?php foreach (flash_get_all() as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?? '' ?>
        </main>
    </div>
    <?php if ($user && notifications_enabled()): ?>
        <div class="notif-panel" id="notif-panel" hidden>
            <div class="notif-head">
                <strong>Уведомления</strong>
                <button type="button" class="btn btn-ghost btn-sm" id="notif-read-all">Прочитать все</button>
            </div>
            <div class="notif-list" id="notif-list">
                <div class="notif-empty">Загрузка…</div>
            </div>
        </div>
    <?php endif; ?>
    <script>window.OPORA = { base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>, notif: <?= ($user && notifications_enabled()) ? 'true' : 'false' ?> };</script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <?php if ($user && notifications_enabled()): ?>
        <script src="<?= e(asset('js/notifications.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
