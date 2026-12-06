<?php
/**
 * Уроки, тесты, попытки (разделы 2, 5.3, 5.4, 8.2, 11.6).
 *
 * Ключевые правила:
 * - Правильные ответы не передаются в браузер во время прохождения (FR-TEST-4, 5);
 *   проверка — на сервере (FR-TEST-5), ответы валидируются на принадлежность тесту
 *   (раздел 11.6).
 * - locked_at заполняется при создании первой попытки через /api/test_start.php
 *   и не снимается никогда (FR-TEST-14, правило 29); изменения — только новой версией.
 * - Прогресс создаётся явным POST (FR-LESSON-3), статус «пройден» не откатывается
 *   (FR-LESSON-8), урок «пройден» после завершения теста при любых баллах (FR-LESSON-4).
 * - Просрочка переводится в expired лениво, при следующем обращении (правило 36),
 *   без уведомлений (FR-NOTIF-15); попытка оценивается по сохранённым ответам.
 */

/**
 * Небольшой допуск на сеть/часы клиента: ответы, пришедшие не позже
 * deadline_at + этого значения, принимаются. Осознанное смягчение правила
 * «отправка после дедлайна запрещена» — иначе последние ответы теряются.
 */
const ATTEMPT_GRACE_SECONDS = 15;

// ----------------------------------------------------------------------------
// Уроки
// ----------------------------------------------------------------------------

/** Опубликованные уроки курса с прогрессом ученика. */
function lessons_for_student(int $studentId): array
{
    return db_all(
        'SELECT l.*, lp.status AS progress_status,
                (SELECT COUNT(*) FROM tests t
                  WHERE t.lesson_id = l.id AND t.kind = "self_control"
                    AND t.is_current = 1 AND t.is_published = 1 AND t.deleted_at IS NULL) AS has_test
         FROM lessons l
         LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.student_id = ?
         WHERE l.is_published = 1 AND l.deleted_at IS NULL
         ORDER BY l.sort_order',
        [$studentId]
    );
}

/** Урок по id с проверкой публикации (для ученика). */
function lesson_view(int $lessonId, bool $includeUnpublished = false): ?array
{
    $lesson = db_row(
        'SELECT l.*, tp.title AS topic_title,
                CONCAT(u.last_name, " ", u.first_name) AS author_name
         FROM lessons l
         JOIN topics tp ON tp.id = l.topic_id
         JOIN users u ON u.id = l.created_by
         WHERE l.id = ?' . ($includeUnpublished ? '' : ' AND l.is_published = 1') . '
           AND l.deleted_at IS NULL',
        [$lessonId]
    );
    return $lesson ?: null;
}

/** Прогресс урока ученика. */
function lesson_progress_of(int $studentId, int $lessonId): ?array
{
    return db_row(
        'SELECT * FROM lesson_progress WHERE student_id = ? AND lesson_id = ?',
        [$studentId, $lessonId]
    );
}

/**
 * Начать урок — явное действие (FR-LESSON-3), идемпотентно, без отката назад
 * (правило 30, FR-LESSON-8): in_progress не перезаписывает completed.
 */
function lesson_start(int $studentId, int $lessonId): void
{
    dbq(
        'INSERT INTO lesson_progress (student_id, lesson_id, status, started_at)
         VALUES (?, ?, "in_progress", ?)
         ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)',
        [$studentId, $lessonId, now()]
    );
}

/** Отметить урок пройденным (после завершения теста, при любых баллах — FR-LESSON-4). */
function lesson_complete(int $studentId, int $lessonId): void
{
    dbq(
        'UPDATE lesson_progress SET status = "completed", completed_at = COALESCE(completed_at, ?), updated_at = ?
         WHERE student_id = ? AND lesson_id = ?',
        [now(), now(), $studentId, $lessonId]
    );
}

// ----------------------------------------------------------------------------
// Тесты и версии
// ----------------------------------------------------------------------------

/** Актуальный тест урока (или null). */
function current_test_for_lesson(int $lessonId): ?array
{
    return db_row(
        'SELECT * FROM tests
         WHERE lesson_id = ? AND kind = "self_control"
           AND is_current = 1 AND is_published = 1 AND deleted_at IS NULL',
        [$lessonId]
    ) ?: null;
}

/** Актуальный контрольный тест темы. */
function current_control_test(int $topicId): ?array
{
    return db_row(
        'SELECT * FROM tests
         WHERE topic_id = ? AND kind = "control"
           AND is_current = 1 AND is_published = 1 AND deleted_at IS NULL',
        [$topicId]
    ) ?: null;
}

