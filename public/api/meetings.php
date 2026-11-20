<?php
/** GET /api/meetings.php?class_id= — список встреч класса (только своих классов/класс ученика). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_login();
$classId = (int) ($_GET['class_id'] ?? 0);

if ($user['role_code'] === ROLE_TEACHER && !teacher_owns_class((int) $user['id'], $classId)) {
    json_out(['ok' => false, 'error' => 'Класс не ваш'], 403);
}
if ($user['role_code'] === ROLE_STUDENT && (int) $user['class_id'] !== $classId) {
    json_out(['ok' => false, 'error' => 'Недоступно'], 403);
}
if ($user['role_code'] !== ROLE_ADMIN && $user['role_code'] !== ROLE_TEACHER && $user['role_code'] !== ROLE_STUDENT) {
    json_out(['ok' => false, 'error' => 'Недоступно'], 403);
}

$meetings = meetings_for_class($classId);
json_out(['ok' => true] + $meetings);
