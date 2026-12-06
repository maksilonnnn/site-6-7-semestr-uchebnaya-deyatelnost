<?php
/** POST /api/grade.php — поставить/изменить; DELETE через POST delete=true (FR-GRADE-8, 9). */
require_once __DIR__ . '/../../src/bootstrap.php';

$user = require_role(ROLE_TEACHER, ROLE_ADMIN);
csrf_check();

$body = json_body();

// удаление
if (!empty($body['delete'])) {
    [$ok, $err] = grade_delete($user, (int) ($body['grade_id'] ?? 0));
    json_out(['ok' => $ok] + ($ok ? [] : ['error' => $err]));
}

// постановка/изменение
$studentId = (int) ($body['student_id'] ?? 0);
$scope = ($body['scope'] ?? '') === 'topic' ? 'topic' : 'test';
$value = (int) ($body['value'] ?? 0);
$testId = (int) ($body['test_id'] ?? 0) ?: null;
$topicId = (int) ($body['topic_id'] ?? 0) ?: null;

if ($scope === 'topic' && !$topicId) {
    json_out(['ok' => false, 'error' => 'Не указана тема'], 422);
}
if ($scope === 'test' && !$testId) {
    json_out(['ok' => false, 'error' => 'Не указан тест'], 422);
}

$comment = $body['comment'] ?? '';
$comment = is_string($comment) ? trim($comment) : '';

[$ok, $err] = grade_set($user, $studentId, $scope, $testId, $topicId, $value, $comment);
json_out(['ok' => $ok] + ($ok ? [] : ['error' => $err]), $ok ? 200 : 422);
