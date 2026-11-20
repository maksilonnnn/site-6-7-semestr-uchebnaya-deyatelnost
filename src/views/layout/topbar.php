<?php
/**
 * Верхняя панель (72px): хлебные крошки, учебный год, колокольчик уведомлений,
 * имя пользователя. Колокольчик — всем ролям, когда модуль включён (C.1).
 */
$user = $user ?? current_user();
?>
<header class="topbar">
    <div class="topbar-breadcrumb">
        <span class="crumb-top">Рабочее пространство</span>
        <span class="crumb-current"><?= e($title ?? '') ?></span>
    </div>
    <div class="topbar-right">
        <span class="academic-year"><?= e(setting('academic_year')) ?> учебный год</span>
        <?php if ($user && notifications_enabled()): ?>
            <button type="button" class="bell" id="notif-bell" aria-label="Уведомления" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                <?php if (($notifCount ?? 0) > 0): ?>
                    <span class="bell-badge"><?= $notifCount > 9 ? '9+' : $notifCount ?></span>
                <?php endif; ?>
            </button>
        <?php endif; ?>
        <?php if ($user): ?>
            <div class="user-chip">
                <div>
                    <div class="user-name"><?= e($user['last_name'] . ' ' . $user['first_name']) ?></div>
                    <div class="user-role"><?= e($user['role_title']) ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>
