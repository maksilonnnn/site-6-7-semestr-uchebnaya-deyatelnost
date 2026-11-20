<?php
/** GET /api/results.php?test_id= — результаты теста для преподавателя (FR-TEST-13). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_TEACHER, ROLE_ADMIN);
$testId = (int) ($_GET['test_id'] ?? 0);
$classId = ($_GET['class_id'] ?? '') !== '' ? (int) $_GET['class_id'] : null;

$results = test_results_for_teacher($user, $testId, $classId);
json_out([
    'ok' => true,
    'results' => array_map(fn($r) => [
        'attempt_id' => (int) $r['id'],
        'student' => $r['last_name'] . ' ' . $r['first_name'],
        'status' => $r['status'],
        'score' => (int) $r['score'],
        'max_score' => (int) $r['max_score'],
        'started_at' => $r['started_at'],
        'finished_at' => $r['finished_at'],
    ], $results),
]);
