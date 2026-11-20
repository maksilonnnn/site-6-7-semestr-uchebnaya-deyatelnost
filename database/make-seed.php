<?php
/**
 * Генератор database/seed.sql из database/seed-data.php (раздел 16).
 *
 * Запуск: php database/make-seed.php
 * Результат: database/seed.sql с готовыми password_hash и относительными датами
 * (NOW() ± INTERVAL), чтобы демо-данные выглядели актуально при любом запуске.
 *
 * Таблицы должны быть уже созданы (schema.sql). Порядок вставки учитывает FK.
 */

declare(strict_types=1);

error_reporting(E_ALL);

$data = require __DIR__ . '/seed-data.php';

$sql = [];
$sql[] = '-- ============================================================';
$sql[] = '-- «Опора» — seed-данные (сгенерирован database/make-seed.php).';
$sql[] = '-- Импортировать ПОСЛЕ schema.sql. Пароли: Admin123!, Teacher123!, Student123!';
$sql[] = '-- Хеши паролей готовы (password_hash), пароли в открытом виде не хранятся.';
$sql[] = '-- ============================================================';
$sql[] = 'SET NAMES utf8mb4;';
$sql[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$sql[] = '';

$H_ADMIN   = password_hash('Admin123!', PASSWORD_DEFAULT);
$H_TEACHER = password_hash('Teacher123!', PASSWORD_DEFAULT);
$H_STUDENT = password_hash('Student123!', PASSWORD_DEFAULT);

$now = 'NOW()';
$ago = fn(int $days, int $minutes = 0) => "DATE_SUB(NOW(), INTERVAL $days DAY)" . ($minutes ? " - INTERVAL $minutes MINUTE" : '');

function q(string $s): string
{
    // Экранирование строки для SQL-вставки
    return "'" . str_replace(["\\", "'"], ["\\\\", "''"], $s) . "'";
}

function qn(?string $s): string
{
    return $s === null || $s === '' ? 'NULL' : q($s);
}

// ---------------------------------------------------------------- roles
$sql[] = '-- Роли (3)';
$sql[] = "INSERT INTO roles (id, code, title, created_at) VALUES
(1, 'student', 'Ученик', NOW()),
(2, 'teacher', 'Преподаватель', NOW()),
(3, 'admin', 'Администратор', NOW());";
$sql[] = '';

// ---------------------------------------------------------------- users: админ и преподаватели
$sql[] = '-- Администратор и преподаватели';
$sql[] = "INSERT INTO users (id, role_id, class_id, last_name, first_name, middle_name, email, password_hash, is_blocked, created_at) VALUES
(1, 3, NULL, 'Морозов', 'Александр', 'Игоревич', 'admin@opora.local', " . q($H_ADMIN) . ", 0, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 2, NULL, 'Соколова', 'Елена', 'Викторовна', 'teacher@opora.local', " . q($H_TEACHER) . ", 0, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(3, 2, NULL, 'Сергеева', 'Ольга', 'Павловна', 'teacher2@opora.local', " . q($H_TEACHER) . ", 0, DATE_SUB(NOW(), INTERVAL 25 DAY));";
$sql[] = '';

// ---------------------------------------------------------------- классы
$sql[] = '-- Классы с кодами приглашения (раздел 14.4)';
$sql[] = "INSERT INTO classes (id, name, academic_year, teacher_id, invite_code, created_at) VALUES
(1, '10 А', '2026/2027', 2, 'K7M2Q9XR', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(2, '10 Б', '2026/2027', 3, 'R4T8W2ZN', DATE_SUB(NOW(), INTERVAL 20 DAY));";
$sql[] = '';

// ---------------------------------------------------------------- ученики
$translit = [
    'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e', 'ж' => 'zh',
    'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
    'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'ts',
    'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
];
function translit_email(string $last, string $first): string
{
    global $translit;
    $l = mb_strtolower($last);
    $f = mb_strtolower($first);
    $out = '';
    foreach (mb_str_split($f) as $c) {
        $out .= $translit[$c] ?? $c;
    }
    $out .= '.';
    foreach (mb_str_split($l) as $c) {
        $out .= $translit[$c] ?? $c;
    }
    return $out . '@study.opora.local';
}

// 26 учеников 10 А: первый — демо-ученик, второй — заблокированный (раздел 16)
$classA = [
    ['Смирнов', 'Алексей', 'Андреевич', 'student@opora.local'],
    ['Орлов', 'Денис', 'Максимович', 'd.orlov@study.opora.local', true], // заблокирован
    ['Волкова', 'Анна', 'Сергеевна'],
    ['Иванов', 'Михаил', 'Петрович'],
    ['Кузнецова', 'Мария', 'Александровна'],
    ['Петров', 'Даниил', 'Олегович'],
    ['Соколова', 'София', 'Дмитриевна'],
    ['Морозова', 'Алина', 'Игоревна'],
    ['Новикова', 'Дарья', 'Владимировна'],
    ['Фёдоров', 'Кирилл', 'Андреевич'],
    ['Михайлова', 'Полина', 'Романовна'],
    ['Алексеев', 'Максим', 'Сергеевич'],
    ['Лебедева', 'Алина', 'Павловна'],
    ['Семёнов', 'Илья', 'Григорьевич'],
    ['Егорова', 'Виктория', 'Андреевна'],
    ['Павлов', 'Никита', 'Денисович'],
    ['Козлова', 'Ева', 'Артёмовна'],
    ['Степанов', 'Марк', 'Валерьевич'],
    ['Николаева', 'Дарина', 'Олеговна'],
    ['Захаров', 'Тимофей', 'Львович'],
    ['Беляева', 'Милана', 'Ильинична'],
    ['Гусев', 'Артём', 'Максимович'],
    ['Дмитриева', 'Елизавета', 'Ивановна'],
    ['Романов', 'Влад', 'Алексеевич'],
    ['Тихонова', 'Ульяна', 'Марковна'],
    ['Крылов', 'Егор', 'Борисович'],
];
// 24 ученика 10 Б
$classB = [
    ['Васильева', 'Ева', 'Тимуровна'],
    ['Громов', 'Лев', 'Аркадьевич'],
    ['Зайцева', 'Стефания', 'Даниловна'],
    ['Исаев', 'Глеб', 'Романович'],
    ['Карпова', 'Таисия', 'Львовна'],
    ['Ковалёв', 'Данила', 'Оскарович'],
    ['Лапина', 'Аглая', 'Георгиевна'],
    ['Мельников', 'Савва', 'Игоревич'],
    ['Носова', 'Вера', 'Лукинична'],
    ['Осипов', 'Ярослав', 'Тигранович'],
    ['Прохорова', 'Злата', 'Аркадьевна'],
    ['Родионов', 'Мирон', 'Феликсович'],
    ['Соловьёва', 'Любовь', 'Евгеньевна'],
    ['Тарасов', 'Аркадий', 'Валентинович'],
    ['Устинова', 'Алиса', 'Матвеевна'],
    ['Филиппов', 'Ефей', 'Вадимович'],
    ['Харитонова', 'Софья', 'Платоновна'],
    ['Царёв', 'Тихон', 'Вячеславович'],
    ['Чернова', 'Владислава', 'Родионовна'],
    ['Шилов', 'Платон', 'Германович'],
    ['Щербакова', 'Есения', 'Львовна'],
    ['Юдин', 'Всеволод', 'Аркадьевич'],
    ['Яковлева', 'Ника', 'Павловна'],
    ['Антонов', 'Святослав', 'Демидович'],
];

$userRows = [];
$uid = 4;
$studentIdsA = [];
$studentIdsB = [];
$blockedStudentId = null;
$byName = []; // «Фамилия Имя» => id — привязка оценок и попыток к ученикам по ФИО
foreach ($classA as $i => [$last, $first, $middle, $email, $blocked]) {
    $id = $uid++;
    $studentIdsA[] = $id;
    $byName["$last $first"] = $id;
    if (!empty($blocked)) {
        $blockedStudentId = $id;
    }
    $userRows[] = sprintf(
        '(%d, 1, 1, %s, %s, %s, %s, %s, %d, %s)',
        $id, q($last), q($first), qn($middle),
        q($email ?? translit_email($last, $first)),
        q($H_STUDENT), !empty($blocked) ? 1 : 0,
        $ago(rand(8, 14))
    );
}
foreach ($classB as $i => [$last, $first, $middle, $email, $blocked]) {
    $id = $uid++;
    $studentIdsB[] = $id;
    $byName["$last $first"] = $id;
    $userRows[] = sprintf(
        '(%d, 1, 2, %s, %s, %s, %s, %s, %d, %s)',
        $id, q($last), q($first), qn($middle),
        q($email ?? translit_email($last, $first)),
        q($H_STUDENT), 0,
        $ago(rand(8, 14))
    );
}
/** id ученика по ФИО (страховка от перепутанных индексов). */
function student_id(string $last, string $first, array $byName): int
{
    $id = $byName["$last $first"] ?? null;
    if (!$id) {
        fwrite(STDERR, "SEED ERROR: ученик не найден: $last $first\n");
        exit(1);
    }
    return (int) $id;
}
$sql[] = '-- Ученики: 26 в 10 А (Смирнов — демо, Орлов — заблокирован) и 24 в 10 Б';
$sql[] = 'INSERT INTO users (id, role_id, class_id, last_name, first_name, middle_name, email, password_hash, is_blocked, created_at) VALUES';
$sql[] = implode(",\n", $userRows) . ';';
$sql[] = '';

// ---------------------------------------------------------------- тема и уроки
$sql[] = '-- Тема курса';
$sql[] = "INSERT INTO topics (id, title, description, subject, grade, created_by, created_at) VALUES
(1, " . q($data['topic']['title']) . ', ' . q($data['topic']['description']) . ", 'Информатика', 10, 2, DATE_SUB(NOW(), INTERVAL 18 DAY));";
$sql[] = '';

$lessonIds = [];
$mkAgo = fn(int $n) => "DATE_SUB(NOW(), INTERVAL $n DAY)";
$sql[] = '-- Уроки (6, опубликованы, разные авторы — раздел 16)';
$lessonInserts = [];
$lid = 1;
foreach ($data['lessons'] as $lesson) {
    $authorId = $lesson['author'] === 'teacher1' ? 2 : 3;
    $lessonIds[] = $lid;
    $lessonInserts[] = sprintf(
        '(%d, 1, %s, %s, %s, %d, %d, %d, 1, DATE_SUB(NOW(), INTERVAL %d DAY), DATE_SUB(NOW(), INTERVAL 18 DAY))',
        $lid, q($lesson['title']), q($lesson['summary']),
        q($lesson['md']), $lesson['minutes'], $lesson['sort'], $authorId,
        18 - $lesson['sort']
    );
    $lid++;
}
$sql[] = 'INSERT INTO lessons (id, topic_id, title, summary, content_md, estimated_minutes, sort_order, created_by, is_published, published_at, created_at) VALUES';
$sql[] = implode(",\n", $lessonInserts) . ';';
$sql[] = '';

// ---------------------------------------------------------------- тесты
// id: 1 = тест урока 1; 2 = тест урока 2 v1 (заблокирован, есть попытка);
//     3 = тест урока 2 v2 (актуальный); 4..7 = тесты уроков 3..6; 8 = контрольный
$testInserts = [];
foreach ($data['tests'] as $i => $t) {
    $lessonNo = $t['lesson'];
    if ($lessonNo === 2) {
        continue; // вставим две версии отдельно
    }
    $testId = $lessonNo === 1 ? 1 : $lessonNo + 1; // урок 3 → id 4, ..., урок 6 → id 7
    $testInserts[] = sprintf(
        "(%d, 1, %d, 'self_control', 1, NULL, 1, %s, NULL, %d, 1, DATE_SUB(NOW(), INTERVAL %d DAY), NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 17 DAY))",
        $testId, $lessonNo, q($t['title']), $lessonNo === 1 ? 2 : 3, 17 - $lessonNo
    );
}
// версия 1 теста урока 2: заблокирована (locked_at), снята с публикации после выпуска v2
$testInserts[] = sprintf(
    "(2, 1, 2, 'self_control', 1, NULL, 0, %s, NULL, 3, 0, DATE_SUB(NOW(), INTERVAL 15 DAY), NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 17 DAY))",
    q($data['tests'][1]['title'])
);
// версия 2 теста урока 2: актуальная, опубликована
$testInserts[] = sprintf(
    "(3, 1, 2, 'self_control', 2, 2, 1, %s, NULL, 3, 1, DATE_SUB(NOW(), INTERVAL 6 DAY), NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY))",
    q($data['tests'][1]['title'])
);
// контрольный тест (заготовка 6-го семестра): 20 вопросов, 40 минут, 1 попытка
$testInserts[] = sprintf(
    "(8, 1, NULL, 'control', 1, NULL, 1, %s, %s, 2, 1, DATE_SUB(NOW(), INTERVAL 10 DAY), 40, 1, NULL, DATE_SUB(NOW(), INTERVAL 10 DAY))",
    q($data['control_test']['title']), q($data['control_test']['description'])
);
$sql[] = '-- Тесты: 6 самоконтроля (у урока 2 — две версии, v1 заблокирована с попыткой) + контрольный';
$sql[] = 'INSERT INTO tests (id, topic_id, lesson_id, kind, version, family_id, is_current, title, description, created_by, is_published, published_at, time_limit_minutes, max_attempts, locked_at, created_at) VALUES';
$sql[] = implode(",\n", $testInserts) . ';';
$sql[] = '';

// ---------------------------------------------------------------- вопросы и варианты
// id вопросов и вариантов считаем программно: 4 варианта на вопрос, сквозная нумерация
$questionRows = [];
$optionRows = [];
$nextQid = 1;
$nextOid = 1;
$testQuestionMap = []; // testId => [qid => correctOptionId]

$emitQuestions = function (int $testId, array $questions, array $extraFields = []) use (&$questionRows, &$optionRows, &$nextQid, &$nextOid, &$testQuestionMap) {
    $map = [];
    foreach ($questions as $idx => $item) {
        $qid = $nextQid++;
        $map[$qid] = $item['correct'] ?? null;
        $questionRows[] = sprintf(
            '(%d, %d, %s, %s, %d, DATE_SUB(NOW(), INTERVAL 17 DAY))',
            $qid, $testId, q($item[0]),
            qn($item['explanation'] ?? $item['explanation_text'] ?? ($item[3] ?? null) ?? null),
            $idx + 1
        );
        foreach ($item[1] as $oi => $text) {
            $oid = $nextOid++;
            $optionRows[] = sprintf(
                '(%d, %d, %s, %d, %d)',
                $oid, $qid, q($text), $oi === ($item['correct'] ?? -1) ? 1 : 0, $oi + 1
            );
        }
    }
    $testQuestionMap[$testId] = $map;
};

$sql[] = '-- Вопросы и варианты ответов (ровно один правильный — FR-TEST-3)';
// тест 1: урок 1
$emitQuestions(1, $data['tests'][0]['questions']);
// тест 2 v1 (id 2) и v2 (id 3): одинаковые вопросы, скопированные при создании версии
$emitQuestions(2, $data['tests'][1]['questions']);
$emitQuestions(3, $data['tests'][1]['questions']);
// тесты 4..7: уроки 3..6
foreach ([2 => 4, 3 => 5, 4 => 6, 5 => 7] as $ti => $testId) {
    $emitQuestions($testId, $data['tests'][$ti]['questions']);
}
// тест 8: контрольный (20 вопросов)
$emitQuestions(8, array_map(
    fn($q) => [$q[0], $q[1], 'correct' => $q['correct'], 'explanation' => 'Разбор — в уроке ' . $q['lesson'] . '.'],
    $data['control_test']['questions']
));

$sql[] = 'INSERT INTO questions (id, test_id, question_text, explanation, sort_order, created_at) VALUES';
$sql[] = implode(",\n", $questionRows) . ';';
$sql[] = '';
$sql[] = 'INSERT INTO answer_options (id, question_id, option_text, is_correct, sort_order) VALUES';
$sql[] = implode(",\n", $optionRows) . ';';
$sql[] = '';

// ---------------------------------------------------------------- попытки
$attemptRows = [];
$answerRows = [];

// Попытка Смирнова на версии 1 теста урока 2 (id 2): 5 из 6, тест заблокирован.
// Вопросы теста 2: qid 8..13, варианты с 29 (после 7 вопросов теста 1: 28 вариантов).
{
    $flags = [8 => true, 9 => true, 10 => true, 11 => true, 12 => false, 13 => true]; // 5 из 6
    $started = $ago(6);
    $attemptRows[] = sprintf(
        '(1, 2, NULL, 4, "finished", %s, DATE_ADD(%s, INTERVAL 22 MINUTE), %s, 5, 6, %s)',
        $started, $started, "DATE_ADD($started, INTERVAL 22 MINUTE)", "DATE_ADD($started, INTERVAL 22 MINUTE)"
    );
    foreach ($flags as $qid => $isOk) {
        $correctIndex = $testQuestionMap[2][$qid];
        $chosenOffset = $isOk ? $correctIndex : ($correctIndex + 1) % 4;
        $optionId = 28 + (($qid - 8) * 4) + $chosenOffset + 1; // варианты теста 2 начинаются с 29
        $answerRows[] = sprintf(
            '(%d, %d, %d, %d)',
            1, $qid, $optionId, $isOk ? 1 : 0
        );
    }
}

// Попытка Волковой на тесте 1 (урок 1): 5 из 7
{
    $flags = [1 => true, 2 => true, 3 => true, 4 => false, 5 => true, 6 => true, 7 => true]; // 5 из 7
    $volkovaId = student_id('Волкова', 'Анна', $byName);
    $started = $ago(5, 30);
    $attemptRows[] = sprintf(
        '(2, 1, NULL, %d, "finished", %s, DATE_ADD(%s, INTERVAL 15 MINUTE), %s, 5, 7, %s)',
        $volkovaId, $started, $started, "DATE_ADD($started, INTERVAL 15 MINUTE)", "DATE_ADD($started, INTERVAL 15 MINUTE)"
    );
    foreach ($flags as $qid => $isOk) {
        $correctIndex = $testQuestionMap[1][$qid];
        $chosenOffset = $isOk ? $correctIndex : ($correctIndex + 1) % 4;
        $optionId = ($qid - 1) * 4 + $chosenOffset + 1; // варианты теста 1: 1..28
        $answerRows[] = sprintf(
            '(%d, %d, %d, %d)',
            2, $qid, $optionId, $isOk ? 1 : 0
        );
    }
}

// Попытка Иванова на тесте 1: 4 из 7
{
    $flags = [1 => true, 2 => false, 3 => true, 4 => true, 5 => false, 6 => true, 7 => true]; // 4 из 7
    $ivanovId = student_id('Иванов', 'Михаил', $byName);
    $started = $ago(5, 120);
    $attemptRows[] = sprintf(
        '(3, 1, NULL, %d, "finished", %s, DATE_ADD(%s, INTERVAL 18 MINUTE), %s, 4, 7, %s)',
        $ivanovId, $started, $started, "DATE_ADD($started, INTERVAL 18 MINUTE)", "DATE_ADD($started, INTERVAL 18 MINUTE)"
    );
    foreach ($flags as $qid => $isOk) {
        $correctIndex = $testQuestionMap[1][$qid];
        $chosenOffset = $isOk ? $correctIndex : ($correctIndex + 2) % 4;
        $optionId = ($qid - 1) * 4 + $chosenOffset + 1;
        $answerRows[] = sprintf(
            '(%d, %d, %d, %d)',
            3, $qid, $optionId, $isOk ? 1 : 0
        );
    }
}

$sql[] = '-- Завершённые попытки: Смирнов (тест урока 2 v1, 5/6), Волкова (тест урока 1, 5/7), Иванов (4/7)';
$sql[] = 'INSERT INTO test_attempts (id, test_id, assignment_id, student_id, status, started_at, deadline_at, finished_at, score, max_score, created_at) VALUES';
$sql[] = implode(",\n", $attemptRows) . ';';
$sql[] = '';
$sql[] = 'INSERT INTO attempt_answers (attempt_id, question_id, answer_option_id, is_correct) VALUES';
$sql[] = implode(",\n", $answerRows) . ';';
$sql[] = '';

// ---------------------------------------------------------------- прогресс уроков
$sql[] = '-- Прогресс уроков: у Смирнова уроки 1–2 пройдены, урок 3 в процессе';
$sql[] = 'INSERT INTO lesson_progress (id, student_id, lesson_id, status, started_at, completed_at) VALUES
(1, 4, 1, "completed", DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 4, 2, "completed", DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3, 4, 3, "in_progress", DATE_SUB(NOW(), INTERVAL 2 DAY), NULL);';
$sql[] = '';

// ---------------------------------------------------------------- оценки
$sql[] = '-- Оценки (вручную преподавателем; test_id — корень семейства, FR-GRADE-12)';
// привязка по ФИО — распределение как в макете журнала (страница 4 «Мой класс»)
$gradeRows = [
    // за тест урока 1 (id 1): NOW()-5 дней
    [student_id('Волкова', 'Анна', $byName),    'test', 1, null, 5],
    [student_id('Иванов', 'Михаил', $byName),   'test', 1, null, 4],
    [student_id('Кузнецова', 'Мария', $byName), 'test', 1, null, 5],
    [student_id('Петров', 'Даниил', $byName),   'test', 1, null, 4],
    [student_id('Смирнов', 'Алексей', $byName), 'test', 1, null, 5],
    [student_id('Соколова', 'София', $byName),  'test', 1, null, 5],
    // за семейство теста урока 2 (корень = v1, id 2): NOW()-3 дня
    [student_id('Волкова', 'Анна', $byName),    'test', 2, null, 5],
    [student_id('Иванов', 'Михаил', $byName),   'test', 2, null, 4],
    [student_id('Петров', 'Даниил', $byName),   'test', 2, null, 3],
    [student_id('Смирнов', 'Алексей', $byName), 'test', 2, null, 4],
];
$gi = 1;
$insertGrades = [];
foreach ($gradeRows as [$studentId, $scope, $testId, $topicId, $value]) {
    $insertGrades[] = sprintf(
        '(%d, %d, %s, %s, %s, 2, %d, NULL, DATE_SUB(NOW(), INTERVAL %d DAY), DATE_SUB(NOW(), INTERVAL %d DAY))',
        $gi++, $studentId, q($scope), $testId !== null ? (string) $testId : 'NULL', $topicId !== null ? (string) $topicId : 'NULL',
        $value, $testId === 1 ? 5 : 3, $testId === 1 ? 5 : 3
    );
}
$sql[] = 'INSERT INTO grades (id, student_id, scope, test_id, topic_id, teacher_id, value, comment, graded_at, created_at) VALUES';
$sql[] = implode(",\n", $insertGrades) . ';';
$sql[] = '';

// ---------------------------------------------------------------- назначения контрольного теста (P2)
$sql[] = '-- Назначения контрольного теста классам (P2): окно через 3–10 дней';
$sql[] = 'INSERT INTO test_assignments (id, test_id, class_id, scheduled_at, deadline_at, created_by, created_at) VALUES
(1, 8, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 600 MINUTE, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 1439 MINUTE, 2, NOW()),
(2, 8, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 600 MINUTE, DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 1439 MINUTE, 3, NOW());';
$sql[] = '';

// ---------------------------------------------------------------- встречи
$sql[] = '-- Встречи: через 2 дня (10 А) и через 7 дней (10 Б) — относительные даты (раздел 16)';
$sql[] = 'INSERT INTO meetings (id, class_id, teacher_id, title, description, starts_at, duration_minutes, link, status, created_at) VALUES
(1, 1, 2, "Практикум по операционным системам", "Разбор типовых задач: процессы, память, файловые системы. Приготовьте вопросы.", DATE_ADD(CURDATE(), INTERVAL 2 DAY) + INTERVAL 870 MINUTE, 45, "https://mts-link.ru/opora-os-practicum", "scheduled", DATE_SUB(NOW(), INTERVAL 1 DAY)),
(2, 2, 3, "Итоговое занятие по теме", "Повторение главы 2 перед контрольным тестом.", DATE_ADD(CURDATE(), INTERVAL 7 DAY) + INTERVAL 900 MINUTE, 60, "https://mts-link.ru/opora-final-session", "scheduled", DATE_SUB(NOW(), INTERVAL 2 DAY));';
$sql[] = '';

// ---------------------------------------------------------------- уведомления
$sql[] = '-- Уведомления (Приложение B): ученику, преподавателю, администратору';
$notifRows = [
    // Смирнову (id 4)
    [4, 'test_published', 'Новый тест', 'Опубликован тест «Тест по уроку 1: Архитектура компьютера».', 'tests.php', 'DATE_SUB(NOW(), INTERVAL 7 DAY)'],
    [4, 'lesson_published', 'Новый урок', 'Опубликован урок «Операционные системы».', 'lesson.php?id=3', 'DATE_SUB(NOW(), INTERVAL 4 DAY)'],
    [4, 'grade_added', 'Новая оценка', 'Вы получили оценку **5** за тест «Тест по уроку 1: Архитектура компьютера».', 'grades.php', 'DATE_SUB(NOW(), INTERVAL 5 DAY)'],
    [4, 'grade_added', 'Новая оценка', 'Вы получили оценку **4** за тест «Тест по уроку 2: Системное ПО и драйверы».', 'grades.php', 'DATE_SUB(NOW(), INTERVAL 3 DAY)'],
    [4, 'meeting_created', 'Назначена встреча', '«Практикум по операционным системам» — через 2 дня в 14:30. Соколова Елена Викторовна.', 'meetings.php', 'DATE_SUB(NOW(), INTERVAL 1 DAY)'],
    // преподавателю (id 2)
    [2, 'student_joined', 'Новый ученик', 'Смирнов Алексей зарегистрировался в классе 10 А.', 'teacher/class.php', 'DATE_SUB(NOW(), INTERVAL 8 DAY)'],
    [2, 'test_completed', 'Тест завершён', 'Ученик Волкова Анна впервые завершил тест «Тест по уроку 1: Архитектура компьютера»: 5 из 7.', 'teacher/results.php?test_id=1', 'DATE_SUB(NOW(), INTERVAL 5 DAY)'],
    [2, 'test_completed', 'Тест завершён', 'Ученик Смирнов Алексей впервые завершил тест «Тест по уроку 2: Системное ПО и драйверы»: 5 из 6.', 'teacher/results.php?test_id=2', 'DATE_SUB(NOW(), INTERVAL 6 DAY)'],
    // администратору (id 1)
    [1, 'system_registration', 'Новая регистрация', 'Зарегистрирован пользователь Смирнов Алексей, класс 10 А.', 'admin/users.php', 'DATE_SUB(NOW(), INTERVAL 8 DAY)'],
    [1, 'system_published', 'Материал опубликован', 'Соколова Елена опубликовал урок «Операционные системы».', 'admin/materials.php', 'DATE_SUB(NOW(), INTERVAL 4 DAY)'],
];
$nInserts = [];
foreach ($notifRows as $i => [$uid2, $type, $title, $message, $link, $when]) {
    $isRead = $i < 2 ? 1 : 0; // пара старых — прочитана, остальные нет (бейдж «8»)
    $nInserts[] = sprintf('(%d, %d, %s, %s, %s, %s, %d, %s)', $i + 1, $uid2, q($type), q($title), q($message), q($link), $isRead, $when);
}
$sql[] = 'INSERT INTO notifications (id, user_id, type, title, message, link, is_read, created_at) VALUES';
$sql[] = implode(",\n", $nInserts) . ';';
$sql[] = '';

// ---------------------------------------------------------------- настройки
$sql[] = '-- Настройки (notifications_enabled = 1: seed демонстрирует P1, раздел 16)';
$setRows = [];
foreach ($data['settings'] as $k => $v) {
    $setRows[] = sprintf('(%s, %s, NOW())', q($k), q($v));
}
$sql[] = 'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES';
$sql[] = implode(",\n", $setRows) . ';';
$sql[] = '';

// ---------------------------------------------------------------- лимиты: демо-попытки входа и кода
$sql[] = '-- Демо-история попыток входа (4 неудачи и 1 успех — лимит 5 ещё не достигнут)';
$sql[] = 'INSERT INTO login_attempts (email, ip_address, attempted_at, success) VALUES
("student@opora.local", "127.0.0.1", DATE_SUB(NOW(), INTERVAL 12 MINUTE), 0),
("student@opora.local", "127.0.0.1", DATE_SUB(NOW(), INTERVAL 11 MINUTE), 0),
("student@opora.local", "127.0.0.1", DATE_SUB(NOW(), INTERVAL 10 MINUTE), 0),
("student@opora.local", "127.0.0.1", DATE_SUB(NOW(), INTERVAL 9 MINUTE), 0),
("student@opora.local", "127.0.0.1", DATE_SUB(NOW(), INTERVAL 8 MINUTE), 1);';
$sql[] = '';
$sql[] = '-- Демо-история ввода кода класса (2 неудачи, 1 успех)';
$sql[] = 'INSERT INTO registration_attempts (ip_address, invite_code, attempted_at, success) VALUES
("127.0.0.1", "WRONG123", DATE_SUB(NOW(), INTERVAL 3 HOUR), 0),
("127.0.0.1", "WRONG123", DATE_SUB(NOW(), INTERVAL 2 HOUR), 0),
("127.0.0.1", "K7M2Q9XR", DATE_SUB(NOW(), INTERVAL 8 DAY), 1);';
$sql[] = '';

$sql[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$sql[] = '';

$out = implode("\n", $sql);
file_put_contents(__DIR__ . '/seed.sql', $out);
echo "seed.sql записан: " . strlen($out) . " байт\n";
echo "Проверка пароля student@opora.local: Student123! — хеш валиден: "
    . (password_verify('Student123!', $H_STUDENT) ? 'да' : 'НЕТ') . "\n";
