<?php
/**
 * Старт приложения (раздел 13.1): конфиг, сессия, БД, текущий пользователь.
 * Каждая страница начинается с require __DIR__ . '/../src/bootstrap.php';
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0'); // раздел 11.8: ошибки — в лог, не в браузер
ini_set('log_errors', '1');

require_once __DIR__ . '/config-loader.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/grades.php';
require_once __DIR__ . '/content.php';

date_default_timezone_set(config()['timezone'] ?? 'Europe/Moscow');
mb_internal_encoding('UTF-8');

// M7: массивы в обычных POST-полях (last_name[]=x, password[]=x) приводили к
// TypeError в trim()/password_verify(). Поля-массивы допускаем только по allowlist.
if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $arrayFields = ['options'];
    foreach ($_POST as $key => $value) {
        if (is_array($value) && !in_array($key, $arrayFields, true)) {
            $_POST[$key] = '';
        }
    }
}

if (PHP_SAPI !== 'cli') {
    // Сессия (раздел 11.5): httponly, samesite=Lax; secure добавляется на HTTPS-хостинге
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
    session_name('OPORA_SESSION');
    session_start();

    auth_check_blocked(); // FR-AUTH-10: блокировка проверяется на каждом запросе
}
