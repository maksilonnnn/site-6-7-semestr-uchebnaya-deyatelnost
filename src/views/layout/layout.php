<?php
/**
 * Общий каркас страницы (раздел 7): сайдбар 280px, верхняя панель 72px,
 * контент максимум 1280px. Доступные переменные: $user, $title, $active.
 */
if (!isset($user)) {
    $user = current_user();
}
$title = $title ?? 'Страница';
$active = $active ?? '';
$notifEnabled = $user && notifications_enabled();
$notifCount = null;
if ($notifEnabled) {
    $notifCount = (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <script>window.OPORA = { base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>, notif: <?= $notifEnabled ? 'true' : 'false' ?> };</script>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app">
    <aside class="sidebar">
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
    <?php if ($notifEnabled): ?>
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
    <?php if ($user): ?>
        <div class="modal" id="logout-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
            <div class="modal-card">
                <h3 id="logout-modal-title">Выйти из аккаунта?</h3>
                <p class="modal-text">Сессия завершится. Чтобы вернуться, снова введите email и пароль.</p>
                <div class="modal-actions">
                    <button type="button" class="btn btn-ghost" data-modal-close>Отмена</button>
                    <button type="button" class="btn btn-primary" id="logout-confirm">Выйти</button>
                </div>
            </div>
        </div>
        <div class="modal" id="confirm-modal" data-modal role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
            <div class="modal-card">
                <h3 id="confirm-modal-title">Подтвердите действие</h3>
                <p class="modal-text" id="confirm-modal-text"></p>
                <div class="modal-actions">
                    <button type="button" class="btn btn-ghost" data-modal-close>Отмена</button>
                    <button type="button" class="btn btn-danger" id="confirm-modal-ok">Подтвердить</button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
    <?php if ($notifEnabled): ?>
        <script src="<?= e(asset('js/notifications.js')) ?>"></script>
    <?php endif; ?>
</body>
</html>
