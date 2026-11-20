<?php
/** POST /api/notifications_read.php — пометить одно или все прочитанными (FR-NOTIF-6). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_login();
csrf_check();

$body = json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
$all = !empty($body['all']);
$id = isset($body['id']) ? (int) $body['id'] : null;

notifications_mark_read((int) $user['id'], $all ? null : $id);
json_out(['ok' => true]);
