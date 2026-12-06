<?php
/**
 * Пример конфигурации.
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
    // Лимит успешных регистраций с одного IP за час (школьный NAT — целый класс)
    'registration_success_limit_per_hour' => 30,
    // Имя сайта по умолчанию (используется, пока не задано в settings)
    // Каталог логов ошибок (вне public)
    'storage_path'  => dirname(__DIR__) . '/storage',
];
