<?php
/**
 * Уведомления (разделы 5.8, 7.7, Приложение B).
 * Мини-окно по колокольчику; отдельной страницы нет (FR-NOTIF-2).
 * Пока notifications_enabled = 0, записи не создаются (правило 34).
 */

/** Шаблоны Приложения B. */
function notification_templates(): array
{
    return [
        'grade_added' => [
            'title' => 'Новая оценка',
            'text'  => 'Вы получили оценку **{value}** за {what}.',
            'link'  => '/grades.php',
        ],
        'grade_changed' => [
            'title' => 'Оценка изменена',
            'text'  => 'Оценка за {what} изменена на **{value}**.',
            'link'  => '/grades.php',
        ],
        'grade_deleted' => [
            'title' => 'Оценка удалена',
            'text'  => 'Оценка за {what} удалена.',
            'link'  => '/grades.php',
        ],
        'meeting_created' => [
            'title' => 'Назначена встреча',
            'text'  => '«{title}» — {date} в {time}. {teacher}.',
            'link'  => '/meetings.php',
        ],
        'meeting_changed' => [
            'title' => 'Встреча перенесена',
            'text'  => '«{title}» перенесена на {date} в {time}.',
            'link'  => '/meetings.php',
        ],
        'meeting_cancelled' => [
            'title' => 'Встреча отменена',
            'text'  => 'Встреча «{title}» отменена.',
            'link'  => '/meetings.php',
        ],
        'lesson_published' => [
            'title' => 'Новый урок',
            'text'  => 'Опубликован урок «{title}».',
            'link'  => '/lesson.php?id={id}',
        ],
        'test_published' => [
            'title' => 'Новый тест',
            'text'  => 'Опубликован тест «{title}» к уроку «{lesson}».',
            'link'  => '/test.php?id={id}',
        ],
        'test_completed' => [
            'title' => 'Тест завершён',
            'text'  => 'Ученик {student} впервые завершил тест «{test}»: {score} из {max}.',
            'link'  => '/teacher/results.php?test_id={id}',
        ],
        'student_joined' => [
            'title' => 'Новый ученик',
            'text'  => '{student} зарегистрировался в классе {class}.',
            'link'  => '/teacher/class.php',
        ],
        'control_test_completed' => [
            'title' => 'Контрольный тест завершён',
            'text'  => '{student} завершил контрольный тест «{test}»: {score} из {max}. Нужно выставить оценку.',
            'link'  => '/teacher/results.php?test_id={id}',
        ],
        'system_registration' => [
            'title' => 'Новая регистрация',
            'text'  => 'Зарегистрирован пользователь {student}, класс {class}.',
            'link'  => '/admin/users.php',
        ],
        'system_blocked' => [
            'title' => 'Пользователь заблокирован',
            'text'  => '{admin} заблокировал пользователя {user}.',
            'link'  => '/admin/users.php',
        ],
        'system_published' => [
            'title' => 'Материал опубликован',
            'text'  => '{teacher} опубликовал {type} «{title}».',
            'link'  => '/admin/materials.php',
        ],
    ];
}

/** Подставить {плейсхолдеры} в шаблон. **текст** → <strong>. */
function notification_fill(string $template, array $params): string
{
    $text = preg_replace_callback('/\{(\w+)\}/', fn($m) => (string) ($params[$m[1]] ?? ''), $template);
    $text = e($text);
    return preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $text);
}

/**
 * Создать уведомление пользователю (если модуль включён — правило 34).
 * notify_user($id, 'grade_added', ['value'=>5,'what'=>'тест «Архитектура»', ...])
 */
function notify_user(int $userId, string $type, array $params = []): void
{
    if (!notifications_enabled() || $userId <= 0) {
        return;
    }
    $tpl = notification_templates()[$type] ?? null;
    if (!$tpl) {
        return;
    }
    $link = preg_replace_callback('/\{(\w+)\}/', fn($m) => (string) ($params[$m[1]] ?? ''), $tpl['link']);
    dbq(
        'INSERT INTO notifications (user_id, type, title, message, link, entity_type, entity_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $userId,
            $type,
            $tpl['title'],
            notification_fill($tpl['text'], $params),
            ltrim($link, '/'),
            $params['entity_type'] ?? null,
            $params['entity_id'] ?? null,
            now(),
        ]
    );
}