/** Тест по id для просмотра (ученик видит только опубликованные актуальные). */
function test_view(int $testId): ?array
{
    return db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$testId]) ?: null;
}

/**
 * Вопросы теста. $withAnswers=false — для страницы прохождения
 * (правильные ответы не покидают сервер, FR-TEST-4).
 */
function test_questions(int $testId, bool $withAnswers = false): array
{
    $questions = db_all(
        'SELECT * FROM questions WHERE test_id = ? ORDER BY sort_order, id',
        [$testId]
    );
    foreach ($questions as &$q) {
        $options = db_all(
            'SELECT id, option_text, sort_order' . ($withAnswers ? ', is_correct' : '') . '
             FROM answer_options WHERE question_id = ? ORDER BY sort_order, id',
            [$q['id']]
        );
        $q['options'] = $options;
    }
    return $questions;
}

/** Список версий семейства теста. */
function test_versions(int $test): array
{
    $row = db_row('SELECT id, family_id FROM tests WHERE id = ?', [$test]);
    if (!$row) {
        return [];
    }
    $root = (int) ($row['family_id'] ?: $row['id']);
    return db_all(
        'SELECT t.*, (SELECT COUNT(*) FROM test_attempts ta WHERE ta.test_id = t.id) AS attempts_count
         FROM tests t WHERE t.id = ? OR t.family_id = ? ORDER BY t.version',
        [$root, $root]
    );
}

/**
 * Создать новую версию теста (FR-TEST-16, раздел 8.2): вопросы и варианты
 * копируются в новый черновик с тем же family_id; прежняя остаётся актуальной.
 * Работает и в P0.
 */
function test_create_new_version(int $testId, int $userId): array
{
    $src = db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$testId]);
    if (!$src) {
        return [false, 'Тест не найден'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $familyRoot = (int) ($src['family_id'] ?: $src['id']);
        // R7: версия уникальна для урока+типа (uq_tests_lesson_kind_version),
        // а для контрольного — для темы (uq_tests_control_topic_version), ГЛОБАЛЬНО,
        // не только внутри семейства. Удалённые строки ключ тоже занимают.
        if ((string) $src['kind'] === 'control') {
            $nextVersion = (int) db_val(
                'SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE kind = "control" AND topic_id = ?',
                [(int) $src['topic_id']]
            );
        } else {
            $nextVersion = (int) db_val(
                'SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE kind = "self_control" AND lesson_id = ?',
                [(int) $src['lesson_id']]
            );
        }
        dbq(
            'INSERT INTO tests (topic_id, lesson_id, kind, version, family_id, is_current, title, description,
                                created_by, is_published, time_limit_minutes, max_attempts, locked_at, created_at)
             SELECT topic_id, lesson_id, kind, ?, ?, 0, title, description, ?, 0,
                    time_limit_minutes, max_attempts, NULL, ?
             FROM tests WHERE id = ?',
            [$nextVersion, $familyRoot, $userId, now(), $testId]
        );
        $newId = (int) $pdo->lastInsertId();

        // Копируем вопросы и варианты (новая версия — новый набор строк, раздел 8.2).
        // Копия построчно с маппингом старых question_id → новых.
        foreach (db_all('SELECT * FROM questions WHERE test_id = ? ORDER BY sort_order, id', [$testId]) as $q) {
            dbq(
                'INSERT INTO questions (test_id, question_text, explanation, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?)',
                [$newId, $q['question_text'], $q['explanation'], $q['sort_order'], now()]
            );
            $newQid = (int) $pdo->lastInsertId();
            dbq(
                'INSERT INTO answer_options (question_id, option_text, is_correct, sort_order)
                 SELECT ?, option_text, is_correct, sort_order FROM answer_options WHERE question_id = ?',
                [$newQid, $q['id']]
            );
        }
        $pdo->commit();
        return [true, $newId];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[opora] new version failed: ' . $ex->getMessage());
        return [false, 'Не удалось создать версию теста'];
    }
}

/**
 * Опубликовать версию теста (раздел 8.2): новая становится is_current=1
 * и is_published=1, прежняя снимается с публикации.
 */
