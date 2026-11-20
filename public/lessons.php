<?php
/** Список уроков с прогрессом (FR-LESSON-1). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$lessons = lessons_for_student((int) $user['id']);
foreach ($lessons as &$l) {
    $l['questions'] = (int) db_val(
        'SELECT COUNT(*) FROM questions q JOIN tests t ON t.id = q.test_id
         WHERE t.lesson_id = ? AND t.is_current = 1 AND t.is_published = 1',
        [$l['id']]
    );
}
unset($l);

page('student/lessons.php', ['user' => $user, 'lessons' => $lessons],
    ['title' => 'Уроки', 'active' => 'lessons', 'user' => $user]);
