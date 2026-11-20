<?php
/**
 * Пример конфигурации «Опоры».
 * Скопируйте в config.php и укажите свои данные. config.php не коммитится в git.
 */

return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'dbname'   => 'opora',
        'user'     => 'opora_app',
        'password' => 'укажите-пароль',
        'charset'  => 'utf8mb4',
    ],
    // Часовой пояс системы (раздел 7.10): всё время — московское
    'timezone'      => 'Europe/Moscow',
    // Имя сайта по умолчанию (используется, пока не задано в settings)
    'site_name'     => 'Опора',
    // Каталог логов ошибок (вне public)
    'storage_path'  => dirname(__DIR__) . '/storage',
];
