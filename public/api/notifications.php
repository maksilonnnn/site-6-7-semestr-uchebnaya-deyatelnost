<?php
/** GET /api/notifications.php?limit=10 — список уведомлений и число непрочитанных (FR-NOTIF-3, 8). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_login();
if (!notifications_enabled()) {
    json_out(['ok' => true, 'items' => [], 'unread' => 0]);
}
$limit = (int) ($_GET['limit'] ?? 10);
$data = notifications_for((int) $user['id'], $limit);
foreach ($data['items'] as &$n) {
    $n['human_time'] = fmt_human_datetime($n['created_at']);
}
unset($n);
json_out(['ok' => true, 'items' => $data['items'], 'unread' => $data['unread']]);
