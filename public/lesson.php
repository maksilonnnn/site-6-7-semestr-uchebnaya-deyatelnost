<?php
/** Теория урока (FR-LESSON-2, 3): «Начать урок» — POST, прогресс без отката. */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$id = (int) ($_GET['id'] ?? 0);
$lesson = lesson_view($id);
if (!$lesson) {
    http_404();
}

// «Начать урок» — явный POST, не GET-побочный эффект (FR-LESSON-3, C.1)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    lesson_start((int) $user['id'], $id);
    flash_add('success', 'Урок начат: прогресс сохранён');
    redirect('lesson.php?id=' . $id);
}

$progress = lesson_progress_of((int) $user['id'], $id);
$test = current_test_for_lesson($id);

$all = lessons_for_student((int) $user['id']);
$prev = $next = null;
foreach ($all as $i => $l) {
    if ((int) $l['id'] === $id) {
        $prev = $all[$i - 1] ?? null;
        $next = $all[$i + 1] ?? null;
    }
}
$total = count($all);

page('student/lesson.php', [
    'user' => $user, 'lesson' => $lesson, 'progress' => $progress, 'test' => $test,
    'prev' => $prev, 'next' => $next, 'total' => $total, 'all' => $all,
], ['title' => $lesson['title'], 'active' => 'lessons', 'user' => $user]);
