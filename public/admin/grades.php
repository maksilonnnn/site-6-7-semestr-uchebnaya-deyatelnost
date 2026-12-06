<?php
/** Классы и оценки (FR-ADMIN-6 раздел 3.2): журнал любого класса; R8 — редактирование оценок. */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$classes = db_all('SELECT * FROM classes ORDER BY name');
$selected = $classes[0] ?? null;
if (($_GET['class_id'] ?? '') !== '') {
    foreach ($classes as $c) {
        if ((int) $c['id'] === (int) $_GET['class_id']) {
            $selected = $c;
        }
    }
}

// R8: тема журнала выбирается, а не захардкожена первой
$topics = db_all('SELECT id, title FROM topics ORDER BY id');
$topicId = (int) ($_GET['topic_id'] ?? 0);
$topicOk = false;
foreach ($topics as $t) {
    if ((int) $t['id'] === $topicId) {
        $topicOk = true;
    }
}
if (!$topicOk) {
    $topicId = (int) ($topics[0]['id'] ?? 0);
}

$book = $selected
    ? gradebook_for_class((int) $selected['id'], $topicId)
    : ['columns' => [], 'rows' => []];

page('admin/grades.php', [
    'user' => $user, 'classes' => $classes, 'selected' => $selected,
    'topics' => $topics, 'topicId' => $topicId, 'book' => $book,
], ['title' => 'Классы и оценки', 'active' => 'a-grades', 'user' => $user]);