function test_publish_version(int $testId): array
{
    $test = db_row('SELECT * FROM tests WHERE id = ? AND deleted_at IS NULL', [$testId]);
    if (!$test) {
        return [false, 'Тест не найден'];
    }
    $root = (int) ($test['family_id'] ?: $test['id']);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($test['kind'] === 'self_control') {
            dbq('UPDATE tests SET is_current = 0, is_published = 0 WHERE lesson_id = ? AND kind = "self_control"', [$test['lesson_id']]);
        } else {
            dbq('UPDATE tests SET is_current = 0, is_published = 0 WHERE topic_id = ? AND kind = "control"', [$test['topic_id']]);
        }
        dbq(
            'UPDATE tests SET is_current = 1, is_published = 1, published_at = COALESCE(published_at, ?) WHERE id = ?',
            [now(), $testId]
        );
        // family_id уже корректен: у первой версии NULL, у последующих — id первой
        // (задаётся при создании версии, раздел 8.2). Нормализация не требуется.
        $pdo->commit();

        // Уведомления — после commit и в собственном try/catch: их сбой не должен
        // откатывать уже опубликованную версию (L2).
        try {
            $publisher = current_user();
            if ($publisher) {
                $lessonTitle = $test['lesson_id']
                    ? (string) db_val('SELECT title FROM lessons WHERE id = ?', [$test['lesson_id']])
                    : '';
                foreach (db_all(
                    "SELECT id FROM users WHERE class_id IS NOT NULL AND deleted_at IS NULL
                     AND role_id = (SELECT id FROM roles WHERE code = 'student')"
                ) as $u) {
                    notify_user((int) $u['id'], 'test_published', [
                        'title' => $test['title'], 'lesson' => $lessonTitle,
                        'id' => $testId, 'entity_type' => 'test', 'entity_id' => $testId,
                    ]);
                }
                notify_admins('system_published', [
                    'teacher' => $publisher['last_name'] . ' ' . $publisher['first_name'],
                    'type' => 'тест', 'title' => $test['title'],
                    'entity_type' => 'test', 'entity_id' => $testId,
                ]);
            }
        } catch (Throwable $notifyEx) {
            error_log('[opora] publish notifications failed: ' . $notifyEx->getMessage());
        }
        return [true, null];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[opora] publish version failed: ' . $ex->getMessage());
        return [false, 'Не удалось опубликовать тест'];
    }
}

// ----------------------------------------------------------------------------
// Попытки
// ----------------------------------------------------------------------------

/** Ленивая просрочка (правило 36): in_progress с прошедшим deadline_at → expired. */
function attempt_expire_lazy(array $attempt): array
{
    if ($attempt['status'] !== 'in_progress' || !$attempt['deadline_at']) {
        return $attempt;
    }
    if (strtotime($attempt['deadline_at']) <= time()) {
        attempt_finish($attempt, 'expired');
        $attempt['status'] = 'expired';
        $attempt['score'] = attempt_score($attempt);
        $attempt['max_score'] = attempt_max_score($attempt);
    }
    return $attempt;
}

/** Попытка ученика по тесту: активная возвращается, завершённая — последняя. */
function attempt_for_student(int $testId, int $studentId): ?array
{
    $attempt = db_row(
        'SELECT * FROM test_attempts WHERE test_id = ? AND student_id = ? AND status = "in_progress"
         ORDER BY started_at DESC LIMIT 1',
        [$testId, $studentId]
    );
    if ($attempt) {
        return attempt_expire_lazy($attempt);
    }
    return db_row(
        'SELECT * FROM test_attempts WHERE test_id = ? AND student_id = ? AND status != "in_progress"
         ORDER BY started_at DESC LIMIT 1',
        [$testId, $studentId]
    );
}

/**
 * Есть ли завершённая попытка КОНТРОЛЬНОГО теста по теме (лимит «1 попытка на
 * тему», раздел 8.2): попытки самоконтроля лимит не заполняют.
 */
function has_finished_attempt_on_topic(int $topicId, int $studentId): bool
{
    return (bool) db_val(
        'SELECT COUNT(*) FROM test_attempts ta JOIN tests t ON t.id = ta.test_id
         WHERE t.topic_id = ? AND t.kind = "control" AND ta.student_id = ? AND ta.status IN ("finished", "expired")',
        [$topicId, $studentId]
    );
}

/** Дедлайн попытки (раздел 8.2): min(started_at + лимит, deadline назначения). */
function attempt_deadline(string $startedAt, ?array $test, ?array $assignment): ?string
{
    $limit = $test && $test['time_limit_minutes'] ? (int) $test['time_limit_minutes'] : null;
    $byLimit = $limit !== null ? strtotime($startedAt) + $limit * 60 : null;
    $byAssignment = $assignment && $assignment['deadline_at'] ? strtotime($assignment['deadline_at']) : null;
    $candidates = array_filter([$byLimit, $byAssignment]);
    if (!$candidates) {
        return null;
    }
    return date('Y-m-d H:i:s', min($candidates));
}

