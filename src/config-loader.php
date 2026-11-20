<?php
/**
 * Загрузка конфигурации: config.php (не в git) с откатом на config.example.php.
 */

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        if (is_file(__DIR__ . '/config.php')) {
            $cfg = require __DIR__ . '/config.php';
        } else {
            $cfg = require __DIR__ . '/config.example.php';
        }
    }
    return $cfg;
}
