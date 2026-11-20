<?php
/** Выход: только POST с CSRF-токеном (FR-AUTH-11). */
require_once __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();
auth_logout();
session_start();
flash_add('success', 'Вы вышли из системы');
redirect('login.php');
