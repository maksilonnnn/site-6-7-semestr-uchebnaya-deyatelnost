<?php
/** Мои уроки: все уроки курса; свои — редактирование и удаление, чужие — чтение (раздел 3.3).
 * Удаление урока (R1): мягкое — заполняется deleted_at. Урок исчезает из курса
 * и списков, история попыток и оценок сохраняется (как у пользователей, M2). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete_lesson') {
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $lesson = db_row('SELECT * FROM lessons WHERE id = ? AND deleted_at IS NULL', [$lessonId]);
        if (!$lesson) {
            flash_add('error', 'Урок не найден или уже удалён');
            redirect('teacher/lessons.php');
        }
        if (!can_edit_material($user, $lesson['created_by'])) {
            http_403('Удалять урок может только его автор или администратор.');
        }
        // Мягкое удаление: все списки фильтруют deleted_at IS NULL.
        dbq('UPDATE lessons SET deleted_at = ?, is_published = 0, updated_at = ? WHERE id = ?',
            [now(), now(), $lessonId]);
        flash_add('success', 'Урок «' . $lesson['title'] . '» удалён. История попыток и оценок сохранена.');
        redirect('teacher/lessons.php');
    }
    http_403('Неизвестное действие');
}

$lessons = db_all(
    'SELECT l.*, CONCAT(u.last_name, " ", u.first_name) AS author_name
     FROM lessons l JOIN users u ON u.id = l.created_by
     WHERE l.deleted_at IS NULL ORDER BY l.sort_order'
);

page('teacher/lessons.php', ['user' => $user, 'lessons' => $lessons],
    ['title' => 'Мои уроки', 'active' => $user['role_code'] === ROLE_ADMIN ? 'a-materials' : 't-lessons', 'user' => $user]);
