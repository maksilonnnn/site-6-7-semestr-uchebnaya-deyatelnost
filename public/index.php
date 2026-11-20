<?php
/** Главная (FR-HOME-1): гостю — описание курса и кнопки входа. */
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
if ($user) {
    redirect(role_home($user['role_code'])); // FR-AUTH-8
}

$content = render('layout/hero.php');
require __DIR__ . '/../src/views/layout/guest.php';
