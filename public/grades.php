<?php
/** Мои оценки (FR-GRADE-4, правило 6): только свои; средняя по теме — та же формула. */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_role(ROLE_STUDENT);

$topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
$grades = grades_for_student((int) $user['id']);
$avg = topic_average($topicId, (int) $user['id']);

page('student/grades.php', ['user' => $user, 'grades' => $grades, 'avg' => $avg],
    ['title' => 'Мои оценки', 'active' => 'grades', 'user' => $user]);
