<?php
/**
 * Оценки (раздел 5.5, правила 8–10).
 * Оценка выставляется вручную преподавателем; test_id всегда — ПЕРВАЯ версия
 * семейства (FR-GRADE-12), поэтому новая версия не создаёт вторую колонку журнала.
 */

/** Название объекта оценки для уведомлений: тест «…» / тема «…». */
function grade_subject_label(?array $test, ?array $topic): string
{
    if ($test) {
        return 'тест «' . $test['title'] . '»';
    }
    if ($topic) {
        return 'тема «' . $topic['title'] . '»';
    }
    return 'неизвестный объект';
}

/** Оценки ученика по семействам тестов и тем, с названиями. */
function grades_for_student(int $studentId): array
{
    return db_all(
        'SELECT g.*, t.title AS test_title, tp.title AS topic_title,
                CONCAT(u.last_name, " ", u.first_name) AS teacher_name
         FROM grades g
         LEFT JOIN tests t ON t.id = g.test_id
         LEFT JOIN topics tp ON tp.id = g.topic_id
         JOIN users u ON u.id = g.teacher_id
         WHERE g.student_id = ?
         ORDER BY g.graded_at DESC',
        [$studentId]
    );
}

/**
 * Средняя по теме (правило 10): по всем оценкам scope=test и scope=topic,
 * привязанным к теме. Оценка за тест привязана к семейству — join через
 * COALESCE(family_id, id) первой версии. Округление до 1 знака.
 */
function topic_average(int $topicId, int $studentId): ?float
{
    $values = db_all(
        'SELECT g.value, g.scope, g.test_id
         FROM grades g
         WHERE g.student_id = ? AND (
             (g.scope = "topic" AND g.topic_id = ?)
             OR (g.scope = "test" AND g.test_id IN (
                 SELECT id FROM tests WHERE topic_id = ? AND id = COALESCE(family_id, id)
             ))
         )',
        [$studentId, $topicId, $topicId]
    );
    if (!$values) {
        return null;
    }
    // у одного семейства — одна оценка (UNIQUE), поэтому простое среднее
    $sum = array_sum(array_map(fn($r) => (int) $r['value'], $values));
    return round($sum / count($values), 1);
}

/**
 * Журнал класса: оценки по семействам тестов темы + средняя.
 * Колонки: опубликованные актуальные тесты (по семействам) + средняя по теме.
 */
function gradebook_for_class(int $classId, int $topicId): array
{
    // Семейства тестов темы: колонка журнала — по корню семейства (первой версии).
    // Корень может быть снят с публикации (выпущена новая версия), но семейство
    // продолжает существовать — журнал не должен терять колонку.
    $families = db_all(
        'SELECT COALESCE(family_id, id) AS root_id, MAX(id) AS last_id
         FROM tests
         WHERE topic_id = ? AND kind = "self_control" AND deleted_at IS NULL
         GROUP BY COALESCE(family_id, id)
         ORDER BY MIN(id)',
        [$topicId]
    );

    $columns = [];
    foreach ($families as $f) {
        $root = db_row(
            'SELECT t.* FROM tests t WHERE t.id = ?',
            [(int) $f['root_id']]
        );
        if ($root) {
            $columns[] = $root;
        }
    }

    $students = db_all(
        "SELECT u.id, u.last_name, u.first_name, u.middle_name, u.is_blocked
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.class_id = ? AND r.code = 'student' AND u.deleted_at IS NULL
         ORDER BY u.last_name, u.first_name",
        [$classId]
    );

    $rows = [];
    foreach ($students as $st) {
        $cellGrades = db_all(
            'SELECT test_id, value FROM grades WHERE student_id = ? AND scope = "test"',
            [(int) $st['id']]
        );
        $byTest = [];
        foreach ($cellGrades as $g) {
            $byTest[(int) $g['test_id']] = (int) $g['value'];
        }
        $avg = topic_average($topicId, (int) $st['id']);
        $rows[] = [
            'student' => $st,
            'grades'  => $byTest,
            'average' => $avg,
        ];
    }

    return ['columns' => $columns, 'rows' => $rows];
}

/**
 * Поставить/изменить оценку (FR-GRADE-1..10).
 * Возвращает [ok, error]. Уведомление — FR-GRADE-8.
 */
