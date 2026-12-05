<?php
/** POST /api/notifications_read.php — пометить одно или все прочитанными (FR-NOTIF-6). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_login();
csrf_check();

$body = json_body();
$all = !empty($body['all']);
if ($all) {
    notifications_mark_read((int) $user['id'], null);
} elseif (isset($body['id']) && is_numeric($body['id']) && (int) $body['id'] > 0) {
    notifications_mark_read((int) $user['id'], (int) $body['id']);
} else {
    json_out(['ok' => false, 'error' => 'Не указано уведомление'], 422);
}
json_out(['ok' => true]);