/**
 * Создать (или вернуть активную) попытку (FR-TEST-11, раздел 8.2).
 * Контрольный тест (P2): проверяется назначение класса, окно прохождения
 * и отсутствие завершённой попытки по теме.
 */
function attempt_start(int $testId, int $studentId): array
{
    $test = test_view($testId);
    if (!$test || !$test['is_published'] || !$test['is_current']) {
        return [false, 'Тест недоступен', null];
    }

    $student = db_row('SELECT * FROM users WHERE id = ?', [$studentId]);
    $assignment = null;

    if ($test['kind'] === 'control') {
        if (!$student['class_id']) {
            return [false, 'Контрольный тест доступен только ученикам класса', null];
        }
        $assignment = db_row(
            'SELECT * FROM test_assignments WHERE test_id = ? AND class_id = ?',
            [$testId, (int) $student['class_id']]
        );
        if (!$assignment) {
            return [false, 'Контрольный тест ещё не назначен вашему классу', null]; // FR-TEST-21
        }
        $nowTs = time();
        if ($nowTs < strtotime($assignment['scheduled_at'])) {
            return [false, 'Тест откроется ' . fmt_datetime($assignment['scheduled_at']), null];
        }
        if ($assignment['deadline_at'] && $nowTs > strtotime($assignment['deadline_at'])) {
            return [false, 'Срок прохождения истёк', null];
        }
        if (has_finished_attempt_on_topic((int) $test['topic_id'], $studentId)) {
            return [false, 'Контрольный тест можно пройти только один раз', null]; // правило 28
        }
    }

    $existing = db_row(
        'SELECT * FROM test_attempts WHERE test_id = ? AND student_id = ? AND status = "in_progress"',
        [$testId, $studentId]
    );
    if ($existing) {
        return [true, attempt_expire_lazy($existing), $assignment];
    }

    $startedAt = now();
    $deadline = attempt_deadline($startedAt, $test, $assignment);

    dbq(
        'INSERT INTO test_attempts (test_id, assignment_id, student_id, status, started_at, deadline_at, created_at)
         VALUES (?, ?, ?, "in_progress", ?, ?, ?)',
        [$testId, $assignment['id'] ?? null, $studentId, $startedAt, $deadline, now()]
    );
    $attemptId = (int) db()->lastInsertId();

    // Блокировка теста при создании ПЕРВОЙ попытки (FR-TEST-14): заполняется
    // один раз и никогда не снимается — даже администратором (правило 29).
    dbq('UPDATE tests SET locked_at = COALESCE(locked_at, ?) WHERE id = ?', [now(), $testId]);

    // Прогресс урока: старт теста — тоже явное действие (FR-LESSON-3)
    if ($test['lesson_id']) {
        lesson_start($studentId, (int) $test['lesson_id']);
    }

    $attempt = db_row('SELECT * FROM test_attempts WHERE id = ?', [$attemptId]);
    return [true, $attempt, $assignment];
}

/** Сохранить ответ автосохранения (upsert по attempt_id+question_id, раздел 8.2). */
function attempt_save_answer(array $attempt, int $questionId, ?int $optionId): array
{
    if ($attempt['status'] !== 'in_progress') {
        return [false, 'Попытка уже завершена']; // раздел 11.8
    }
    if ($attempt['deadline_at'] && strtotime($attempt['deadline_at']) + ATTEMPT_GRACE_SECONDS < time()) {
        attempt_finish($attempt, 'expired');
        return [false, 'Время вышло, попытка завершена'];
    }
    // Целостность: вопрос и вариант принадлежат этому тесту (раздел 11.6)
    $q = db_row('SELECT * FROM questions WHERE id = ? AND test_id = ?', [$questionId, $attempt['test_id']]);
    if (!$q) {
        return [false, 'Вопрос не относится к этому тесту'];
    }
    if ($optionId !== null) {
        $opt = db_row('SELECT * FROM answer_options WHERE id = ? AND question_id = ?', [$optionId, $questionId]);
        if (!$opt) {
            return [false, 'Вариант не относится к этому вопросу'];
        }
    }
    dbq(
        'INSERT INTO attempt_answers (attempt_id, question_id, answer_option_id, is_correct)
         VALUES (?, ?, ?, NULL)
         ON DUPLICATE KEY UPDATE answer_option_id = VALUES(answer_option_id), is_correct = NULL',
        [(int) $attempt['id'], $questionId, $optionId]
    );
    dbq('UPDATE test_attempts SET last_saved_at = ? WHERE id = ?', [now(), $attempt['id']]);
    return [true, null];
}

