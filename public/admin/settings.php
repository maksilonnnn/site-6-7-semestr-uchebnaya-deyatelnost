<?php
/** Настройки системы (FR-ADMIN-9): учебный год, название сайта, регистрация, уведомления. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $year = trim($_POST['academic_year'] ?? '');
    $site = trim($_POST['site_name'] ?? '');
    if (!valid_academic_year($year)) {
        flash_add('error', 'Учебный год должен быть в формате 2026/2027');
    } elseif (mb_strlen($site) < 2 || mb_strlen($site) > 100) {
        flash_add('error', 'Название сайта: 2–100 символов');
    } else {
        setting_set('academic_year', $year);
        setting_set('site_name', $site);
        setting_set('registration_open', isset($_POST['registration_open']) ? '1' : '0');
        setting_set('notifications_enabled', isset($_POST['notifications_enabled']) ? '1' : '0');
        flash_add('success', 'Настройки сохранены');
    }
    redirect('admin/settings.php');
}

page('admin/settings.php', ['user' => $user],
    ['title' => 'Настройки', 'active' => 'a-settings', 'user' => $user]);
