<?php
/** Главная (FR-HOME-1): гостю — описание курса и кнопки входа. */
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
if ($user) {
    redirect(role_home($user['role_code'])); // FR-AUTH-8
}

// Рендерим героя в переменную: вывод в поток до подключения обёртки
// ломал бы порядок DOM (шапка оказалась бы после контента).
ob_start();
render('layout/hero.php');
$content = ob_get_clean();
require __DIR__ . '/../src/views/layout/guest.php';
