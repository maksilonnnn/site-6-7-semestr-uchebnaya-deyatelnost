<?php
/**
 * Настройки системы (таблица settings, раздел 8.2):
 * academic_year, site_name, registration_open, notifications_enabled.
 */

/** Доступ к кэшу по ссылке — чтобы settings_clear_cache() мог его сбросить. */
function &settings_cache(): ?array
{
    static $cache = null;
    return $cache;
}

function settings(): array
{
    $cache = &settings_cache();
    if ($cache === null) {
        $cache = [];
        foreach (db_all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
        $cache += [
            'academic_year'         => date('Y') . '/' . (date('Y') + 1),
            'site_name'             => config()['site_name'] ?? 'Опора',
            'registration_open'     => '1',
            'notifications_enabled' => '0', // в P0 модуль выключен (раздел 8.2)
        ];
    }
    return $cache;
}

function setting(string $key, ?string $default = null): ?string
{
    return settings()[$key] ?? $default;
}

function setting_bool(string $key): bool
{
    return (setting($key, '0') === '1');
}

function setting_set(string $key, string $value): void
{
    dbq(
        'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)',
        [$key, $value, now()]
    );
    settings_clear_cache();
}

/** Сброс кэша настроек после записи. */
function settings_clear_cache(): void
{
    $cache = &settings_cache();
    $cache = null;
}

/** Модуль уведомлений включён? (правило 34; в P0 — выключен) */
function notifications_enabled(): bool
{
    return setting_bool('notifications_enabled');
}