/** Максимум баллов попытки. */
function attempt_max_score(array $attempt): int
{
    return (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [$attempt['test_id']]);
}

/**
 * Завершить попытку: пересчитать баллы по сохранённым ответам.
 * $status: finished (явная отправка) или expired (ленивая просрочка).
 * Ленивый expired уведомлений не создаёт (FR-NOTIF-15).
 */
function attempt_finish(array $attempt, string $status = 'finished'): int
{
    $score = attempt_score($attempt);
    $max = attempt_max_score($attempt);
    dbq(
        'UPDATE test_attempts SET status = ?, score = ?, max_score = ?, finished_at = ? WHERE id = ?',
        [$status, $score, $max, now(), $attempt['id']]
    );

    // Урок считается пройденным после завершения теста при любых баллах (FR-LESSON-4)
    $test = test_view((int) $attempt['test_id']);
    if ($test && $test['lesson_id']) {
        lesson_complete((int) $attempt['student_id'], (int) $test['lesson_id']);
    }

    // Уведомление преподавателю — только при явном завершении (FR-NOTIF-15)
    if ($status === 'finished' && $test) {
        $student = db_row('SELECT * FROM users WHERE id = ?', [$attempt['student_id']]);
        if ($student) {
            $attempt['score'] = $score;
            $attempt['max_score'] = $max;
            $attempt['finished_at'] = now();
            notify_test_completed($attempt, $test, $student);
        }
    }
    return $score;
}

/** Баллы попытки: посчитать и записать is_correct по сохранённым ответам. */
function attempt_score(array $attempt): int
{
    $answers = db_all(
        'SELECT aa.*, ao.is_correct AS correct_flag
         FROM attempt_answers aa
         JOIN answer_options ao ON ao.id = aa.answer_option_id
         WHERE aa.attempt_id = ?',
        [$attempt['id']]
    );
    $score = 0;
    foreach ($answers as $a) {
        $correct = (int) $a['correct_flag'] === 1 ? 1 : 0;
        if ($a['is_correct'] === null || (int) $a['is_correct'] !== $correct) {
            dbq('UPDATE attempt_answers SET is_correct = ? WHERE id = ?', [$correct, $a['id']]);
        }
        $score += $correct;
    }
    return $score;
}

/** Ответы попытки с разбором (для страницы результата). */
function attempt_review(int $attemptId): array
{
    $questions = db_all(
        'SELECT * FROM questions WHERE test_id = (SELECT test_id FROM test_attempts WHERE id = ?)
         ORDER BY sort_order, id',
        [$attemptId]
    );
    $answers = db_all('SELECT * FROM attempt_answers WHERE attempt_id = ?', [$attemptId]);
    $byQuestion = [];
    foreach ($answers as $a) {
        $byQuestion[(int) $a['question_id']] = $a;
    }
    foreach ($questions as &$q) {
        $q['options'] = db_all(
            'SELECT * FROM answer_options WHERE question_id = ? ORDER BY sort_order, id',
            [$q['id']]
        );
        $given = $byQuestion[(int) $q['id']] ?? null;
        $q['given_option_id'] = $given['answer_option_id'] ?? null;
        $q['is_correct_answer'] = $given !== null ? (int) ($given['is_correct'] ?? 0) : null;
    }
    return $questions;
}

/** Результаты теста по классам преподавателя (FR-TEST-13). */
function test_results_for_teacher(array $teacher, int $testId, ?int $classId = null): array
{
    $classIds = [];
    if ($teacher['role_code'] === ROLE_ADMIN) {
        $classIds = array_map(fn($c) => (int) $c['id'], db_all('SELECT id FROM classes'));
    } else {
        $classIds = array_map(fn($c) => (int) $c['id'], teacher_classes((int) $teacher['id']));
    }
    if ($classId !== null) {
        $classIds = in_array($classId, $classIds, true) ? [$classId] : [];
    }
    if (!$classIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($classIds), '?'));
    return db_all(
        "SELECT ta.*, u.last_name, u.first_name, u.middle_name, c.name AS class_name
         FROM test_attempts ta
         JOIN users u ON u.id = ta.student_id
         JOIN classes c ON c.id = u.class_id
         WHERE ta.test_id = ? AND u.class_id IN ($in)
         ORDER BY ta.started_at DESC",
        array_merge([$testId], $classIds)
    );
}
