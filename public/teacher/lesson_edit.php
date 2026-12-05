<?php
/** Создание и редактирование урока (FR-LESSON-5, 7; валидация — раздел 10.2). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$id = (int) ($_GET['id'] ?? 0);
$lesson = $id ? db_row('SELECT * FROM lessons WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
if ($id && !$lesson) {
    http_404();
}
if ($lesson && !can_edit_material($user, $lesson['created_by'])) {
    http_403('Редактировать может только автор урока или администратор.');
}

$errors = [];
$old = [
    'title' => $lesson['title'] ?? '', 'summary' => $lesson['summary'] ?? '',
    'content_md' => $lesson['content_md'] ?? '', 'estimated_minutes' => $lesson['estimated_minutes'] ?? 15,
    'sort_order' => $lesson['sort_order'] ?? (int) db_val('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM lessons') ,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? ($k === 'content_md' ? '' : ''));
    }
    $v = [
        'title' => mb_strlen($old['title']) >= 3 && mb_strlen($old['title']) <= 150,
        'summary' => mb_strlen($old['summary']) <= 300,
        'content' => mb_strlen($old['content_md']) >= 1 && mb_strlen($old['content_md']) <= 50000,
        'minutes' => (int) $old['estimated_minutes'] >= 1 && (int) $old['estimated_minutes'] <= 180,
        'sort' => (int) $old['sort_order'] >= 1 && (int) $old['sort_order'] <= 999,
    ];
    if (!$v['title']) $errors['title'] = 'Название: 3–150 символов';
    if (!$v['summary']) $errors['summary'] = 'Описание: до 300 символов';
    if (!$v['content']) $errors['content_md'] = 'Теория: 1–50 000 символов';
    if (!$v['minutes']) $errors['estimated_minutes'] = 'Время изучения: 1–180 минут';
    if (!$v['sort']) $errors['sort_order'] = 'Порядок: 1–999';

    if (!$errors) {
        $topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
        $wasPublished = $lesson && (int) $lesson['is_published'] === 1;
        $isPublished = isset($_POST['publish']) ? 1 : ($wasPublished ? 1 : 0);

        if ($lesson) {
            dbq(
                'UPDATE lessons SET title = ?, summary = ?, content_md = ?, estimated_minutes = ?, sort_order = ?, is_published = ?, published_at = COALESCE(published_at, ?), updated_at = ? WHERE id = ?',
                [$old['title'], $old['summary'] ?: null, $old['content_md'], (int) $old['estimated_minutes'],
                 (int) $old['sort_order'], $isPublished, $isPublished ? now() : null, now(), $id]
            );
            $action = 'Урок сохранён';
        } else {
            dbq(
                'INSERT INTO lessons (topic_id, title, summary, content_md, estimated_minutes, sort_order, created_by, is_published, published_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$topicId, $old['title'], $old['summary'] ?: null, $old['content_md'], (int) $old['estimated_minutes'],
                 (int) $old['sort_order'], (int) $user['id'], $isPublished, $isPublished ? now() : null, now()]
            );
            $id = (int) db()->lastInsertId();
            $action = 'Урок создан';
        }

        // Переход из черновика в публикацию — уведомление ученикам курса (правило 12)
        if ($isPublished && !$wasPublished) {
            foreach (db_all(
                "SELECT id FROM users WHERE class_id IS NOT NULL AND deleted_at IS NULL AND is_blocked = 0
                 AND role_id = (SELECT id FROM roles WHERE code = 'student')"
            ) as $u) {
                notify_user((int) $u['id'], 'lesson_published', [
                    'title' => $old['title'], 'id' => $id, 'entity_type' => 'lesson', 'entity_id' => $id,
                ]);
            }
            notify_admins('system_published', [
                'teacher' => $user['last_name'] . ' ' . $user['first_name'],
                'type' => 'урок', 'title' => $old['title'],
                'entity_type' => 'lesson', 'entity_id' => $id,
            ]);
        }
        flash_add('success', $action . ($isPublished ? ' (опубликован)' : ' (черновик)'));
        redirect('teacher/lesson_edit.php?id=' . $id);
    }
}

page('teacher/lesson_edit.php', [
    'user' => $user, 'lesson' => $lesson, 'errors' => $errors, 'old' => $old,
], ['title' => $lesson ? 'Редактирование урока' : 'Новый урок', 'active' => $user['role_code'] === ROLE_ADMIN ? 'a-materials' : 't-lessons', 'user' => $user]);