/** Уведомить всех учеников класса (встречи, публикации). */
function notify_class_students(int $classId, string $type, array $params = []): void
{
    if (!notifications_enabled()) {
        return;
    }
    foreach (db_all(
        "SELECT id FROM users WHERE class_id = ? AND deleted_at IS NULL AND is_blocked = 0
         AND role_id = (SELECT id FROM roles WHERE code = 'student')",
        [$classId]
    ) as $u) {
        notify_user((int) $u['id'], $type, $params);
    }
}

/** Уведомить всех администраторов. */
function notify_admins(string $type, array $params = []): void
{
    if (!notifications_enabled()) {
        return;
    }
    foreach (db_all(
        "SELECT id FROM users WHERE role_id = (SELECT id FROM roles WHERE code = 'admin')
         AND deleted_at IS NULL AND is_blocked = 0"
    ) as $u) {
        notify_user((int) $u['id'], $type, $params);
    }
}

/** Уведомить преподавателя класса. */
function notify_class_teacher(int $classId, string $type, array $params = []): void
{
    if (!notifications_enabled()) {
        return;
    }
    $teacherId = db_val('SELECT teacher_id FROM classes WHERE id = ?', [$classId]);
    if ($teacherId) {
        notify_user((int) $teacherId, $type, $params);
    }
}

/** Список уведомлений пользователя + количество непрочитанных (FR-NOTIF-3, 5.8). */
function notifications_for(int $userId, int $limit = 10): array
{
    $items = db_all(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(50, $limit)),
        [$userId]
    );
    $unread = (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    return ['items' => $items, 'unread' => $unread];
}

/** Пометить прочитанным одно (своё) или все (FR-NOTIF-5, 5.8). */
function notifications_mark_read(int $userId, ?int $id = null): void
{
    if ($id !== null) {
        dbq('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
    } else {
        dbq('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}

/**
 * Уведомление преподавателю о завершении теста (правило 16, FR-NOTIF-10):
 * самоконтроль — только ПЕРВОЕ завершение по семейству версий;
 * контрольный — каждое завершение через test_submit (FR-NOTIF-15).
 */
function notify_test_completed(array $attempt, array $test, array $student): void
{
    if (!notifications_enabled()) {
        return;
    }
    $classId = $student['class_id'] ? (int) $student['class_id'] : 0;
    $familyRoot = (int) ($test['family_id'] ?: $test['id']);
    $params = [
        'student' => $student['last_name'] . ' ' . $student['first_name'],
        'test'    => $test['title'],
        'score'   => (int) $attempt['score'],
        'max'     => (int) $attempt['max_score'],
        'id'      => (int) $test['id'],
        'entity_type' => 'test',
        'entity_id'   => (int) $test['id'],
    ];

    if ($test['kind'] === 'control') {
        // каждое явное завершение контрольного теста
        notify_class_teacher($classId, 'control_test_completed', $params);
        return;
    }

    // Самоконтроль: первое завершение по семейству (COALESCE(family_id, id)).
    // Текущая попытка исключается по id (её finished_at в БД равен now() —
    // строгое "<" пропустило бы попытку, завершённую в ту же секунду),
    // сравнение — "<=", чтобы ловить завершения в ту же секунду.
    $already = db_val(
        'SELECT COUNT(*) FROM test_attempts ta JOIN tests t ON t.id = ta.test_id
         WHERE ta.student_id = ? AND ta.status IN ("finished","expired")
           AND COALESCE(t.family_id, t.id) = ?
           AND ta.id != ?
           AND ta.finished_at <= ?',
        [(int) $student['id'], $familyRoot, (int) $attempt['id'], $attempt['finished_at']]
    );
    if ((int) $already === 0) {
        notify_class_teacher($classId, 'test_completed', $params);
    }
}
