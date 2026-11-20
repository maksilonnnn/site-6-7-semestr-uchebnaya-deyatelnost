<?php
/**
 * Подключение к БД (раздел 11.2): PDO, только prepared statements,
 * эмуляция prepares выключена, ошибки — исключения.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = config()['db'];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['dbname'],
            $cfg['charset']
        );
        try {
            $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            error_log('[opora] DB connect failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Ошибка подключения к базе данных. Проверьте config.php и запущен ли MySQL.');
        }
    }
    return $pdo;
}

/** Выполнить запрос с параметрами, вернуть statement. */
function dbq(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Одна строка или null. */
function db_row(string $sql, array $params = []): ?array
{
    $row = dbq($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** Скалярное значение первого столбца. */
function db_val(string $sql, array $params = [])
{
    $v = dbq($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Все строки. */
function db_all(string $sql, array $params = []): array
{
    return dbq($sql, $params)->fetchAll();
}
