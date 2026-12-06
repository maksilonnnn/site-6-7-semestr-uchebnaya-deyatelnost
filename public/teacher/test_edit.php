<?php
/**
 * Создание и редактирование теста + вопросы (раздел 5.4, 10.3).
 *
 * Правила блокировки (FR-TEST-14, 16, правило 29):
 * - locked_at заполняется при создании первой попытки (api/test_start.php);
 * - после этого вопросы только для чтения, изменения — новой версией;
 * - «Создать новую версию» копирует вопросы в черновик с тем же family_id;
 * - публикация версии переключает is_current и снимает с публикации прежнюю.
 *
 * Формулировка статуса (R2): locked_at — это фиксация вопросов для правки,
 * а НЕ запрет прохождения. Тест остаётся доступным ученикам.
 */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_TEACHER, ROLE_ADMIN);

$LOCKED_MESSAGE = 'Вопросы зафиксированы: тест уже проходили ученики. Для учеников тест остаётся доступным без ограничений. Изменить вопрос или опечатку можно только в новой версии теста (кнопка «Создать новую версию»).';

$id = (int) ($_GET['id'] ?? 0);
$test = $id ? test_view($id) : null;
if ($id && !$test) {
    http_404();
}
// Чужой тест можно открыть для просмотра, но не редактировать.
$canEdit = !$test || can_edit_material($user, (string) $test['created_by']);

$errors = [];
$old = [
    'title' => $test['title'] ?? '',
    'description' => $test['description'] ?? '',
    'kind' => $test['kind'] ?? 'self_control',
    'lesson_id' => $test['lesson_id'] ?? '',
];

