<?php
/** Вопросы теста (маршрут из раздела 6.3) — редактирование живёт в test_edit.php.
 * Доступ: преподаватель и администратор (R3). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);
$testId = (int) ($_GET['test_id'] ?? 0);
redirect('teacher/test_edit.php?id=' . $testId);
