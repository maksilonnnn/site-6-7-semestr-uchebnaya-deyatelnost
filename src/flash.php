<?php
/**
 * Флеш-сообщения: успех/ошибка между запросами (POST-Redirect-GET).
 */

function flash_add(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get_all(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}