function grade_set(array $teacher, int $studentId, string $scope, ?int $testId, ?int $topicId, int $value, string $comment = ''): array
{
    // Права: преподаватель ведёт класс ученика; админ — любой класс (FR-GRADE-9)
    if ($teacher['role_code'] !== ROLE_ADMIN
        && !teacher_owns_student((int) $teacher['id'], $studentId)) {
        return [false, 'Ученик не из вашего класса'];
    }

    $student = db_row("SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?", [$studentId]);
    if (!$student || $student['role_code'] !== 'student' || $student['deleted_at']) {
        return [false, 'Ученик не найден'];
    }

    $test = null;
    $topic = null;
    if ($scope === 'test') {
        $test = db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$testId]);
        if (!$test) {
            return [false, 'Тест не найден'];
        }
        // нормализуем к корню семейства (FR-GRADE-12)
        $rootId = (int) ($test['family_id'] ?: $test['id']);
        $test = db_row('SELECT * FROM tests WHERE id = ?', [$rootId]);
        $topicId = (int) $test['topic_id'];
    } else {
        $topic = db_row('SELECT * FROM topics WHERE id = ?', [$topicId]);
        if (!$topic) {
            return [false, 'Тема не найдена'];
        }
    }
    if ($value < 1 || $value > 5) {
        return [false, 'Оценка — целое число от 1 до 5'];
    }

    $what = grade_subject_label($test, $topic);
    $params = [
        'value' => $value,
        'what' => $what,
        'entity_type' => $scope === 'test' ? 'test' : 'topic',
        'entity_id' => $scope === 'test' ? $test['id'] : $topicId,
    ];

    $existing = db_row(
        $scope === 'test'
            ? 'SELECT * FROM grades WHERE student_id = ? AND test_id = ?'
            : 'SELECT * FROM grades WHERE student_id = ? AND topic_id = ?',
        $scope === 'test' ? [$studentId, $test['id']] : [$studentId, $topicId]
    );

    db()->beginTransaction();
    try {
        if ($existing) {
            dbq(
                'UPDATE grades SET value = ?, comment = ?, teacher_id = ?, graded_at = ?, updated_at = ? WHERE id = ?',
                [$value, $comment !== '' ? $comment : null, (int) $teacher['id'], now(), now(), (int) $existing['id']]
            );
            $notifyType = 'grade_changed';
        } else {
            dbq(
                'INSERT INTO grades (student_id, scope, test_id, topic_id, teacher_id, value, comment, graded_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $studentId, $scope,
                    $scope === 'test' ? $test['id'] : null,
                    $scope === 'topic' ? $topicId : null,
                    (int) $teacher['id'], $value,
                    $comment !== '' ? $comment : null, now(), now(),
                ]
            );
            $notifyType = 'grade_added';
        }
        db()->commit();

        // Уведомление — после commit: его сбой не откатывает сохранённую оценку (L2).
        try {
            notify_user($studentId, $notifyType, $params);
        } catch (Throwable $notifyEx) {
            error_log('[opora] grade notification failed: ' . $notifyEx->getMessage());
        }
        return [true, null];
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        error_log('[opora] grade_set: ' . $ex->getMessage());
        return [false, 'Не удалось сохранить оценку'];
    }
}

/** Удалить оценку (FR-GRADE-8, 9). */
function grade_delete(array $teacher, int $gradeId): array
{
    $grade = db_row('SELECT * FROM grades WHERE id = ?', [$gradeId]);
    if (!$grade) {
        return [false, 'Оценка не найдена'];
    }
    if ($teacher['role_code'] !== ROLE_ADMIN
        && !teacher_owns_student((int) $teacher['id'], (int) $grade['student_id'])) {
        return [false, 'Ученик не из вашего класса'];
    }

    $test = $grade['test_id'] ? db_row('SELECT * FROM tests WHERE id = ?', [$grade['test_id']]) : null;
    $topic = $grade['topic_id'] ? db_row('SELECT * FROM topics WHERE id = ?', [$grade['topic_id']]) : null;

    dbq('DELETE FROM grades WHERE id = ?', [$gradeId]);
    notify_user((int) $grade['student_id'], 'grade_deleted', [
        'what' => grade_subject_label($test, $topic),
        'entity_type' => $grade['scope'],
        'entity_id' => $grade['scope'] === 'test' ? $grade['test_id'] : $grade['topic_id'],
    ]);
    return [true, null];
}
