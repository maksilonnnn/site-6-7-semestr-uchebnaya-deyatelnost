<?php
/**
 * Встречи (раздел 5.7, правила 15, 25–26). Ссылка — https:// (FR-MEET-3),
 * уведомления ученикам при создании/изменении/отмене (FR-MEET-5).
 */

/** Создать встречу. Возвращает [ok, error|id]. */
function meeting_create(array $user, int $classId, array $data): array
{
    if ($user['role_code'] !== ROLE_ADMIN && !teacher_owns_class((int) $user['id'], $classId)) {
        return [false, 'Можно назначать встречи только своему классу']; // FR-MEET-1
    }
    $check = validate_meeting_data($data);
    if ($check !== true) {
        return [false, $check];
    }

    dbq(
        'INSERT INTO meetings (class_id, teacher_id, title, description, starts_at, duration_minutes, link, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, "scheduled", ?)',
        [
            $classId, (int) $user['id'], trim($data['title']),
            trim($data['description'] ?? '') ?: null,
            $data['starts_at'], (int) $data['duration_minutes'],
            trim($data['link']), now(),
        ]
    );
    $id = (int) db()->lastInsertId();

    notify_class_students($classId, 'meeting_created', [
        'title' => trim($data['title']),
        'date'  => fmt_date($data['starts_at']),
        'time'  => fmt_time($data['starts_at']),
        'teacher' => $user['last_name'] . ' ' . $user['first_name'],
        'entity_type' => 'meeting', 'entity_id' => $id,
    ]);
    return [true, $id];
}

/** Изменить встречу (FR-MEET-8: прошедшую можно отменить или поменять описание; новая дата — в будущем). */
function meeting_update(array $user, int $meetingId, array $data): array
{
    $meeting = db_row('SELECT * FROM meetings WHERE id = ?', [$meetingId]);
    if (!$meeting) {
        return [false, 'Встреча не найдена'];
    }
    if ($user['role_code'] !== ROLE_ADMIN && (int) $meeting['teacher_id'] !== (int) $user['id']) {
        return [false, 'Можно изменять только свои встречи'];
    }

    $isPast = strtotime($meeting['starts_at']) < time();
    $newStarts = $data['starts_at'] ?? $meeting['starts_at'];
    $newDesc = $data['description'] ?? $meeting['description'];

    if ($isPast) {
        // прошедшую встречу можно только отменить или изменить описание
        $newStarts = $meeting['starts_at'];
        if (trim($data['description'] ?? '') !== trim($meeting['description'] ?? '')) {
            dbq('UPDATE meetings SET description = ?, updated_at = ? WHERE id = ?',
                [trim($newDesc) ?: null, now(), $meetingId]);
            return [true, null];
        }
        return [true, null];
    }

    $check = validate_meeting_data(array_merge($meeting, [
        'title' => $data['title'] ?? $meeting['title'],
        'starts_at' => $newStarts,
        'duration_minutes' => $data['duration_minutes'] ?? $meeting['duration_minutes'],
        'link' => $data['link'] ?? $meeting['link'],
        'description' => $newDesc,
    ]));
    if ($check !== true) {
        return [false, $check];
    }

    dbq(
        'UPDATE meetings SET title = ?, description = ?, starts_at = ?, duration_minutes = ?, link = ?, updated_at = ? WHERE id = ?',
        [
            trim($data['title']), trim($newDesc) ?: null, $newStarts,
            (int) ($data['duration_minutes'] ?? $meeting['duration_minutes']),
            trim($data['link']), now(), $meetingId,
        ]
    );
    notify_class_students((int) $meeting['class_id'], 'meeting_changed', [
        'title' => $data['title'] ?? $meeting['title'],
        'date'  => fmt_date($newStarts),
        'time'  => fmt_time($newStarts),
        'entity_type' => 'meeting', 'entity_id' => $meetingId,
    ]);
    return [true, null];
}

/** Отменить встречу (FR-MEET-6: остаётся в истории со статусом «Отменена»). */
function meeting_cancel(array $user, int $meetingId): array
{
    $meeting = db_row('SELECT * FROM meetings WHERE id = ?', [$meetingId]);
    if (!$meeting) {
        return [false, 'Встреча не найдена'];
    }
    if ($user['role_code'] !== ROLE_ADMIN && (int) $meeting['teacher_id'] !== (int) $user['id']) {
        return [false, 'Можно отменять только свои встречи'];
    }
    if ($meeting['status'] === 'cancelled') {
        return [true, null];
    }
    dbq("UPDATE meetings SET status = 'cancelled', updated_at = ? WHERE id = ?", [now(), $meetingId]);
    notify_class_students((int) $meeting['class_id'], 'meeting_cancelled', [
        'title' => $meeting['title'],
        'entity_type' => 'meeting', 'entity_id' => $meetingId,
    ]);
    return [true, null];
}

/** Валидация данных встречи (раздел 10.5). */
function validate_meeting_data(array $data): string|true
{
    $title = trim($data['title'] ?? '');
    if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
        return 'Название: 3–150 символов';
    }
    if (mb_strlen(trim($data['description'] ?? '')) > 500) {
        return 'Описание: до 500 символов';
    }
    $starts = $data['starts_at'] ?? '';
    $ts = strtotime($starts);
    if (!$ts) {
        return 'Укажите дату и время';
    }
    if ($ts < time()) {
        return 'Время встречи не может быть в прошлом';
    }
    $dur = (int) ($data['duration_minutes'] ?? 0);
    if ($dur < 15 || $dur > 180) {
        return 'Длительность: 15–180 минут';
    }
    if (!valid_meeting_link(trim($data['link'] ?? ''))) {
        return 'Ссылка обязательна и должна начинаться с https://';
    }
    return true;
}

/** Встречи класса: предстоящие и прошедшие. */
function meetings_for_class(int $classId): array
{
    $all = db_all(
        'SELECT m.*, CONCAT(u.last_name, " ", u.first_name) AS teacher_name
         FROM meetings m JOIN users u ON u.id = m.teacher_id
         WHERE m.class_id = ?
         ORDER BY m.starts_at DESC',
        [$classId]
    );
    $now = now();
    return [
        'upcoming' => array_values(array_filter($all, fn($m) => $m['status'] === 'scheduled' && $m['starts_at'] >= $now)),
        'past'     => array_values(array_filter($all, fn($m) => $m['status'] === 'cancelled' || $m['starts_at'] < $now)),
    ];
}