/** Валидация и сохранение вопроса (POST-действие add_question/edit_question). */
function save_question_from_post(array $test, ?int $questionId): array
{
    $text = trim($_POST['question_text'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '');
    $options = [];
    $correct = null;
    foreach ($_POST['options'] ?? [] as $i => $opt) {
        if (!is_string($opt)) {
            continue; // M7: нестроковые элементы options[] пропускаем
        }
        $optText = trim($opt);
        if ($optText === '') {
            continue;
        }
        $options[] = $optText;
        if (($_POST['correct'] ?? '') === (string) $i) {
            $correct = count($options) - 1;
        }
    }
    if (mb_strlen($text) < 3 || mb_strlen($text) > 1000) {
        return [false, 'Текст вопроса: 3–1000 символов'];
    }
    if (mb_strlen($explanation) > 2000) {
        return [false, 'Пояснение: до 2000 символов'];
    }
    if (count($options) !== 4) {
        return [false, 'Ровно 4 непустых варианта ответа'];
    }
    if ($correct === null) {
        return [false, 'Отметьте ровно один правильный вариант'];
    }
    $maxSort = (int) db_val('SELECT COALESCE(MAX(sort_order), 0) FROM questions WHERE test_id = ?', [(int) $test['id']]);

    if ($questionId) {
        $q = db_row('SELECT * FROM questions WHERE id = ? AND test_id = ?', [$questionId, (int) $test['id']]);
        if (!$q) {
            return [false, 'Вопрос не найден'];
        }
        dbq('UPDATE questions SET question_text = ?, explanation = ?, updated_at = ? WHERE id = ?',
            [$text, $explanation ?: null, now(), $questionId]);
        $oldOpts = db_all('SELECT * FROM answer_options WHERE question_id = ? ORDER BY sort_order', [$questionId]);
        foreach ($options as $i => $text) {
            if (isset($oldOpts[$i])) {
                dbq('UPDATE answer_options SET option_text = ?, is_correct = ? WHERE id = ?',
                    [$text, $i === $correct ? 1 : 0, (int) $oldOpts[$i]['id']]);
            } else {
                dbq('INSERT INTO answer_options (question_id, option_text, is_correct, sort_order) VALUES (?, ?, ?, ?)',
                    [$questionId, $text, $i === $correct ? 1 : 0, $i + 1]);
            }
        }
        $action = 'Вопрос изменён';
        $newQid = $questionId;
    } else {
        dbq('INSERT INTO questions (test_id, question_text, explanation, sort_order, created_at) VALUES (?, ?, ?, ?, ?)',
            [(int) $test['id'], $text, $explanation ?: null, $maxSort + 1, now()]);
        $newQid = (int) db()->lastInsertId();
        foreach ($options as $i => $text) {
            dbq('INSERT INTO answer_options (question_id, option_text, is_correct, sort_order) VALUES (?, ?, ?, ?)',
                [$newQid, $text, $i === $correct ? 1 : 0, $i + 1]);
        }
        $action = 'Вопрос добавлен';
    }
    return [true, [$action, $newQid]];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) {
        http_403('Редактировать может только автор теста или администратор.');
    }
    $action = $_POST['action'] ?? '';

    // Блокировка после первой попытки (FR-TEST-14, правило 29): вопросы можно
    // менять только в новой версии. new_version и publish остаются доступны.
    $editActions = ['save_test', 'add_question', 'edit_question', 'delete_question'];
    if ($test && $test['locked_at'] && in_array($action, $editActions, true)) {
        http_403($LOCKED_MESSAGE);
    }

    if ($action === 'save_test') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors['title'] = 'Название теста: 3–150 символов';
        }
        if (!$errors) {
            $topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
            if ($test) {
                dbq('UPDATE tests SET title = ?, description = ?, updated_at = ? WHERE id = ?',
                    [$title, $description ?: null, now(), (int) $test['id']]);
                flash_add('success', 'Тест сохранён');
                redirect('teacher/test_edit.php?id=' . (int) $test['id']);
            }
            // R7: тест самоконтроля обязан иметь урок (CHECK chk_tests_kind_check).
            $lessonId = (int) ($_POST['lesson_id'] ?? 0) ?: null;
            if ($lessonId === null) {
                $errors['lesson_id'] = 'Выберите урок: тест самоконтроля привязывается к уроку';
            }
        }
        if (!$errors) {
            // R7: версия уникальна для урока и типа ГЛОБАЛЬНО (uq_tests_lesson_kind_version);
            // мягко удалённые строки тоже занимают ключ — MAX без фильтра deleted_at.
            // Жёсткая «1» вызывала duplicate key → 500 на любом уроке, где тест уже есть.
            $nextVersion = (int) db_val(
                'SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE lesson_id = ? AND kind = "self_control"',
                [$lessonId]
            );
            dbq(
                'INSERT INTO tests (topic_id, lesson_id, kind, version, is_current, title, description, created_by, is_published, created_at)
                 VALUES (?, ?, "self_control", ?, 0, ?, ?, ?, 0, ?)',
                [$topicId, $lessonId, $nextVersion, $title, $description ?: null, (int) $user['id'], now()]
            );
            $id = (int) db()->lastInsertId();
            flash_add('success', 'Тест создан: добавьте 5–7 вопросов');
            redirect('teacher/test_edit.php?id=' . $id);
        }
        $old = ['title' => $title, 'description' => $description, 'lesson_id' => (int) ($_POST['lesson_id'] ?? 0) ?: '', 'kind' => 'self_control'];
    } elseif ($action === 'add_question' || $action === 'edit_question') {
        if (!$test) {
            http_403('Сначала создайте тест');
        }
        $qid = $action === 'edit_question' ? (int) ($_POST['question_id'] ?? 0) : null;
        [$ok, $res] = save_question_from_post($test, $qid);
        if ($ok) {
            flash_add('success', $res[0]);
            redirect('teacher/test_edit.php?id=' . $test['id']);
        }
        $errors['question'] = $res;
    } elseif ($action === 'delete_question' && $test) {
        $qid = (int) ($_POST['question_id'] ?? 0);
        // Вопрос обязательно должен принадлежать текущему тесту (защита от IDOR).
        $owned = db_val('SELECT id FROM questions WHERE id = ? AND test_id = ?', [$qid, (int) $test['id']]);
        if (!$owned) {
            flash_add('error', 'Вопрос не найден в этом тесте');
            redirect('teacher/test_edit.php?id=' . $test['id']);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            dbq('DELETE FROM answer_options WHERE question_id = ?', [$qid]);
            dbq('DELETE FROM questions WHERE id = ? AND test_id = ?', [$qid, (int) $test['id']]);
            $pdo->commit();
            flash_add('success', 'Вопрос удалён');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[opora] delete_question: ' . $ex->getMessage());
            flash_add('error', 'Не удалось удалить вопрос');
        }
        redirect('teacher/test_edit.php?id=' . $test['id']);
    } elseif ($action === 'new_version' && $test) {
        [$ok, $res] = test_create_new_version((int) $test['id'], (int) $user['id']);
        if ($ok) {
            flash_add('success', 'Создана новая версия теста (черновик). Проверьте вопросы и опубликуйте её.');
            redirect('teacher/test_edit.php?id=' . $res);
        }
        $errors['question'] = $res;
    } elseif ($action === 'publish' && $test) {
        $qCount = (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [(int) $test['id']]);
        $need = $test['kind'] === 'control' ? 20 : null;
        if ($qCount < 5 || ($need === null && $qCount > 7) || ($need !== null && $qCount !== $need)) {
            $errors['question'] = $need === null
                ? "Для публикации нужно 5–7 вопросов, сейчас: $qCount"
                : "Контрольный тест должен содержать ровно 20 вопросов, сейчас: $qCount";
        } else {
            [$ok, $res] = test_publish_version((int) $test['id']);
            flash_add($ok ? 'success' : 'error', $ok ? 'Тест опубликован: ученики видят эту версию' : (string) $res);
            redirect('teacher/test_edit.php?id=' . $test['id']);
        }
    }
}

$questions = $test ? test_questions((int) $test['id'], true) : [];
$lessons = db_all('SELECT id, title, sort_order FROM lessons WHERE deleted_at IS NULL AND is_published = 1 ORDER BY sort_order');
$familyVersions = $test ? test_versions((int) $test['id']) : [];

page('teacher/test_edit.php', [
    'user' => $user, 'test' => $test, 'questions' => $questions, 'errors' => $errors,
    'old' => $old, 'lessons' => $lessons, 'familyVersions' => $familyVersions,
    'LOCKED_MESSAGE' => $LOCKED_MESSAGE, 'canEdit' => $canEdit,
], ['title' => $test ? 'Тест: ' . $test['title'] : 'Новый тест', 'active' => $user['role_code'] === ROLE_ADMIN ? 'a-materials' : 't-tests', 'user' => $user]);
