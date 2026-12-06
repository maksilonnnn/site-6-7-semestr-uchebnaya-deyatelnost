<?php
/**
 * «Опора» — набор тестов (мини-раннер без внешних зависимостей).
 *
 * Покрывает критерии приёмки раздела 15 спецификации:
 * 15.1 аутентификация, 15.2 ученик, 15.3 преподаватель, 15.4 администратор,
 * 15.5 технические (SQL/XSS/CSRF/права).
 *
 * Запуск: php tests/run-tests.php [--http=http://127.0.0.1:8080]
 * Код возврата 0 — все тесты зелёные.
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$GLOBALS['__BASE'] = 'http://127.0.0.1:8080';
foreach ($_SERVER['argv'] ?? [] as $arg) {
    if (str_starts_with($arg, '--http=')) {
        $GLOBALS['__BASE'] = substr($arg, 7);
    }
}

// ---------------------------------------------------------------- раннер
$GLOBALS['__PASS'] = 0;
$GLOBALS['__FAIL'] = 0;
$GLOBALS['__FAILED'] = [];

function t(string $name, callable $fn): void
{
    echo '  ' . $name . ' ';
    try {
        $fn();
        echo "\033[32mOK\033[0m\n";
        $GLOBALS['__PASS']++;
    } catch (Throwable $ex) {
        echo "\033[31mFAIL\033[0m\n";
        echo '      ↳ ' . $ex->getMessage() . ' (' . basename($ex->getFile()) . ':' . $ex->getLine() . ")\n";
        $GLOBALS['__FAIL']++;
        $GLOBALS['__FAILED'][] = $name;
    }
}

function assert_true(mixed $cond, string $message = 'условие ложно'): void
{
    if (!$cond) {
        throw new RuntimeException($message);
    }
}

function assert_same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($message ?: 'значение не совпадает') . ' — ожидалось ' . var_export($expected, true) . ', получено ' . var_export($actual, true));
    }
}

function assert_contains(string $haystack, string $needle, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException(($message ?: "в строке не найдено: ") . substr($needle, 0, 80));
    }
}

function assert_not_contains(string $haystack, string $needle, string $message = ''): void
{
    if (str_contains($haystack, $needle)) {
        throw new RuntimeException(($message ?: 'в строке найдено лишнее: ') . substr($needle, 0, 80));
    }
}

/** Секция тестов. */
function section(string $title): void
{
    echo "\n== $title ==\n";
}

/** Уникальный email для тестов. */
function uniq_email(string $prefix = 't'): string
{
    return $prefix . bin2hex(random_bytes(4)) . '@test.opora.local';
}

/** Очистка после тестов, чтобы не ломать seed-фикстуры. */
function cleanup(string $sql, array $params = []): void
{
    test_db()->prepare($sql)->execute($params);
}

/**
 * id аккаунтов, созданных только тестами. Реальных пользователей
 * (зарегистрированных через сайт) здесь быть не должно — их нельзя удалять.
 */
function test_user_ids(): array
{
    $rows = db_all(
        'SELECT id FROM users WHERE email LIKE "%@test.opora.local" OR email LIKE "%@test.local"'
    );
    return array_map(static fn(array $r): int => (int) $r['id'], $rows);
}

/**
 * Сброс только тестовых артефактов и восстановление seed-фикстур.
 * ВАЖНО: сброс не должен удалять аккаунты и данные реальных пользователей:
 * никаких DELETE ... WHERE id > N — только тестовые email и фиксированные id.
 */
function fixtures_reset(): void
{
    // 1. Пользователи, созданные тестами, и всё, что от них зависит
    $ids = test_user_ids();
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        cleanup("DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE student_id IN ($in))", $ids);
        cleanup("DELETE FROM test_attempts WHERE student_id IN ($in)", $ids);
        cleanup("DELETE FROM lesson_progress WHERE student_id IN ($in)", $ids);
        cleanup("DELETE FROM grades WHERE student_id IN ($in)", $ids);
        cleanup("DELETE FROM notifications WHERE user_id IN ($in)", $ids);
        cleanup("DELETE FROM users WHERE id IN ($in)", $ids);
    }
    // уведомления, которые тесты создают demo-ученикам
    cleanup('DELETE FROM notifications WHERE message LIKE "%Цикл Тест%" OR message LIKE "%@test.%"');
    // остатки от прошлых прогонов у demo-аккаунтов (seed id 1..53);
    // уведомления и попытки реальных пользователей (id > 53) не трогаем
    cleanup('DELETE FROM notifications WHERE user_id <= 53 AND id > 10');
    cleanup('DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE student_id <= 53 AND id > 3)');
    cleanup('DELETE FROM test_attempts WHERE student_id <= 53 AND id > 3');
    // локальные неудачные попытки входа не должны блокировать прогон и вход с этой машины
    cleanup('DELETE FROM login_attempts WHERE success = 0 AND ip_address IN ("127.0.0.1", "::1", "0.0.0.0")');
    // 2. Временный тест-просрочка (фиксированные id 9999/9991)
    cleanup('DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE test_id = 9999)');
    cleanup('DELETE FROM test_attempts WHERE test_id = 9999');
    cleanup('DELETE FROM test_assignments WHERE test_id = 9999');
    cleanup('DELETE FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id = 9999)');
    cleanup('DELETE FROM questions WHERE test_id = 9999');
    cleanup('DELETE FROM tests WHERE id = 9999');
    // 3. Seed-фикстуры demo-аккаунтов (id 1..8) — их состояние проверяют тесты
    cleanup('UPDATE lesson_progress SET status = "in_progress", completed_at = NULL WHERE student_id = 4 AND lesson_id = 3');
    cleanup('DELETE FROM lesson_progress WHERE student_id = 4 AND lesson_id = 2');
    cleanup('DELETE FROM grades WHERE student_id = 4 AND topic_id = 1');
    cleanup('UPDATE grades SET value = 5 WHERE student_id = 4 AND test_id = 1');
    cleanup('UPDATE grades SET value = 4 WHERE student_id = 4 AND test_id = 2');
    cleanup('UPDATE tests SET is_published = 0 WHERE id = 2');
    // Снимаем is_current у всех тестов темы/урока: в рабочей БД могут остаться
    // тесты, удалённые пользователем (deleted_at), но всё ещё текущие.
    cleanup('UPDATE tests SET is_current = 0 WHERE lesson_id = 2 AND kind = "self_control"');
    cleanup('UPDATE tests SET is_current = 0 WHERE topic_id = 1 AND kind = "control"');
    cleanup('UPDATE tests SET is_current = 1, is_published = 1 WHERE id = 3');
    cleanup('UPDATE tests SET is_current = 1 WHERE id = 8');
    cleanup('UPDATE tests SET locked_at = DATE_SUB(NOW(), INTERVAL 6 DAY) WHERE id = 2');
    cleanup('UPDATE tests SET locked_at = NULL WHERE id IN (1, 3, 4, 5, 6, 7, 8)');
    // назначения контрольного теста — seed-окна
    cleanup('UPDATE test_assignments SET scheduled_at = DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 600 MINUTE, deadline_at = DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 1439 MINUTE WHERE id = 1');
    cleanup('UPDATE test_assignments SET scheduled_at = DATE_ADD(CURDATE(), INTERVAL 4 DAY) + INTERVAL 600 MINUTE, deadline_at = DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 1439 MINUTE WHERE id = 2');
    // 4. Лимиты входа/регистрации — только тестовый мусор
    cleanup('DELETE FROM login_attempts WHERE email LIKE "%test.opora.local%" OR email LIKE "%ratelimit%"');
    cleanup('DELETE FROM registration_attempts WHERE ip_address LIKE "198.51.100.%" OR ip_address LIKE "203.0.113.%" OR invite_code = "WRONG000"');
    // блокировки seed
    cleanup('UPDATE users SET is_blocked = 0 WHERE id = 4');
    cleanup('UPDATE users SET is_blocked = 1 WHERE id = 5');
}

fixtures_reset();
echo "Фикстуры сброшены.\n";

// id учеников ищем по ФИО seed-а, а не по жёстким индексам
$GLOBALS['SMIRNOV'] = (int) db_val("SELECT id FROM users WHERE last_name = 'Смирнов' AND first_name = 'Алексей'");
$GLOBALS['VOLKOVA'] = (int) db_val("SELECT id FROM users WHERE last_name = 'Волкова' AND first_name = 'Анна'");
$GLOBALS['IVANOV']  = (int) db_val("SELECT id FROM users WHERE last_name = 'Иванов' AND first_name = 'Михаил'");
if (!$GLOBALS['VOLKOVA'] || !$GLOBALS['IVANOV']) {
    exit("Seed-ученики не найдены — импортируйте schema.sql и seed.sql\n");
}

echo "«Опора» — прогон тестов (" . date('H:i:s') . ")\n";
echo "БД: " . config()['db']['dbname'] . " @ " . config()['db']['host'] . "\n";

// ============================================================================
section('1. Unit: валидация (раздел 10)');

t('пароль: 8–72 байта, буква+цифра+спецсимвол', function () {
    assert_same(true, valid_password('Student123!'));
    assert_same(true, valid_password('Пароль123!')); // кириллица, 20 байт
    assert_not_same(true, valid_password('Short1!'), '7 символов — нельзя');
    assert_not_same(true, valid_password('longpasswordwithoutdigits!'), 'нет цифры');
    assert_not_same(true, valid_password('12345678!'), 'нет буквы');
    assert_not_same(true, valid_password('Password123'), 'нет спецсимвола');
    assert_not_same(true, valid_password(' Password123!'), 'пробел в начале');
    assert_not_same(true, valid_password(str_repeat('а', 36) . '1!'), '37 кириллических = 74 байта > 72');
    assert_same(true, valid_password(str_repeat('а', 35) . '1!'), '35 кириллических + 1! = 72 байта — граница');
});
function assert_not_same(mixed $bad, mixed $actual, string $message = ''): void
{
    if ($bad === $actual) {
        throw new RuntimeException($message ?: 'значения совпали, а не должны');
    }
}

t('пароль: длина ровно 72 байта — латиница', function () {
    assert_same(true, valid_password(str_repeat('a', 70) . '1!'));
    assert_not_same(true, valid_password(str_repeat('a', 71) . '1!'), '73 байта');
});

t('код класса: 8 символов без 0/O/1/I (раздел 10.1)', function () {
    assert_same(true, valid_invite_code('K7M2Q9XR'));
    assert_same(true, valid_invite_code('R4T8W2ZN'));
    assert_not_same(true, valid_invite_code('k7m2q9xr'), 'нижний регистр до приведения');
    assert_not_same(true, valid_invite_code('K7M2Q9X0'), 'ноль запрещён');
    assert_not_same(true, valid_invite_code('K7M2Q9XI'), 'I запрещена');
    assert_not_same(true, valid_invite_code('K7M2Q9X'), '7 символов');
    assert_same('K7M2Q9XR', normalize_invite_code(' k7m2q9xr '), 'приведение к верхнему регистру');
});

t('генерация кода: случайный, без похожих символов', function () {
    $codes = [];
    for ($i = 0; $i < 20; $i++) {
        $c = generate_invite_code();
        assert_same(true, valid_invite_code($c), "код $c невалиден");
        $codes[$c] = true;
    }
    assert_true(count($codes) > 15, 'коды должны быть разные');
});

t('ФИО и email', function () {
    assert_same(true, valid_name('Смирнов'));
    assert_same(true, valid_name('Анна-Мария'));
    assert_not_same(true, valid_name('Иван123'), 'цифры нельзя');
    assert_same(true, valid_email('a.smirnov@example.ru'));
    assert_not_same(true, valid_email('no-at-sign'));
});

// ============================================================================
section('2. Unit: безопасный Markdown (XSS, раздел 11.3)');

t('сырой HTML экранируется: <script> не попадает в вывод', function () {
    $html = markdown_to_html("Текст <script>alert(1)</script> дальше");
    assert_not_contains($html, '<script>', 'script-тег должен быть экранирован');
    assert_contains($html, '&lt;script&gt;');
});

t('ссылки: javascript: URL нейтрализуется, http — с noopener', function () {
    $html = markdown_to_html('[плохо](javascript:alert(1)) и [хорошо](https://example.com)');
    assert_not_contains($html, 'javascript:', 'js-ссылка должна стать #');
    assert_contains($html, 'rel="noopener noreferrer"');
});

t('разметка: заголовки, списки, таблицы, жирный, код', function () {
    $html = markdown_to_html("## Раз\n- пункт\n- ещё\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n**жирный** и `код`");
    assert_contains($html, '<h3>Раз</h3>');
    assert_contains($html, '<ul>');
    assert_contains($html, '<li>пункт</li>');
    assert_contains($html, '<th>a</th>');
    assert_contains($html, '<strong>жирный</strong>');
    assert_contains($html, '<code>код</code>');
});

// ============================================================================
section('3. Unit: форматы дат (раздел 7.10)');

t('даты: 24.09.2026, 14:30, «Сегодня/Вчера»', function () {
    assert_same('24.09.2026', fmt_date('2026-09-24 14:30:00'));
    assert_same('14:30', fmt_time('2026-09-24 14:30:00'));
    assert_same('24.09.2026, 14:30', fmt_datetime('2026-09-24 14:30:00'));
    assert_same('—', fmt_date(null));
    $t = fmt_human_datetime(date('Y-m-d H:i:s'));
    assert_contains($t, 'Сегодня', 'для текущего времени — «Сегодня»');
    $y = fmt_human_datetime(date('Y-m-d H:i:s', time() - 86400 * 2));
    assert_same(date('d.m.Y, H:i', time() - 172800), $y);
});

// ============================================================================
section('4. Интеграция: аутентификация и лимиты (15.1, FR-AUTH-*)');

t('вход: неверный пароль — отказ, верный — пользователь', function () {
    $email = uniq_email('wrongpw');
    cleanup('INSERT INTO users (role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (1, 1, "Тест", "Пароль", ?, ?, NOW())', [$email, password_hash('Right123!', PASSWORD_DEFAULT)]);

    [$ok, $err] = auth_login($email, 'Wrong123!');
    assert_not_same(true, $ok, 'неверный пароль должен быть отклонён');
    assert_contains($err, 'Неверный email или пароль');

    [$ok, $user] = auth_login($email, 'Right123!');
    assert_same(true, $ok);
    assert_same($email, $user['email']);
    cleanup('DELETE FROM login_attempts WHERE email = ?', [$email]);
    cleanup('DELETE FROM users WHERE email = ?', [$email]);
});

t('лимит входа: 5 неудач за 15 минут блокируют вход (FR-AUTH-16)', function () {
    $email = uniq_email('ratelimit');
    // 5 неудачных попыток
    for ($i = 0; $i < 5; $i++) {
        [$ok] = auth_login($email, 'Nope' . $i . '!');
        assert_not_same(true, $ok);
    }
    [$ok, $err] = auth_login($email, 'Whatever1!');
    assert_not_same(true, $ok, 'даже с верным паролем вход заблокирован');
    assert_contains($err, 'Слишком много неудачных попыток');
    cleanup('DELETE FROM login_attempts WHERE email = ?', [$email]);
});

t('лимит входа по IP: 5 неудач с одного IP блокируют любой email', function () {
    $ip = $_SERVER['REMOTE_ADDR'] = '192.0.2.' . random_int(2, 254); // тестовый IP
    $emailA = uniq_email('ipA');
    $emailB = uniq_email('ipB');
    for ($i = 0; $i < 5; $i++) {
        auth_login($emailA, 'Nope123!');
    }
    [$ok, $err] = auth_login($emailB, 'Right123!');
    assert_not_same(true, $ok, 'второй email с того же IP тоже заблокирован');
    assert_contains($err, 'Слишком много неудачных попыток');
    unset($_SERVER['REMOTE_ADDR']);
    cleanup('DELETE FROM login_attempts WHERE email IN (?, ?)', [$emailA, $emailB]);
});

t('лимит кода класса: 10 неудач за час блокируют регистрацию с IP (FR-AUTH-17)', function () {
    $ip = $_SERVER['REMOTE_ADDR'] = '203.0.113.' . random_int(2, 254);
    for ($i = 0; $i < 10; $i++) {
        [$ok, $errors] = register_student([
            'last_name' => 'Тестов', 'first_name' => 'Код',
            'email' => uniq_email('code'), 'password' => 'Student123!',
            'password_confirm' => 'Student123!', 'invite_code' => 'ABCDEFGH',
        ]);
        assert_not_same(true, $ok);
    }
    [$ok, $errors] = register_student([
        'last_name' => 'Тестов', 'first_name' => 'Код', 'email' => uniq_email('code'),
        'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'invite_code' => 'K7M2Q9XR',
    ]);
    assert_not_same(true, $ok, 'даже с верным кодом регистрация заблокирована');
    assert_contains($errors['invite_code'], 'Слишком много неудачных попыток');
    unset($_SERVER['REMOTE_ADDR']);
    cleanup('DELETE FROM registration_attempts WHERE ip_address LIKE "203.0.113.%"');
});

t('регистрация: успешная создаёт ученика с классом (FR-AUTH-1..3)', function () {
    $_SERVER['REMOTE_ADDR'] = '198.51.100.7';
    $email = uniq_email('reg');
    [$ok, $userId] = register_student([
        'last_name' => 'Тестова', 'first_name' => 'Регистрация', 'middle_name' => '',
        'email' => $email, 'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'invite_code' => 'k7m2q9xr', // ввод в любом регистре
    ]);
    assert_same(true, $ok, 'регистрация должна пройти');
    $u = db_row('SELECT u.*, r.code AS role_code, c.id AS cid FROM users u JOIN roles r ON r.id = u.role_id JOIN classes c ON c.id = u.class_id WHERE u.id = ?', [$userId]);
    assert_same('student', $u['role_code']);
    assert_same(1, (int) $u['cid'], 'класс из кода K7M2Q9XR');
    assert_true(str_starts_with($u['password_hash'], '$2y$'), 'пароль хеширован');
    cleanup('DELETE FROM registration_attempts WHERE ip_address = "198.51.100.7"');
    cleanup('DELETE FROM notifications WHERE (entity_id = ? AND entity_type = "user") OR message LIKE ?', [$userId, '%Регистрация%']);
    cleanup('DELETE FROM users WHERE id = ?', [$userId]);
});

t('регистрация: занятый email и неверный код — ошибки', function () {
    [$ok, $errors] = register_student([
        'last_name' => 'Дубль', 'first_name' => 'Емейл', 'email' => 'student@opora.local',
        'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'invite_code' => 'K7M2Q9XR',
    ]);
    assert_not_same(true, $ok);
    assert_contains($errors['email'], 'уже зарегистрирован');
    [$ok, $errors] = register_student([
        'last_name' => 'Код', 'first_name' => 'Неверный', 'email' => uniq_email('bad'),
        'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'invite_code' => 'ZZZZ9999',
    ]);
    assert_not_same(true, $ok);
    assert_contains($errors['invite_code'], 'не найден');
    cleanup('DELETE FROM registration_attempts WHERE invite_code = "ZZZZ9999"');
});

t('заблокированный пользователь не может войти (FR-AUTH-9)', function () {
    [$ok, $err] = auth_login('d.orlov@study.opora.local', 'Student123!');
    assert_not_same(true, $ok);
    assert_contains($err, 'Аккаунт заблокирован');
});

// ============================================================================
section('5. Интеграция: оценки и журнал (15.3, FR-GRADE-*)');

t('средняя по теме: Смирнов 5 (тест 1) и 4 (семейство теста 2) = 4,5', function () {
    $topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
    $avg = topic_average($topicId, 4); // Смирнов Алексей
    assert_same(4.5, $avg, 'средняя должна считаться по оценкам за тесты');
});

t('оценка одна на семейство версий: test_id → корень (FR-GRADE-12)', function () {
    // У Смирнова оценка за семейство теста урока 2 указывает на v1 (id 2)
    $g = db_row('SELECT * FROM grades WHERE student_id = 4 AND test_id = 2');
    assert_true($g !== null, 'оценка должна быть привязана к корню семейства (v1)');
    assert_same(4, (int) $g['value']);
});

t('журнал класса: колонки по семействам, средние совпадают с учеником', function () {
    $topicId = (int) db_val('SELECT id FROM topics ORDER BY id LIMIT 1');
    $book = gradebook_for_class(1, $topicId); // 10 А
    // состав класса может пополниться реальными учениками — сверяемся с БД, а не с числом seed
    $expected = (int) db_val('SELECT COUNT(*) FROM users WHERE class_id = 1 AND role_id = 1 AND deleted_at IS NULL');
    assert_same($expected, count($book['rows']), 'все ученики 10 А попали в журнал');
    $smirnov = null;
    foreach ($book['rows'] as $row) {
        if ($row['student']['id'] === 4) {
            $smirnov = $row;
        }
    }
    assert_true($smirnov !== null);
    assert_same(4.5, $smirnov['average'], 'журнал и страница ученика используют одну формулу (правило 10)');
    // число колонок зависит от семейств тестов темы — реальные тесты добавляются,
    // поэтому сверяемся с БД, а не с фиксированным числом seed
    $expectedCols = (int) db_val(
        'SELECT COUNT(DISTINCT COALESCE(family_id, id)) FROM tests
         WHERE topic_id = ? AND kind = "self_control" AND deleted_at IS NULL',
        [$topicId]
    );
    assert_same($expectedCols, count($book['columns']), 'колонок журнала — по одному на семейство тестов');
});

t('оценка создаёт уведомление ученику (FR-GRADE-8, правило 14)', function () {
    $teacher = db_row('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 2');
    [$ok, $err] = grade_set($teacher, 4, 'topic', null, 1, 5, 'За тему');
    assert_same(true, $ok, $err ?? '');
    $n = db_row('SELECT * FROM notifications WHERE user_id = 4 AND type = "grade_added" ORDER BY id DESC LIMIT 1');
    assert_true($n !== null, 'уведомление grade_added должно появиться');
    assert_contains($n['message'], 'тема');
    // повторная установка меняет оценку и создаёт grade_changed
    [$ok] = grade_set($teacher, 4, 'topic', null, 1, 3, '');
    assert_same(true, $ok);
    $changed = db_val('SELECT COUNT(*) FROM notifications WHERE user_id = 4 AND type = "grade_changed" AND entity_id = 1');
    assert_same(1, (int) $changed);
    // удаление
    $gid = (int) db_val('SELECT id FROM grades WHERE student_id = 4 AND topic_id = 1');
    [$ok] = grade_delete($teacher, $gid);
    assert_same(true, $ok);
    $deleted = db_val('SELECT COUNT(*) FROM notifications WHERE user_id = 4 AND type = "grade_deleted"');
    assert_true((int) $deleted >= 1);
    cleanup('DELETE FROM notifications WHERE user_id = 4 AND type IN ("grade_added","grade_changed","grade_deleted") AND entity_id = 1');
});

t('права: преподаватель не может ставить оценку чужому классу (FR-GRADE-5)', function () {
    $teacher2 = db_row('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 3');
    [$ok, $err] = grade_set($teacher2, 4, 'test', 1, null, 5); // Смирнов — класс 10 А, teacher2 ведёт 10 Б
    assert_not_same(true, $ok);
    assert_contains($err, 'не из вашего класса');
});

t('права: админ ставит, меняет и удаляет оценку в любом классе (FR-GRADE-9, R8)', function () {
    $admin = db_row('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 1');
    // Смирнов (id 4) — класс 10 А, не «класс админа»; админ имеет право на любой класс
    [$ok, $err] = grade_set($admin, 4, 'test', 1, null, 3, 'Правка администратором');
    assert_same(true, $ok, $err ?? '');
    assert_same(3, (int) db_val('SELECT value FROM grades WHERE student_id = 4 AND test_id = 1'));
    $gid = (int) db_val('SELECT id FROM grades WHERE student_id = 4 AND test_id = 1');
    [$ok, $err] = grade_delete($admin, $gid);
    assert_same(true, $ok, $err ?? '');
    assert_same(0, (int) db_val('SELECT COUNT(*) FROM grades WHERE student_id = 4 AND test_id = 1'));
    // восстановление фикстуры: 5
    [$ok, $err] = grade_set($admin, 4, 'test', 1, null, 5, '');
    assert_same(true, $ok, $err ?? '');
    cleanup('DELETE FROM notifications WHERE user_id = 4 AND type IN ("grade_added","grade_changed","grade_deleted") AND entity_id = 1');
});
// ============================================================================
section('7. Интеграция: тесты и попытки (15.2, FR-TEST-*)');

t('во время прохождения правильные ответы не отдаются (FR-TEST-4)', function () {
    $questions = test_questions(3, false);
    foreach ($questions as $q) {
        foreach ($q['options'] as $opt) {
            assert_not_contains(json_encode($opt), 'is_correct', 'флаг правильности не должен попадать в JSON для ученика');
        }
    }
    $withAnswers = test_questions(3, true);
    assert_same(1, (int) $withAnswers[0]['options'][0]['is_correct'] ?? 0, 'с флагом — для проверки на сервере');
});

t('старт попытки: идемпотентен и блокирует тест (FR-TEST-11, 14)', function () {
    // Волкова ещё не проходила тест урока 2 (семейство id 2/3)
    [$ok, $attempt1] = attempt_start(3, $GLOBALS['VOLKOVA']);
    assert_same(true, $ok);
    [$ok, $attempt2] = attempt_start(3, $GLOBALS['VOLKOVA']);
    assert_same((int) $attempt1['id'], (int) $attempt2['id'], 'повторный старт возвращает ту же попытку');
    $test = test_view(3);
    assert_true($test['locked_at'] !== null, 'locked_at заполнился при первой попытке');

    // Волкова не может пройти v1 (не актуальная)
    [$ok, $err] = attempt_start(2, $GLOBALS['VOLKOVA']);
    assert_not_same(true, $ok, 'снятая с публикации версия недоступна');
});

t('целостность: чужой question_id/option_id отклоняется (раздел 11.6)', function () {
    [$ok, $attempt] = attempt_start(3, $GLOBALS['VOLKOVA']);
    // вопрос из другого теста (id 1)
    [$ok, $err] = attempt_save_answer($attempt, 1, 1);
    assert_not_same(true, $ok);
    assert_contains($err, 'не относится');
    // вариант из другого вопроса
    $q = db_row('SELECT id FROM questions WHERE test_id = 3 ORDER BY sort_order LIMIT 1');
    [$ok, $err] = attempt_save_answer($attempt, (int) $q['id'], 999999);
    assert_not_same(true, $ok);
    assert_contains($err, 'не относится');
});

t('завершение: подсчёт баллов на сервере и прогресс урока (FR-TEST-5, FR-LESSON-4)', function () {
    [$ok, $attempt] = attempt_start(3, $GLOBALS['VOLKOVA']); // Волкова
    $correctOptions = test_db()->query(
        'SELECT q.id AS qid, ao.id AS oid FROM questions q JOIN answer_options ao ON ao.question_id = q.id
         WHERE q.test_id = 3 AND ao.is_correct = 1 ORDER BY q.sort_order'
    )->fetchAll();
    assert_same(6, count($correctOptions), '6 вопросов в тесте урока 2 v2');
    foreach ($correctOptions as $i => $row) {
        // два ответа специально неверные, чтобы проверить подсчёт: 4 из 6
        $useWrong = in_array($i, [1, 3], true);
        if ($useWrong) {
            $wrong = db_val('SELECT id FROM answer_options WHERE question_id = ? AND is_correct = 0 LIMIT 1', [$row['qid']]);
            attempt_save_answer($attempt, (int) $row['qid'], (int) $wrong);
        } else {
            attempt_save_answer($attempt, (int) $row['qid'], (int) $row['oid']);
        }
    }
    $finishedAt = now();
    $attempt['finished_at'] = $finishedAt;
    $score = attempt_finish($attempt, 'finished');
    assert_same(4, $score, 'должно быть 4 из 6');
    $progress = lesson_progress_of($GLOBALS['VOLKOVA'], 2);
    assert_same('completed', $progress['status'], 'урок пройден при любых баллах (FR-LESSON-4)');
});

t('уведомление «первое завершение» считается по семейству (FR-NOTIF-10)', function () {
    // Смирнов уже завершал v1 семейства теста урока 2: v2 не создаёт уведомления
    $before = (int) db_val('SELECT COUNT(*) FROM notifications WHERE type = "test_completed" AND message LIKE "%Смирнов%"');
    [$ok, $attempt] = attempt_start(3, $GLOBALS['SMIRNOV']);
    $attempt['finished_at'] = now();
    $test = test_view(3);
    $student = db_row('SELECT * FROM users WHERE id = ?', [$GLOBALS['SMIRNOV']]);
    $attempt['score'] = 6;
    $attempt['max_score'] = 6;
    notify_test_completed($attempt, $test, $student);
    $after = (int) db_val('SELECT COUNT(*) FROM notifications WHERE type = "test_completed" AND message LIKE "%Смирнов%"');
    assert_same($before, $after, 'новая версия не порождает повторного уведомления');

    // Волкова завершила v2 впервые — уведомление создаётся
    [$ok, $attempt] = attempt_start(3, $GLOBALS['VOLKOVA']);
    if ($attempt['status'] !== 'in_progress') {
        throw new RuntimeException('у Волковой должна быть активная попытка');
    }
    $attempt['finished_at'] = now();
    $attempt['score'] = 4;
    $attempt['max_score'] = 6;
    notify_test_completed($attempt, $test, db_row('SELECT * FROM users WHERE id = ?', [$GLOBALS['VOLKOVA']]));
    $n = db_val('SELECT COUNT(*) FROM notifications WHERE type = "test_completed" AND message LIKE "%Волкова%" AND message LIKE "%4 из 6%"');
    assert_same(1, (int) $n, 'первое завершение семейства — уведомление есть');
});

t('повторное прохождение самоконтроля уведомлений не создаёт (правило 16)', function () {
    // Волкова уже завершала: ещё одно завершение не добавляет уведомлений
    $before = (int) db_val('SELECT COUNT(*) FROM notifications WHERE type = "test_completed" AND message LIKE "%Волкова%"');
    [$ok, $attempt] = attempt_start(3, $GLOBALS['VOLKOVA']);
    $attempt['finished_at'] = now();
    $attempt['score'] = 5;
    $attempt['max_score'] = 6;
    notify_test_completed($attempt, test_view(3), db_row('SELECT * FROM users WHERE id = ?', [$GLOBALS['VOLKOVA']]));
    $after = (int) db_val('SELECT COUNT(*) FROM notifications WHERE type = "test_completed" AND message LIKE "%Волкова%"');
    assert_same($before, $after);
});

t('новая версия: копия вопросов, черновик, публикация переключает is_current (FR-TEST-16)', function () {
    // R7: версия уникальна глобально по уроку+типу, а не по семейству; в рабочей БД
    // могут быть мягко удалённые тесты этого урока, занимающие номера версий.
    $expectedVersion = (int) db_val('SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE lesson_id = 2 AND kind = "self_control"');
    [$ok, $v3] = test_create_new_version(3, 3);
    assert_same(true, $ok);
    $v3row = db_row('SELECT * FROM tests WHERE id = ?', [$v3]);
    assert_same($expectedVersion, (int) $v3row['version'], 'version = max + 1');
    assert_same(2, (int) $v3row['family_id'], 'family_id = корню семейства');
    assert_same(0, (int) $v3row['is_published'], 'новая версия — черновик');
    assert_same(0, (int) $v3row['is_current']);
    assert_true($v3row['locked_at'] === null, 'новая версия не заблокирована');
    assert_same(6, (int) db_val('SELECT COUNT(*) FROM questions WHERE test_id = ?', [$v3]), 'вопросы скопированы');
    $v2opts = db_val('SELECT COUNT(*) FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id = 3)');
    $v3opts = db_val('SELECT COUNT(*) FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id = ?)', [$v3]);
    assert_same($v2opts, $v3opts, 'варианты скопированы с флагами is_correct');

    // старые попытки продолжают старую версию
    assert_same(0, (int) db_val('SELECT COUNT(*) FROM test_attempts WHERE test_id = ?', [$v3]));

    // публикация v3
    [$ok] = test_publish_version($v3);
    assert_same(true, $ok);
    $v2row = db_row('SELECT * FROM tests WHERE id = 3');
    $v3row = db_row('SELECT * FROM tests WHERE id = ?', [$v3]);
    assert_same(1, (int) $v3row['is_current'], 'новая версия актуальная');
    assert_same(0, (int) $v2row['is_current'], 'прежняя версия снята');
    assert_same(0, (int) $v2row['is_published']);

    // откат фикстуры: удаляем v3, возвращаем v2
    cleanup('DELETE FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id = ?)', [$v3]);
    cleanup('DELETE FROM questions WHERE test_id = ?', [$v3]);
    cleanup('DELETE FROM tests WHERE id = ?', [$v3]);
    cleanup('UPDATE tests SET is_current = 1, is_published = 1 WHERE id = 3');
    assert_same(1, (int) db_val('SELECT is_current FROM tests WHERE id = 3'), 'фикстура восстановлена');
});

t('ленивая просрочка: expired без планировщика, баллы по сохранённым (правило 36)', function () {
    // временный тест с лимитом 1 минута. Он kind=control по теме 1 — уникальность
    // «один актуальный контрольный на тему» требует временно снять is_current с seed-теста 8.
    cleanup('UPDATE tests SET is_current = 0 WHERE id = 8');
    cleanup('INSERT INTO tests (id, topic_id, lesson_id, kind, version, is_current, title, created_by, is_published, time_limit_minutes, max_attempts, created_at)
             VALUES (9999, 1, NULL, "control", 9, 1, "Тест-просрочка", 2, 1, 1, 1, NOW())');
    cleanup('INSERT INTO questions (id, test_id, question_text, sort_order, created_at) VALUES (9991, 9999, "Проверочный вопрос?", 1, NOW())');
    cleanup('INSERT INTO answer_options (id, question_id, option_text, is_correct, sort_order) VALUES
             (9991, 9991, "Верно", 1, 1), (9992, 9991, "Неверно", 0, 2)');
    cleanup('INSERT INTO test_assignments (id, test_id, class_id, scheduled_at, deadline_at, created_by, created_at)
             VALUES (9999, 9999, 1, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 1 HOUR), 2, NOW())');

    // окно открыто: старт разрешён
    [$ok, $attempt] = attempt_start(9999, $GLOBALS['VOLKOVA']);
    assert_same(true, $ok);
    attempt_save_answer($attempt, 9991, 9991); // верный ответ сохранён
    // симулируем выход времени: дедлайн в прошлом
    cleanup('UPDATE test_attempts SET deadline_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?', [$attempt['id']]);
    $attempt2 = attempt_for_student(9999, $GLOBALS['VOLKOVA']);
    assert_same('expired', $attempt2['status'], 'ленивый перевод в expired при следующем обращении');
    assert_same(1, (int) $attempt2['score'], 'оценка по сохранённым ответам');
    // уведомления о просрочке нет (FR-NOTIF-15)
    $n = db_val('SELECT COUNT(*) FROM notifications WHERE type = "control_test_completed"');
    assert_same(0, (int) $n, 'ленивый expired не создаёт уведомлений');
    // повторный старт после expired запрещён (лимит 1 попытка на тему)
    [$ok, $err] = attempt_start(9999, $GLOBALS['VOLKOVA']);
    assert_not_same(true, $ok);
    assert_contains($err, 'один раз');

    // порядок удаления: сначала попытки и ответы, потом assignment (FK)
    cleanup('DELETE FROM attempt_answers WHERE attempt_id = ?', [$attempt['id']]);
    cleanup('DELETE FROM test_attempts WHERE test_id = 9999');
    cleanup('DELETE FROM test_assignments WHERE id = 9999');
    cleanup('DELETE FROM answer_options WHERE question_id = 9991');
    cleanup('DELETE FROM questions WHERE test_id = 9999');
    cleanup('DELETE FROM tests WHERE id = 9999');
    cleanup('UPDATE tests SET is_current = 1 WHERE id = 8');
});

t('контрольный тест: без назначения не стартует, окно и одна попытка (FR-TEST-20, 21, 28)', function () {
    // назначение в seed: окно через 3 дня — старт раньше времени отклоняется
    [$ok, $err] = attempt_start(8, $GLOBALS['VOLKOVA']);
    assert_not_same(true, $ok, 'до scheduled_at старт запрещён');
    assert_contains($err, 'откроется');

    // открываем окно: назначение в прошлом, дедлайн в будущем
    cleanup('UPDATE test_assignments SET scheduled_at = DATE_SUB(NOW(), INTERVAL 1 HOUR), deadline_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = 1');
    [$ok, $attempt] = attempt_start(8, $GLOBALS['VOLKOVA']);
    assert_same(true, $ok);
    assert_true($attempt['deadline_at'] !== null, 'дедлайн попытки установлен');
    // завершение попытки
    $attempt['finished_at'] = now();
    $attempt['score'] = 0;
    $attempt['max_score'] = 20;
    $score = attempt_finish($attempt, 'finished');
    assert_same(20, attempt_max_score($attempt), '20 вопросов в контрольном тесте');
    // повторный старт запрещён: одна попытка на тему
    [$ok, $err] = attempt_start(8, $GLOBALS['VOLKOVA']);
    assert_not_same(true, $ok);
    assert_contains($err, 'один раз');
    // другая версия не даёт вторую попытку — правило 28 проверено через has_finished_attempt_on_topic
    assert_same(true, has_finished_attempt_on_topic(1, $GLOBALS['VOLKOVA']));

    // восстановление фикстуры
    cleanup('DELETE FROM attempt_answers WHERE attempt_id = ?', [$attempt['id']]);
    cleanup('DELETE FROM test_attempts WHERE id = ?', [$attempt['id']]);
    cleanup('UPDATE test_assignments SET scheduled_at = DATE_ADD(CURDATE(), INTERVAL 3 DAY) + INTERVAL 600 MINUTE, deadline_at = DATE_ADD(CURDATE(), INTERVAL 10 DAY) + INTERVAL 1439 MINUTE WHERE id = 1');
    cleanup('DELETE FROM notifications WHERE type = "control_test_completed"');
    cleanup('DELETE FROM lesson_progress WHERE student_id = ? AND lesson_id = 5', [$GLOBALS['VOLKOVA']]);
});

t('прогресс урока не откатывается и создаётся явным действием (FR-LESSON-8, правило 30)', function () {
    lesson_start(4, 1); // Смирнов — урок 1 уже completed
    $p = lesson_progress_of(4, 1);
    assert_same('completed', $p['status'], 'повторное «начать урок» не откатывает статус');
    assert_true($p['completed_at'] !== null);
});

// ============================================================================
section('8. HTTP: страницы и права (15.1, 15.5)');

t('гостю недоступны личные страницы: редирект на вход', function () {
    $c = new TestHttpClient();
    [$st, , $h] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_same(302, $st, 'dashboard.php должен редиректить гостя');
    assert_contains($h, 'login.php', 'редирект на страницу входа');
});

t('страница входа: центрированная карточка без промо-панели (7.5)', function () {
    $c = new TestHttpClient();
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    assert_same(200, $st);
    assert_contains($body, 'Вход в аккаунт сервиса');
    assert_not_contains($body, 'auth-brand');
    assert_contains($body, 'example@mail.com');
});

t('страница регистрации: центрированная карточка без промо-панели (7.6)', function () {
    $c = new TestHttpClient();
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/register.php');
    assert_same(200, $st);
    assert_contains($body, 'Создать аккаунт');
    assert_contains($body, 'auth-title-center', 'заголовок и подпись карточки по центру');
    assert_not_contains($body, 'auth-brand', 'промо-панели слева больше нет');
    assert_not_contains($body, 'Информатика для 10 класса');
});

t('страница теста: window.OPORA объявлен раньше test.js (иначе кнопка «Завершить» мертва)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php',
        ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/test.php?id=1');
    assert_same(200, $st);
    $opora = strpos($body, 'window.OPORA');
    $script = strpos($body, 'js/test.js');
    assert_true($opora !== false, 'window.OPORA должен быть на странице');
    assert_true($script !== false, 'test.js должен подключаться');
    assert_true($opora < $script, 'window.OPORA должен идти до test.js — иначе скрипт падает');
});

t('дашборд: нет слогана в сайдбаре и ссылки «Помощь», есть модалка выхода', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php',
        ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_same(200, $st);
    assert_not_contains($body, 'учиться получается', 'слоган убран из сайдбара');
    assert_not_contains($body, 'Рабочее пространство', 'подпись «Рабочее пространство» убрана из верхней панели');
    assert_not_contains($body, 'help.php', 'ссылок на help.php больше нет');
    assert_not_contains($body, 'Помощь', 'пункт меню «Помощь» удалён');
    assert_contains($body, 'id="logout-modal"', 'модалка подтверждения выхода отрендерена');
    assert_contains($body, 'id="logout-confirm"', 'в модалке есть кнопка подтверждения');
    assert_contains($body, 'Выйти из аккаунта?', 'понятный вопрос перед выходом');
    assert_true(!is_file(dirname(__DIR__) . '/public/help.php'), 'файл help.php удалён');
});

t('CSRF: POST без токена — 403 (раздел 11.4)', function () {
    $c = new TestHttpClient();
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'x@x.ru', 'password' => 'Nope123!']]);
    assert_same(403, $st);
});

t('вход ученика: редирект по роли, dashboard открывается (FR-AUTH-8)', function () {
    $c = new TestHttpClient();
    [, $loginPage] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $csrf = $c->csrfFrom($loginPage);
    assert_true($csrf !== null, 'на странице входа должен быть csrf_token');
    [$st, , $h] = $c->request('POST', $GLOBALS['__BASE'] . '/login.php',
        ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $csrf]]);
    assert_same(302, $st, 'успешный вход редиректит');
    assert_contains($h, 'dashboard.php', 'ученик попадает на /dashboard.php');

    [, $dash] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_contains($dash, 'С возвращением, Алексей');
    // Оценки: видит только свои
    [, $grades] = $c->request('GET', $GLOBALS['__BASE'] . '/grades.php');
    assert_contains($grades, 'Мои оценки');
});

t('ученик не может открыть панель преподавателя и админа (матрица 3.2)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    assert_same(302, $st, 'ученик вошёл');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/index.php');
    assert_same(403, $st, 'панель преподавателя — 403 для ученика');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php');
    assert_same(403, $st, 'панель админа — 403 для ученика');
});

t('ученик не может открыть чужую попытку по прямому URL (15.2)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    // попытка id 2 принадлежит Волковой; заходим Смирновым (id 4)
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=2');
    assert_same(404, $st, 'чужие попытки не открываются');
});

t('страница теста не содержит правильных ответов (FR-TEST-4)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/test.php?id=1');
    assert_contains($body, 'test-form', 'форма теста открыта');
    // правильные варианты не помечены на клиенте
    assert_not_contains($body, 'is-correct', 'подсветка правильного недопустима во время прохождения');
});

t('страница урока: теория, кнопки «Начать урок» и «Перейти к тесту» (FR-LESSON-2)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    // урок 4 Смирнов ещё не начинал — «Начать урок» видна только не начатым
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/lesson.php?id=4');
    assert_same(200, $st);
    assert_contains($body, 'Что такое прикладное ПО', 'теория урока 4 отрендерена');
    assert_contains($body, 'Начать урок', 'кнопка «Начать урок» есть (C.1)');
    assert_contains($body, 'Перейти к тесту', 'кнопка «Перейти к тесту» есть');
});

t('полный цикл теста через API: старт → ответы → submit → результат (FR-TEST-5..7)', function () {
    $c = new TestHttpClient();
    $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    [, $loginPage] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    // используем свежего ученика, чтобы не портить фикстуры Смирнова
    $_SERVER['REMOTE_ADDR'] = '198.51.100.99';
    $email = uniq_email('flow');
    [$ok, $newId] = register_student([
        'last_name' => 'Цикл', 'first_name' => 'Тест', 'email' => $email,
        'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'invite_code' => 'K7M2Q9XR',
    ]);
    assert_same(true, $ok);
    unset($_SERVER['REMOTE_ADDR']);
    cleanup('DELETE FROM registration_attempts WHERE ip_address = "198.51.100.99"');
    cleanup('DELETE FROM notifications WHERE (user_id = 2 OR user_id = 1) AND (message LIKE "%Цикл Тест%" OR message LIKE "%' . $email . '%")');

    // выходим из-под Смирнова и входим новым
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/logout.php', ['body' => ['csrf_token' => $c->csrfFrom($loginPage)]]);
    $c2 = new TestHttpClient();
    [, $lp] = $c2->request('GET', $GLOBALS['__BASE'] . '/login.php');
    [$st] = $c2->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => $email, 'password' => 'Student123!', 'csrf_token' => $c2->csrfFrom($lp)]]);
    assert_same(302, $st);

    // старт попытки теста урока 1
    [$st, $raw] = $c2->request('POST', $GLOBALS['__BASE'] . '/api/test_start.php',
        ['json' => ['test_id' => 1], 'headers' => ['X-CSRF-Token' => $c2->csrfFrom($lp)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], 'старт попытки успешен: ' . $raw);
    $attemptId = (int) $res['attempt_id'];

    // отправляем все правильные ответы
    $correct = test_db()->query(
        'SELECT q.id AS qid, ao.id AS oid FROM questions q JOIN answer_options ao ON ao.question_id = q.id
         WHERE q.test_id = 1 AND ao.is_correct = 1 ORDER BY q.sort_order'
    )->fetchAll();
    $answers = [];
    foreach ($correct as $row) {
        $answers[$row['qid']] = (int) $row['oid'];
    }
    [$st, $raw] = $c2->request('POST', $GLOBALS['__BASE'] . '/api/test_submit.php',
        ['json' => ['attempt_id' => $attemptId, 'answers' => $answers], 'headers' => ['X-CSRF-Token' => $c2->csrfFrom($lp)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], 'submit успешен: ' . $raw);
    assert_same(7, (int) $res['score'], 'все 7 правильных — 7 баллов');

    // страница результата с подсветкой
    [$st, $resultPage] = $c2->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=' . $attemptId);
    assert_same(200, $st);
    assert_contains($resultPage, 'is-correct', 'после завершения правильные подсвечены');
    assert_contains($resultPage, '7<span', 'показан счёт 7/7');

    cleanup('DELETE FROM attempt_answers WHERE attempt_id = ?', [$attemptId]);
    cleanup('DELETE FROM test_attempts WHERE id = ?', [$attemptId]);
    cleanup('DELETE FROM lesson_progress WHERE student_id = ?', [$newId]);
    cleanup('DELETE FROM notifications WHERE user_id = 2 AND message LIKE "%Цикл Тест%"');
    cleanup('DELETE FROM users WHERE id = ?', [$newId]);
});

t('выход: только POST с CSRF, без токена сессия сохраняется (FR-AUTH-11)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    assert_same(302, $st);
    // выход с неверным токеном отклоняется, пользователь остаётся в системе
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/logout.php', ['body' => ['csrf_token' => 'bad-token']]);
    assert_same(403, $st, 'выход с неверным CSRF отклоняется');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_same(200, $st, 'сессия сохранилась после отклонённого выхода');
    // корректный выход
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/logout.php', ['body' => ['csrf_token' => $c->csrfFrom($lp)]]);
    assert_same(302, $st, 'корректный выход редиректит');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_same(302, $st, 'после выхода пользователь — гость');
});

// ============================================================================
section('9. HTTP: преподаватель и уведомления (15.3)');

t('журнал преподавателя: класс, оценки, средняя (FR-CLASS-4)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/class.php');
    assert_contains($page, 'Мой класс');
    assert_contains($page, 'Смирнов Алексей');
    assert_contains($page, 'Средняя по теме');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/class.php?class_id=2');
    assert_same(403, $st, 'класс 10 Б не закреплён за преподавателем 1');
});

t('преподаватель открывает чужой урок и тест для просмотра (FR-TEST-13)', function () {
    $lesson = db_row('SELECT id, title FROM lessons WHERE created_by <> 2 AND deleted_at IS NULL ORDER BY id LIMIT 1');
    $test = db_row('SELECT id, title FROM tests WHERE created_by <> 2 AND deleted_at IS NULL ORDER BY id LIMIT 1');
    assert_true($lesson !== null && $test !== null, 'в seed есть материалы другого преподавателя');

    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);

    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/lesson.php?id=' . (int) $lesson['id']);
    assert_same(200, $st, 'чужой урок открывается без 403');
    assert_contains($page, $lesson['title']);
    assert_contains($page, 'Просмотр');

    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/test.php?id=' . (int) $test['id']);
    assert_same(200, $st, 'чужой тест открывается без 403');
    assert_contains($page, $test['title']);
    assert_contains($page, 'Предпросмотр');
    assert_not_contains($page, 'test-form', 'в просмотре нет формы прохождения');
});

t('оценка через API создаёт уведомление ученику (FR-GRADE-8)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['student_id' => 4, 'scope' => 'test', 'test_id' => 1, 'value' => 3],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($lp)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], 'оценка сохранена: ' . $raw);
    $g = db_val('SELECT value FROM grades WHERE student_id = 4 AND test_id = 1');
    assert_same(3, (int) $g, 'оценка изменена с 5 на 3');
    $notif = db_val('SELECT COUNT(*) FROM notifications WHERE user_id = 4 AND type = "grade_changed" AND entity_id = 1');
    assert_same(1, (int) $notif, 'уведомление об изменении');

    // мини-окно ученика видит уведомление
    $cs = new TestHttpClient();
    [, $lp2] = $cs->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $cs->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $cs->csrfFrom($lp2)]]);
    [, $raw] = $cs->request('GET', $GLOBALS['__BASE'] . '/api/notifications.php?limit=10');
    $res = json_decode($raw, true);
    assert_same(true, $res['ok']);
    $found = false;
    foreach ($res['items'] as $n) {
        if ($n['type'] === 'grade_changed' && (int) $n['entity_id'] === 1) {
            $found = true;
        }
    }
    assert_true($found, 'уведомление об оценке в мини-окне');

    // восстановление фикстуры: оценка 5
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['student_id' => 4, 'scope' => 'test', 'test_id' => 1, 'value' => 5],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($lp)]]);
    cleanup('DELETE FROM notifications WHERE user_id = 4 AND type = "grade_changed" AND entity_id = 1');
});

t('результаты теста: преподаватель видит свой класс (FR-TEST-13)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/results.php?test_id=1');
    assert_contains($page, 'Волкова', 'попытка Волковой видна');
    assert_contains($page, '5/7');
});

// ============================================================================
section('10. HTTP: администратор (15.4, FR-ADMIN-*)');

function admin_client(): TestHttpClient
{
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'admin@opora.local', 'password' => 'Admin123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    $c->lastPage = $lp;
    return $c;
}

t('админ: журнал любого класса редактируемый, тема выбирается (FR-ADMIN-6, R8)', function () {
    $c = admin_client();
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/grades.php');
    assert_contains($page, 'grade-cell-wrap', 'клетки редактируемые');
    assert_contains($page, 'data-grade-id="', 'id оценки в разметке — нужно для удаления');
    assert_contains($page, 'id="grade-actions"', 'панель Подтвердить/Отмена');
    assert_contains($page, 'js/grades.js', 'скрипт журнала подключён');
    assert_contains($page, 'Смирнов Алексей');
    // любой класс — без 403
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/grades.php?class_id=2');
    assert_same(200, $st, 'журнал класса 10 Б доступен админу');
    // несуществующая тема — откат к первой, не 500
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/grades.php?topic_id=999999');
    assert_same(200, $st, 'несуществующая тема не ломает страницу');
    // преподавателю чужой вход в журнал админа запрещён
    $t = new TestHttpClient();
    [, $lp] = $t->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $t->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $t->csrfFrom($lp)]]);
    [$st] = $t->request('GET', $GLOBALS['__BASE'] . '/admin/grades.php');
    assert_same(403, $st, 'журнал админа доступен только админу');
});

t('админ: смена, добавление и удаление оценки через API (FR-GRADE-9, R8)', function () {
    $c = admin_client();
    // смена: Смирнов, тест 1 — 5 → 3
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['student_id' => 4, 'scope' => 'test', 'test_id' => 1, 'value' => 3],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($c->lastPage)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], $raw);
    assert_same(3, (int) db_val('SELECT value FROM grades WHERE student_id = 4 AND test_id = 1'), 'оценка изменена админом');
    // добавление: ученик 8, тест 2 — оценки нет в seed
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['student_id' => 8, 'scope' => 'test', 'test_id' => 2, 'value' => 4],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($c->lastPage)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], $raw);
    $gid = (int) db_val('SELECT id FROM grades WHERE student_id = 8 AND test_id = 2');
    assert_true($gid > 0, 'новая оценка создана');
    // удаление: только что добавленная
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['delete' => true, 'grade_id' => $gid],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($c->lastPage)]]);
    $res = json_decode($raw, true);
    assert_same(true, $res['ok'], $raw);
    assert_same(0, (int) db_val('SELECT COUNT(*) FROM grades WHERE student_id = 8 AND test_id = 2'), 'оценка удалена админом');
    // восстановление фикстуры Смирнова: 5
    $c->request('POST', $GLOBALS['__BASE'] . '/api/grade.php',
        ['json' => ['student_id' => 4, 'scope' => 'test', 'test_id' => 1, 'value' => 5],
         'headers' => ['X-CSRF-Token' => $c->csrfFrom($c->lastPage)]]);
    cleanup('DELETE FROM notifications WHERE user_id IN (4, 8) AND type IN ("grade_added","grade_changed","grade_deleted") AND entity_id IN (1, 2)');
});

t('журнал преподавателя не пострадал (регрессия R8)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/class.php');
    assert_contains($page, 'grade-cell-wrap', 'клетки учителя редактируемые');
    assert_contains($page, 'id="grade-actions"', 'панель подтверждения на месте');
    assert_contains($page, 'js/grades.js', 'скрипт журнала подключён');
});

t('админ: список пользователей с поиском и фильтрами (FR-ADMIN-1)', function () {
    $c = admin_client();
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php?' . http_build_query(['q' => 'Смирнов']));
    assert_contains($page, 'Смирнов Алексей');
    assert_contains($page, 'student@opora.local');
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php?' . http_build_query(['q' => 'Смирнов', 'role' => 'student']));
    assert_contains($page, 'Смирнов Алексей');
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php?' . http_build_query(['q' => 'Смирнов', 'role' => 'teacher']));
    assert_not_contains($page, 'Смирнов Алексей', 'фильтр по роли отсекает учеников');
});

t('админ: нельзя заблокировать себя и другого администратора (FR-ADMIN-5)', function () {
    $c = admin_client();
    // себя (id 1)
    [$st, $page] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/users.php',
        ['body' => ['action' => 'block', 'user_id' => 1, 'csrf_token' => $c->csrfFrom($c->lastPage)], 'follow' => 0]);
    $blocked = db_val('SELECT is_blocked FROM users WHERE id = 1');
    assert_same(0, (int) $blocked, 'самоблокировка не применилась');
    // другого админа (id 1 — единственный, создаём второго для теста)
    cleanup('INSERT INTO users (id, role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (900, 3, NULL, "Второй", "Админ", "second.admin@test.local", "x", NOW())');
    [$st, $page] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/users.php',
        ['body' => ['action' => 'block', 'user_id' => 900, 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    $blocked = db_val('SELECT is_blocked FROM users WHERE id = 900');
    assert_same(0, (int) $blocked, 'блокировка другого админа не применилась');
    cleanup('DELETE FROM users WHERE id = 900');
});

t('админ: смена роли с классом в одной операции (FR-ADMIN-12, раздел 3.5)', function () {
    // создаём временного ученика и переводим в преподавателя
    cleanup('INSERT INTO users (id, role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (901, 1, 1, "Переходный", "Ученик", "role.test@test.local", "x", NOW())');
    $c = admin_client();
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/user_edit.php?id=901',
        ['body' => [
            'action' => 'save', 'role' => 'teacher', 'class_id' => '',
            'last_name' => 'Переходный', 'first_name' => 'Ученик', 'middle_name' => '', 'email' => 'role.test@test.local',
            'csrf_token' => $c->csrfFrom($c->lastPage),
        ]]);
    $u = db_row('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 901');
    assert_same('teacher', $u['role_code'], 'роль сменилась');
    assert_same(null, $u['class_id'], 'class_id очищен при переходе в преподавателя');

    // преподаватель → ученик без класса отклоняется
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/user_edit.php?id=901',
        ['body' => [
            'action' => 'save', 'role' => 'student', 'class_id' => '',
            'last_name' => 'Переходный', 'first_name' => 'Ученик', 'middle_name' => '', 'email' => 'role.test@test.local',
            'csrf_token' => $c->csrfFrom($c->lastPage),
        ]]);
    $u = db_row('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 901');
    assert_same('teacher', $u['role_code'], 'переход в ученика без класса отклонён (та же операция)');

    cleanup('DELETE FROM users WHERE id = 901');
});

t('админ: нельзя удалить пользователя с оценками (правило 22)', function () {
    $c = admin_client();
    [$st, $page] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/users.php',
        ['body' => ['action' => 'delete', 'user_id' => 4, 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    $deleted = db_val('SELECT deleted_at FROM users WHERE id = 4');
    assert_same(null, $deleted, 'Смирнов с оценками не удалён');
});

t('админ: нельзя сменить пароль другого администратора (FR-PROFILE-3)', function () {
    cleanup('INSERT INTO users (id, role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (902, 3, NULL, "Третий", "Админ", "third.admin@test.local", "' . password_hash('OldPass1!', PASSWORD_DEFAULT) . '", NOW())');
    $c = admin_client();
    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/user_edit.php?id=902');
    assert_contains($page, 'Роль другого администратора изменить нельзя', 'форма блокирует роль');
    assert_not_contains($page, 'Задать новый пароль', 'форма смены пароля не показывается');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/user_edit.php?id=902',
        ['body' => ['action' => 'set_password', 'new_password' => 'Hacked123!', 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    $hash = db_val('SELECT password_hash FROM users WHERE id = 902');
    assert_true(password_verify('OldPass1!', $hash), 'пароль не изменился');
    cleanup('DELETE FROM users WHERE id = 902');
});

t('админ: перегенерация кода класса (FR-CLASS-8)', function () {
    $c = admin_client();
    $oldCode = db_val('SELECT invite_code FROM classes WHERE id = 1');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/classes.php',
        ['body' => ['action' => 'regenerate_code', 'class_id' => 1, 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    $newCode = db_val('SELECT invite_code FROM classes WHERE id = 1');
    assert_not_same($oldCode, $newCode, 'код сменился');
    // восстановление
    cleanup('UPDATE classes SET invite_code = ? WHERE id = 1', [$oldCode]);
    assert_same($oldCode, db_val('SELECT invite_code FROM classes WHERE id = 1'));
});

t('настройки: модуль уведомлений можно выключить (правило 34)', function () {
    $read = fn() => db_val('SELECT setting_value FROM settings WHERE setting_key = "notifications_enabled"');
    $c = admin_client();
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/settings.php',
        ['body' => ['academic_year' => '2026/2027',                     'registration_open' => '1', 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    // notifications_enabled не отмечен → выключен
    assert_same('0', $read(), 'без чекбокса модуль выключается');
    // колокольчик скрыт
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/index.php');
    assert_not_contains($page, 'notif-bell', 'колокольчик скрыт при выключенном модуле');
    // включаем обратно
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/settings.php',
        ['body' => ['academic_year' => '2026/2027',
                    'registration_open' => '1', 'notifications_enabled' => '1', 'csrf_token' => $c->csrfFrom($c->lastPage)]]);
    assert_same('1', $read());
});

t('настройки: страница отдаётся без мусора до <!DOCTYPE> (регрессия)', function () {
    $c = admin_client();
    [$st, $body] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/settings.php');
    assert_same(200, $st);
    assert_true(str_starts_with($body, '<!DOCTYPE html>'), 'до документа не должно быть лишнего вывода');
});

// ============================================================================
section('11. Технические (15.5): SQL-инъекции и XSS в основных формах');

t('SQL-инъекция через поиск пользователей не выполняется', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'admin@opora.local', 'password' => 'Admin123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php?q=' . urlencode("' OR '1'='1"));
    assert_same(200, $st, 'запрос не уронил страницу');
    assert_not_contains($page, 'Учитель@', 'инъекция не расширила выборку');
});

t('XSS в имени пользователя экранируется (15.5)', function () {
    cleanup('INSERT INTO users (id, role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (903, 1, 1, "<script>alert(1)</script>", "Xss", "xss.user@test.local", "x", NOW())');
    $c = admin_client();
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php');
    assert_not_contains($page, '<script>alert(1)</script>', 'скрипт не должен попасть в разметку');
    assert_contains($page, '&lt;script&gt;');
    cleanup('DELETE FROM users WHERE id = 903');
});

t('плашка уведомлений скрыта атрибутом hidden: CSS не перебивает его (7.7)', function () {
    // регрессия: .notif-panel { display: flex } перебивал [hidden] — плашка была видна всегда
    $c = new TestHttpClient();
    [$st, $css] = $c->request('GET', $GLOBALS['__BASE'] . '/assets/css/app.css');
    assert_same(200, $st);
    assert_contains($css, '.notif-panel[hidden] { display: none; }', 'правило hidden обязательно в CSS');
    $a = admin_client();
    [, $page] = $a->request('GET', $GLOBALS['__BASE'] . '/admin/index.php');
    assert_contains($page, 'id="notif-panel" hidden', 'панель отдаётся с hidden');
});

t('404 для несуществующей страницы урока', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/lesson.php?id=99999');
    assert_same(404, $st);
});

// ============================================================================
section('12. Регрессии исправленных багов (B/M/L)');

t('B1: заблокированный тест нельзя менять даже прямым POST', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=2');
    assert_same(200, $c->lastStatus);
    $csrf = $c->csrfFrom($page);

    $q8 = db_row('SELECT question_text, explanation FROM questions WHERE id = 8');
    $q9exists = db_val('SELECT id FROM questions WHERE id = 9');
    $opts9 = (int) db_val('SELECT COUNT(*) FROM answer_options WHERE question_id = 9');

    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=2', ['body' => [
        'action' => 'edit_question', 'question_id' => 8,
        'question_text' => 'Взломанный текст вопроса', 'explanation' => '',
        'options' => ['a', 'b', 'c', 'd'], 'correct' => '0',
        'csrf_token' => $csrf,
    ]]);
    assert_same(403, $st, 'правка вопроса заблокированного теста — 403');
    assert_same($q8['question_text'], db_val('SELECT question_text FROM questions WHERE id = 8'), 'текст вопроса не изменился');

    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=2', ['body' => [
        'action' => 'delete_question', 'question_id' => 9, 'csrf_token' => $csrf,
    ]]);
    assert_same(403, $st, 'удаление вопроса заблокированного теста — 403');
    assert_same((int) $q9exists, (int) db_val('SELECT id FROM questions WHERE id = 9'));
    assert_same($opts9, (int) db_val('SELECT COUNT(*) FROM answer_options WHERE question_id = 9'));

    // Разблокированный тест 4 (тот же автор) по-прежнему редактируется.
    [, $page4] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4');
    $csrf4 = $c->csrfFrom($page4);
    $q20 = db_row('SELECT * FROM questions WHERE id = 20');
    $opts20 = db_all('SELECT * FROM answer_options WHERE question_id = 20 ORDER BY sort_order');
    $correctIndex = 0;
    foreach ($opts20 as $i => $o) {
        if ((int) $o['is_correct'] === 1) {
            $correctIndex = $i;
        }
    }
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4', ['body' => [
        'action' => 'edit_question', 'question_id' => 20,
        'question_text' => 'Изменённый вопрос 20', 'explanation' => (string) $q20['explanation'],
        'options' => array_map(fn($o) => $o['option_text'], $opts20), 'correct' => (string) $correctIndex,
        'csrf_token' => $csrf4,
    ]]);
    assert_same(302, $st, 'правка разблокированного теста проходит');
    assert_same('Изменённый вопрос 20', db_val('SELECT question_text FROM questions WHERE id = 20'));
    cleanup('UPDATE questions SET question_text = ?, explanation = ? WHERE id = 20', [$q20['question_text'], $q20['explanation']]);
    foreach ($opts20 as $o) {
        cleanup('UPDATE answer_options SET option_text = ?, is_correct = ? WHERE id = ?', [$o['option_text'], (int) $o['is_correct'], (int) $o['id']]);
    }
});

t('B2: нельзя удалить вопрос чужого теста через question_id (IDOR)', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    // Раньше в suite по тесту 1 уже запускали попытку — он заблокирован. Для проверки
    // IDOR нужен редактируемый контейнер, поэтому снимаем блокировку на время теста.
    $lockedAt = db_val('SELECT locked_at FROM tests WHERE id = 1');
    cleanup('UPDATE tests SET locked_at = NULL WHERE id = 1');
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=1');
    assert_same(200, $c->lastStatus);
    $csrf = $c->csrfFrom($page);
    $before = (int) db_val('SELECT COUNT(*) FROM answer_options WHERE question_id = 20');

    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=1', ['body' => [
        'action' => 'delete_question', 'question_id' => 20, 'csrf_token' => $csrf,
    ]]);
    assert_same(302, $st);
    assert_same(1, (int) db_val('SELECT COUNT(*) FROM questions WHERE id = 20'), 'чужой вопрос остался');
    assert_same($before, (int) db_val('SELECT COUNT(*) FROM answer_options WHERE question_id = 20'), 'варианты чужого вопроса не тронуты');

    // Свой вопрос удаляется.
    cleanup('DELETE FROM answer_options WHERE question_id = 9995');
    cleanup('DELETE FROM questions WHERE id = 9995');
    cleanup("INSERT INTO questions (id, test_id, question_text, sort_order, created_at) VALUES (9995, 1, 'Временный вопрос', 99, NOW())");
    foreach ([9991, 9992, 9993, 9994] as $i => $oid) {
        cleanup('INSERT INTO answer_options (id, question_id, option_text, is_correct, sort_order) VALUES (?, 9995, ?, ?, ?)', [$oid, "Вариант $i", $i === 0 ? 1 : 0, $i + 1]);
    }
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=1', ['body' => [
        'action' => 'delete_question', 'question_id' => 9995, 'csrf_token' => $csrf,
    ]]);
    assert_same(302, $st);
    assert_same(0, (int) db_val('SELECT COUNT(*) FROM questions WHERE id = 9995'), 'свой вопрос удалён');
    cleanup('DELETE FROM answer_options WHERE question_id = 9995');
    cleanup('DELETE FROM questions WHERE id = 9995');
    cleanup('UPDATE tests SET locked_at = ? WHERE id = 1', [$lockedAt]);
});

t('B3: markdown-ссылки получают настоящий href, таблица с выравниванием работает', function () {
    $html = markdown_to_html('[Сайт](https://example.com/p?a=1&b=2) [Внутр](/lesson.php?id=2) [Якорь](#top) [XSS](javascript:alert(1))');
    assert_contains($html, '<a href="https://example.com/p?a=1&amp;b=2" target="_blank" rel="noopener noreferrer">Сайт</a>');
    assert_contains($html, '<a href="/lesson.php?id=2">Внутр</a>');
    assert_contains($html, '<a href="#top">Якорь</a>');
    assert_contains($html, '<a href="#">XSS</a>');

    $table = markdown_to_html("| A | B |\n|:---:|:---:|\n| 1 | 2 |");
    assert_contains($table, '<th>A</th>');
    assert_contains($table, '<td>1</td>');
    assert_not_contains($table, ':---:', 'строка выравнивания не должна рендериться как данные');
});

t('B4: урок без попытки теста не отмечается пройденным', function () {
    cleanup('DELETE FROM lesson_progress WHERE student_id = 4 AND lesson_id = 6');
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $dash] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    $csrf = $c->csrfFrom($dash);
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/progress.php', [
        'json' => ['lesson_id' => 6, 'complete' => true], 'headers' => ['X-CSRF-Token' => $csrf],
    ]);
    assert_same(409, $st, 'без попытки — 409');
    assert_contains($raw, 'Сначала завершите тест урока');
    assert_not_contains((string) db_val('SELECT status FROM lesson_progress WHERE student_id = 4 AND lesson_id = 6'), 'completed');

    cleanup('INSERT INTO test_attempts (test_id, student_id, status, started_at, finished_at, score, max_score, created_at)
             VALUES (7, 4, "finished", NOW(), NOW(), 1, 1, NOW())');
    $aid = (int) test_db()->lastInsertId();
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/progress.php', [
        'json' => ['lesson_id' => 6, 'complete' => true], 'headers' => ['X-CSRF-Token' => $csrf],
    ]);
    assert_same(200, $st, 'после завершённой попытки — 200');
    assert_same('completed', db_val('SELECT status FROM lesson_progress WHERE student_id = 4 AND lesson_id = 6'));
    cleanup('DELETE FROM test_attempts WHERE id = ?', [$aid]);
    cleanup('DELETE FROM lesson_progress WHERE student_id = 4 AND lesson_id = 6');
});

t('B5: result.php не показывает ответы незавершённой попытки', function () {
    cleanup('INSERT INTO test_attempts (test_id, student_id, status, started_at, created_at) VALUES (4, 4, "in_progress", NOW(), NOW())');
    $aid = (int) test_db()->lastInsertId();
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $body, $headers] = $c->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=' . $aid);
    assert_same(302, $st, 'незавершённая попытка редиректит на тест');
    assert_contains($headers, 'test.php?id=4');
    assert_not_contains($body, '✓ верно');
    cleanup('DELETE FROM test_attempts WHERE id = ?', [$aid]);
});

t('B6: уведомления хранят сырой текст, ссылка склеивается с base', function () {
    $oldEnabled = setting('notifications_enabled', '0');
    setting_set('notifications_enabled', '1');
    $oldTitle = db_val('SELECT title FROM tests WHERE id = 6');
    $oldGrade = db_row('SELECT * FROM grades WHERE student_id = 4 AND test_id = 6');
    cleanup('UPDATE tests SET title = ? WHERE id = 6', ["Файлы & папки: О'Нил"]);
    $teacher = db_row("SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = 2");
    [$ok] = grade_set($teacher, 4, 'test', 6, null, 5);
    assert_same(true, $ok);

    $n = db_row('SELECT * FROM notifications WHERE user_id = 4 AND entity_type = "test" AND entity_id = 6 ORDER BY id DESC LIMIT 1');
    assert_true($n !== null, 'уведомление об оценке создано');
    assert_contains($n['message'], '**5**', 'в БД хранится **5**, а не <strong>');
    assert_not_contains($n['message'], '<strong>');
    assert_not_contains($n['message'], '&amp;');
    assert_contains($n['message'], "Файлы & папки: О'Нил", 'амперсанд и апостроф хранятся как есть');

    // Ссылка существующего уведомления преподавателя: base + '/' + link.
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $dash] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/index.php');
    assert_true(preg_match('/base:\s*("[^"]*")/', $dash, $m) === 1, 'window.OPORA.base присутствует');
    $base = json_decode($m[1], true);
    $link = db_val('SELECT link FROM notifications WHERE user_id = 2 AND link LIKE "teacher/results.php%" LIMIT 1');
    assert_true((bool) $link, 'ссылка уведомления преподавателя есть');
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . $base . '/' . ltrim((string) $link, '/'));
    assert_same(200, $st, 'ссылка уведомления ведёт на существующую страницу');

    cleanup('DELETE FROM notifications WHERE user_id = 4 AND entity_type = "test" AND entity_id = 6');
    if ($oldGrade) {
        cleanup('UPDATE grades SET value = ?, comment = ?, teacher_id = ?, graded_at = ?, updated_at = ? WHERE id = ?',
            [$oldGrade['value'], $oldGrade['comment'], $oldGrade['teacher_id'], $oldGrade['graded_at'], $oldGrade['updated_at'], $oldGrade['id']]);
    } else {
        cleanup('DELETE FROM grades WHERE student_id = 4 AND test_id = 6');
    }
    cleanup('UPDATE tests SET title = ? WHERE id = 6', [$oldTitle]);
    setting_set('notifications_enabled', $oldEnabled);
    assert_true(is_file(OPORA_ROOT . '/database/migrations/2026-12-05-notifications-unescape.sql'), 'миграция уведомлений в репозитории');
});

t('M1: results.php открывает нужный тест по id версии и контрольный тест', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $control] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/results.php?test_id=8');
    assert_contains($control, 'Контрольный тест по теме');
    [, $v2] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/results.php?test_id=3');
    assert_contains($v2, 'Системное ПО', 'версия 3 открывает семейство теста 2');
});

t('M2: мягко удалённые пользователи исчезают из списка админки', function () {
    cleanup('DELETE FROM users WHERE id = 904');
    cleanup('INSERT INTO users (id, role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (904, 1, 1, "Удалённый", "Ученик", "deleted.user@test.local", "x", NOW())');
    $c = admin_client();
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/admin/users.php', ['body' => [
        'action' => 'delete', 'user_id' => 904, 'csrf_token' => $c->csrfFrom($c->lastPage),
    ]]);
    assert_same(302, $st);
    assert_true(db_val('SELECT deleted_at FROM users WHERE id = 904') !== null, 'мягкое удаление применилось');
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/users.php?q=' . urlencode('deleted.user@test.local'));
    assert_not_contains($page, 'Удалённый', 'удалённый пользователь не находится поиском');
    cleanup('DELETE FROM users WHERE id = 904');
});

t('M3: админ открывает и сохраняет материалы, учитель чужое — 403', function () {
    $a = admin_client();
    // Тест 1 в suite уже заблокирован, поэтому берём незаблокированный тест 4.
    [$st] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4');
    assert_same(200, $st, 'админ открывает редактирование теста');
    [$st] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/lesson_edit.php?id=1');
    assert_same(200, $st, 'админ открывает редактирование урока');
    [, $page] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4');
    assert_contains($page, 'class="nav-item is-active">Все материалы', 'подсветка админского меню');
    $title = db_val('SELECT title FROM tests WHERE id = 4');
    [$st] = $a->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4', ['body' => [
        'action' => 'save_test', 'title' => $title, 'description' => '', 'csrf_token' => $a->csrfFrom($a->lastPage),
    ]]);
    assert_same(302, $st, 'админ может сохранить тест');
    assert_same($title, db_val('SELECT title FROM tests WHERE id = 4'));

    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4', ['body' => [
        'action' => 'edit_question', 'question_id' => 20, 'question_text' => 'Чужой вопрос', 'explanation' => '',
        'options' => ['a', 'b', 'c', 'd'], 'correct' => '0', 'csrf_token' => $c->csrfFrom($page),
    ]]);
    assert_same(403, $st, 'учитель не может править чужой тест');
});

t('M4: grace-период принимает ответы после дедлайна, дальше — expired', function () {
    cleanup('UPDATE tests SET is_current = 0, is_published = 0 WHERE id = 9998');
    cleanup('DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE test_id = 9998)');
    cleanup('DELETE FROM test_attempts WHERE test_id = 9998');
    cleanup('DELETE FROM answer_options WHERE question_id = 9997');
    cleanup('DELETE FROM questions WHERE test_id = 9998');
    cleanup('DELETE FROM tests WHERE id = 9998');
    cleanup('DELETE FROM lesson_progress WHERE lesson_id = 9998');
    cleanup('DELETE FROM lessons WHERE id = 9998');
    // self_control требует lesson_id, а generated current_lesson_id уникален —
    // создаём отдельный урок, чтобы не конфликтовать с seed-тестами.
    cleanup('INSERT INTO lessons (id, topic_id, title, content_md, sort_order, created_by, is_published, created_at)
             VALUES (9998, 1, "Урок для теста грейса", "", 99, 2, 1, NOW())');
    cleanup('INSERT INTO tests (id, topic_id, lesson_id, kind, version, is_current, title, created_by, is_published, time_limit_minutes, created_at)
             VALUES (9998, 1, 9998, "self_control", 1, 1, "Тест-грейс", 2, 1, 60, NOW())');
    cleanup('INSERT INTO questions (id, test_id, question_text, sort_order, created_at) VALUES (9997, 9998, "Вопрос?", 1, NOW())');
    cleanup('INSERT INTO answer_options (id, question_id, option_text, is_correct, sort_order) VALUES (9997, 9997, "Верно", 1, 1), (9996, 9997, "Неверно", 0, 2)');

    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    $csrf = $c->csrfFrom($lp);

    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/test_start.php', ['json' => ['test_id' => 9998], 'headers' => ['X-CSRF-Token' => $csrf]]);
    $start = json_decode($raw, true);
    assert_same(true, $start['ok'], 'старт: ' . $raw);
    assert_true(array_key_exists('seconds_left', $start), 'test_start возвращает seconds_left');
    $aid1 = (int) $start['attempt_id'];
    cleanup('UPDATE test_attempts SET deadline_at = DATE_SUB(NOW(), INTERVAL 5 SECOND) WHERE id = ?', [$aid1]);
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/test_submit.php', [
        'json' => ['attempt_id' => $aid1, 'answers' => ['9997' => 9997]], 'headers' => ['X-CSRF-Token' => $csrf],
    ]);
    $res = json_decode($raw, true);
    assert_same(200, $st, 'через 5 с после дедлайна ответы приняты');
    assert_same(true, $res['ok'], $raw);

    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/test_start.php', ['json' => ['test_id' => 9998], 'headers' => ['X-CSRF-Token' => $csrf]]);
    $start2 = json_decode($raw, true);
    $aid2 = (int) $start2['attempt_id'];
    cleanup('UPDATE test_attempts SET deadline_at = DATE_SUB(NOW(), INTERVAL 60 SECOND) WHERE id = ?', [$aid2]);
    [$st, $raw] = $c->request('POST', $GLOBALS['__BASE'] . '/api/test_submit.php', [
        'json' => ['attempt_id' => $aid2, 'answers' => ['9997' => 9997]], 'headers' => ['X-CSRF-Token' => $csrf],
    ]);
    $res = json_decode($raw, true);
    assert_same(409, $st, 'через 60 с — expired');
    assert_same(true, $res['expired']);

    cleanup('DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE test_id = 9998)');
    cleanup('DELETE FROM test_attempts WHERE test_id = 9998');
    cleanup('DELETE FROM answer_options WHERE question_id = 9997');
    cleanup('DELETE FROM questions WHERE test_id = 9998');
    cleanup('DELETE FROM tests WHERE id = 9998');
    cleanup('DELETE FROM lesson_progress WHERE lesson_id = 9998');
    cleanup('DELETE FROM lessons WHERE id = 9998');
    cleanup('DELETE FROM notifications WHERE type = "test_completed" AND message LIKE "%Тест-грейс%"');
});

t('M5: лимит успешных регистраций с одного IP (30/час)', function () {
    $_SERVER['REMOTE_ADDR'] = '203.0.113.77';
    $ip = '203.0.113.77';
    $maxNotif = (int) db_val('SELECT COALESCE(MAX(id), 0) FROM notifications');
    cleanup('DELETE FROM registration_attempts WHERE ip_address = ?', [$ip]);

    // 29 успешных регистраций порог не заполняют — 30-я проходит.
    for ($i = 0; $i < 29; $i++) {
        cleanup('INSERT INTO registration_attempts (ip_address, invite_code, attempted_at, success) VALUES (?, "K7M2Q9XR", NOW(), 1)', [$ip]);
    }
    $email = uniq_email('ratelimit');
    [$ok, $res] = register_student([
        'last_name' => 'Лимит', 'first_name' => 'Проверка', 'email' => $email,
        'password' => 'Student123!', 'password_confirm' => 'Student123!', 'invite_code' => 'K7M2Q9XR',
    ]);
    assert_same(true, $ok, '30-я регистрация проходит: ' . (is_array($res) ? json_encode($res, JSON_UNESCAPED_UNICODE) : ''));
    $uid = (int) db_val('SELECT id FROM users WHERE email = ?', [$email]);

    // Теперь лимит исчерпан: 31-я регистрация отклоняется.
    cleanup('INSERT INTO registration_attempts (ip_address, invite_code, attempted_at, success) VALUES (?, "K7M2Q9XR", NOW(), 1)', [$ip]);
    [$ok, $errors] = register_student([
        'last_name' => 'Лимит', 'first_name' => 'Второй', 'email' => uniq_email('ratelimit'),
        'password' => 'Student123!', 'password_confirm' => 'Student123!', 'invite_code' => 'K7M2Q9XR',
    ]);
    assert_same(false, $ok, 'регистрация сверх лимита отклонена');
    assert_contains($errors['invite_code'] ?? '', 'Слишком много регистраций');

    cleanup('DELETE FROM notifications WHERE id > ?', [$maxNotif]);
    cleanup('DELETE FROM users WHERE id = ?', [$uid]);
    cleanup('DELETE FROM registration_attempts WHERE ip_address = ?', [$ip]);
    unset($_SERVER['REMOTE_ADDR']);
});

t('M6: пароль не возвращается в HTML при ошибке валидации', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/register.php');
    $marker = 'SecretPass123!';
    [$st, $body] = $c->request('POST', $GLOBALS['__BASE'] . '/register.php', ['body' => [
        'last_name' => 'Иванов', 'first_name' => 'Тест', 'middle_name' => '',
        'email' => 'not-an-email', 'invite_code' => 'K7M2Q9XR',
        'password' => $marker, 'password_confirm' => $marker, 'csrf_token' => $c->csrfFrom($lp),
    ]]);
    assert_same(200, $st);
    assert_contains($body, 'Некорректный email');
    assert_not_contains($body, $marker, 'пароль не попал в разметку');
});

t('M7: массивы в POST и JSON не вызывают HTTP 500', function () {
    $c = new TestHttpClient();
    [, $rp] = $c->request('GET', $GLOBALS['__BASE'] . '/register.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/register.php', ['body' => [
        'last_name' => ['x'], 'first_name' => 'Тест', 'email' => 'arr@test.local',
        'invite_code' => 'K7M2Q9XR', 'password' => 'Student123!', 'password_confirm' => 'Student123!',
        'csrf_token' => $c->csrfFrom($rp),
    ]]);
    assert_same(200, $st, 'last_name[]=x — обычная ошибка, не 500');

    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => [
        'email' => 'student@opora.local', 'password' => ['x'], 'csrf_token' => $c->csrfFrom($lp),
    ]]);
    assert_same(200, $st, 'password[]=x — обычная ошибка, не 500');

    $t = new TestHttpClient();
    [, $tlp] = $t->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $t->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $t->csrfFrom($tlp)]]);
    $tcsrf = $t->csrfFrom($tlp);
    [$st] = $t->request('POST', $GLOBALS['__BASE'] . '/api/grade.php', ['json' => [
        'student_id' => 999999, 'scope' => 'test', 'test_id' => 1, 'value' => 5, 'comment' => [1],
    ], 'headers' => ['X-CSRF-Token' => $tcsrf]]);
    assert_same(422, $st, 'comment-массив — 422, не 500');

    $s = new TestHttpClient();
    [, $slp] = $s->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $s->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $s->csrfFrom($slp)]]);
    [$st] = $s->request('POST', $GLOBALS['__BASE'] . '/api/test_submit.php', ['json' => [
        'attempt_id' => 0, 'answers' => 'x',
    ], 'headers' => ['X-CSRF-Token' => $s->csrfFrom($slp)]]);
    assert_same(404, $st, 'answers-строка — 404, не 500');

    [, $te] = $t->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4');
    [$st, $body] = $t->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=4', ['body' => [
        'action' => 'add_question', 'question_text' => 'Тест массивов', 'explanation' => '',
        'options' => [['x'], ['y'], ['z'], ['w']], 'correct' => '0',
        'csrf_token' => $t->csrfFrom($te),
    ]]);
    assert_same(200, $st, 'options[][] — ошибка валидации, не 500');
});

t('M8: base_url без двойного слэша', function () {
    assert_same('/public', base_url());
    assert_same('/public/login.php', url('login.php'));
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $dash] = $c->request('GET', $GLOBALS['__BASE'] . '/dashboard.php');
    assert_contains($dash, 'base: ""', 'window.OPORA.base без хвостового слэша под php -S');
});

t('M9: notifications_read без id — 422, явные all/id работают', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'student@opora.local', 'password' => 'Student123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    $csrf = $c->csrfFrom($lp);
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/api/notifications_read.php', ['json' => new stdClass(), 'headers' => ['X-CSRF-Token' => $csrf]]);
    assert_same(422, $st, 'пустое тело — 422');
    assert_same(0, (int) db_val('SELECT is_read FROM notifications WHERE id = 3'), 'непрочитанное осталось непрочитанным');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/api/notifications_read.php', ['json' => ['id' => 1], 'headers' => ['X-CSRF-Token' => $csrf]]);
    assert_same(200, $st);
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/api/notifications_read.php', ['json' => ['all' => true], 'headers' => ['X-CSRF-Token' => $csrf]]);
    assert_same(200, $st);
    cleanup('UPDATE notifications SET is_read = 0 WHERE id IN (3, 4)');
});

t('L3: форма пользователя открывается, список преподавателей не пуст', function () {
    $c = admin_client();
    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/admin/user_edit.php');
    assert_same(200, $st);
    // тот же запрос, что в user_edit.php: прежнее deleted_at = 0 всегда давало пусто
    $teacher = (string) db_val("SELECT u.last_name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL ORDER BY u.last_name LIMIT 1");
    assert_true($teacher !== '', 'в seed есть преподаватель');
});

// ============================================================================
section('12b. Регрессии обратной связи: удаление урока, «зафиксирован» вместо «заблокирован», 403 админа, журнал');

t('R1: удаление урока — автором мягко, чужим преподавателем и без CSRF — нет', function () {
    cleanup('DELETE FROM lessons WHERE id = 9996');
    cleanup('INSERT INTO lessons (id, topic_id, title, summary, content_md, estimated_minutes, sort_order, created_by, is_published, created_at)
             VALUES (9996, 1, "Временный урок удаления", NULL, "Текст урока", 15, 99, 2, 1, NOW())');

    // Чужой преподаватель не может удалить чужой урок
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/lessons.php');
    $csrf = $c->csrfFrom($page);
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/lessons.php', ['body' => [
        'action' => 'delete_lesson', 'lesson_id' => 9996, 'csrf_token' => $csrf,
    ]]);
    assert_same(403, $st, 'чужой учитель не может удалить урок');
    assert_same(null, db_val('SELECT deleted_at FROM lessons WHERE id = 9996'), 'урок не удалён');

    // Автор без CSRF отклоняется
    $a = new TestHttpClient();
    [, $alp] = $a->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $a->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $a->csrfFrom($alp)]]);
    [$st] = $a->request('POST', $GLOBALS['__BASE'] . '/teacher/lessons.php', ['body' => [
        'action' => 'delete_lesson', 'lesson_id' => 9996,
    ]]);
    assert_same(403, $st, 'без CSRF удаление отклоняется');
    assert_same(null, db_val('SELECT deleted_at FROM lessons WHERE id = 9996'));

    // Автор с CSRF — мягкое удаление, урок исчезает из списка
    [$st] = $a->request('POST', $GLOBALS['__BASE'] . '/teacher/lessons.php', ['body' => [
        'action' => 'delete_lesson', 'lesson_id' => 9996, 'csrf_token' => $a->csrfFrom($alp),
    ]]);
    assert_same(302, $st, 'автор удаляет урок (PRG-редирект)');
    assert_true(db_val('SELECT deleted_at FROM lessons WHERE id = 9996') !== null, 'мягкое удаление применилось');
    // Первый GET после редиректа показывает flash с названием урока — читаем его,
    // затем проверяем уже чистый список.
    $a->request('GET', $GLOBALS['__BASE'] . '/teacher/lessons.php');
    [, $listPage] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/lessons.php');
    assert_not_contains($listPage, 'Временный урок удаления', 'урок исчез из списка преподавателя');

    // Админ удаляет чужой (не свой) урок
    cleanup('UPDATE lessons SET deleted_at = NULL WHERE id = 9996');
    $adm = admin_client();
    [$st] = $adm->request('POST', $GLOBALS['__BASE'] . '/teacher/lessons.php', ['body' => [
        'action' => 'delete_lesson', 'lesson_id' => 9996, 'csrf_token' => $adm->csrfFrom($adm->lastPage),
    ]]);
    assert_same(302, $st, 'админ может удалить любой урок');
    assert_true(db_val('SELECT deleted_at FROM lessons WHERE id = 9996') !== null, 'админское удаление применилось');

    cleanup('DELETE FROM lessons WHERE id = 9996');
});

t('R2: «Вопросы зафиксированы» вместо «Заблокирован», доступность подчёркнута', function () {
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);

    // test 2 зафиксирован фикстурой (locked_at заполнен) — страница теста
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=2');
    assert_contains($page, 'Вопросы зафиксированы', 'нейтральный бейдж на странице теста');
    assert_contains($page, 'остаётся доступным', 'сообщение объясняет, что ученикам тест доступен');
    assert_not_contains($page, 'Заблокирован', 'старой пугающей формулировки нет');

    // Список тестов: бейджа «Вопросы зафиксированы» больше нет (R6), статус публикации остался
    [, $list] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/tests.php');
    assert_not_contains($list, 'Заблокирован');
    assert_not_contains($list, 'Вопросы зафиксированы', 'бейдж снят из списка (R6)');

    // «Все материалы» админа
    $adm = admin_client();
    [, $mat] = $adm->request('GET', $GLOBALS['__BASE'] . '/admin/materials.php');
    assert_not_contains($mat, 'Заблокирован');
    assert_not_contains($mat, 'Вопросы зафиксированы', 'бейдж снят из материалов админа (R6)');
});

t('R3: админ открывает разделы преподавателя и чужие попытки без 403', function () {
    $a = admin_client();
    foreach ([
        '/teacher/index.php', '/teacher/lessons.php', '/teacher/tests.php',
        '/teacher/results.php', '/teacher/class.php', '/teacher/assignments.php',
    ] as $path) {
        [$st] = $a->request('GET', $GLOBALS['__BASE'] . $path);
        assert_same(200, $st, "$path должен открываться админу");
    }

    // Журнал любого класса (10 Б ведёт другой преподаватель)
    [$st] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/class.php?class_id=2');
    assert_same(200, $st, 'журнал чужого класса доступен админу');

    // questions.php — редирект на редактор, но не 403
    [$st] = $a->request('GET', $GLOBALS['__BASE'] . '/teacher/questions.php?test_id=1');
    assert_same(302, $st, 'questions.php редиректит, а не 403');

    // Результат чужой попытки (Волкова, попытка id 2): админ видит
    [$st] = $a->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=2');
    assert_same(200, $st, 'админ открывает попытку ученика');

    // Преподаватель чужого класса попытку не видит
    $t = new TestHttpClient();
    [, $tlp] = $t->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $t->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $t->csrfFrom($tlp)]]);
    [$st] = $t->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=2');
    assert_same(404, $st, 'преподаватель чужого класса попытку не видит');

    // Преподаватель своего класса видит
    $c = new TestHttpClient();
    [, $clp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($clp)]]);
    [$st] = $c->request('GET', $GLOBALS['__BASE'] . '/result.php?attempt_id=2');
    assert_same(200, $st, 'преподаватель класса видит попытку своего ученика');
});

t('R4: grades.js сбрасывает несохранённые изменения ДО перезагрузки страницы', function () {
    $c = new TestHttpClient();
    [$st, $js] = $c->request('GET', $GLOBALS['__BASE'] . '/assets/js/grades.js');
    assert_same(200, $st);
    $clear = strpos($js, 'pending.clear()');
    $reload = strpos($js, 'window.location.reload()');
    assert_true($clear !== false, 'pending.clear() присутствует в grades.js');
    assert_true($reload !== false, 'window.location.reload() присутствует');
    assert_true($clear < $reload, 'очистка выполняется ДО reload: диалог «Остаться на странице?» не появится');
});

t('R5: панель скрывается после сохранения, зелёный toast живёт 5 секунд', function () {
    $c = new TestHttpClient();
    [$st, $js] = $c->request('GET', $GLOBALS['__BASE'] . '/assets/js/grades.js');
    assert_same(200, $st);
    assert_contains($js, 'toast-success', 'toast использует зелёный стиль проекта');
    assert_contains($js, 'Все данные сохранены', 'текст подтверждения присутствует');
    assert_contains($js, '5000', 'toast исчезает через 5 секунд');
    assert_contains($js, 'sessionStorage', 'toast переживает перезагрузку страницы');
    assert_contains($js, 'scrollTo(0, 0)', 'страница поднимается к сообщению сверху');

    // Панель скрывается ДО перезагрузки; инвариант R4 не нарушен
    $clear = strpos($js, 'pending.clear()');
    $reload = strpos($js, 'window.location.reload()');
    assert_true($clear !== false && $reload !== false && $clear < $reload,
        'R4 не сломан: pending.clear() выполняется до reload');
    assert_true(strpos(substr($js, $clear, $reload - $clear), 'refreshActions') !== false,
        'панель скрывается (refreshActions) между clear и reload');

    // CSS-фикс: атрибут hidden действительно скрывает панель
    [$st, $css] = $c->request('GET', $GLOBALS['__BASE'] . '/assets/css/app.css');
    assert_same(200, $st);
    assert_contains($css, '.grade-actions[hidden]', 'селектор hidden починен');
    assert_not_contains($css, 'grade-actionsidden', 'битой опечатки больше нет');
});

t('R6: удаление теста — автор мягко удаляет семейство, чужой преподаватель и без CSRF — нет', function () {
    // Чистим возможные остатки прошлого прогона в порядке FK.
    cleanup('DELETE FROM grades WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM test_attempts WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM questions WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM tests WHERE id = 9995');
    cleanup('DELETE FROM tests WHERE id = 9994');
    cleanup("INSERT INTO tests (id, topic_id, lesson_id, kind, version, family_id, is_current, title, description, created_by, is_published, created_at)
             VALUES (9994, 1, 2, 'self_control', 10, NULL, 0, 'Временный тест удаления', NULL, 2, 1, NOW())");
    cleanup("INSERT INTO tests (id, topic_id, lesson_id, kind, version, family_id, is_current, title, description, created_by, is_published, created_at)
             VALUES (9995, 1, 2, 'self_control', 11, 9994, 0, 'Временный тест удаления', NULL, 2, 1, NOW())");
    // история, которая должна пережить удаление
    cleanup("INSERT INTO test_attempts (student_id, test_id, status, score, max_score, started_at, finished_at, created_at)
             VALUES (4, 9995, 'finished', 2, 2, NOW(), NOW(), NOW())");
    cleanup("INSERT INTO grades (student_id, test_id, scope, teacher_id, value, graded_at, created_at)
             VALUES (4, 9994, 'test', 2, 5, NOW(), NOW())");

    $attemptsBefore = (int) db_val('SELECT COUNT(*) FROM test_attempts WHERE test_id IN (9994, 9995)');
    $gradesBefore = (int) db_val('SELECT COUNT(*) FROM grades WHERE test_id = 9994');

    // Чужой преподаватель не может удалить (автор — user 2, логинимся teacher2@opora.local)
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/tests.php');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => 9995, 'csrf_token' => $c->csrfFrom($page),
    ]]);
    assert_same(403, $st, 'чужой учитель не может удалить тест');
    assert_same(null, db_val('SELECT deleted_at FROM tests WHERE id = 9994'));

    // Автор без CSRF отклоняется
    $a = new TestHttpClient();
    [, $alp] = $a->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $a->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $a->csrfFrom($alp)]]);
    [$st] = $a->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => 9995,
    ]]);
    assert_same(403, $st, 'без CSRF удаление отклоняется');

    // Автор (id 2) удаляет — передаём ВЕРСИЮ (9995): семейство удалится целиком
    [$st] = $a->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => 9995, 'csrf_token' => $a->csrfFrom($alp),
    ]]);
    assert_same(302, $st, 'автор удаляет семейство (PRG-редирект)');
    assert_true(db_val('SELECT deleted_at FROM tests WHERE id = 9994') !== null, 'корень удалён мягко');
    assert_true(db_val('SELECT deleted_at FROM tests WHERE id = 9995') !== null, 'версия 2 удалена мягко');
    assert_same((int) db_val('SELECT COUNT(*) FROM test_attempts WHERE test_id IN (9994, 9995)'), $attemptsBefore, 'попытки сохранены');
    assert_same((int) db_val('SELECT COUNT(*) FROM grades WHERE test_id = 9994'), $gradesBefore, 'оценки сохранены');

    // Восстановим и удалил админ
    cleanup('UPDATE tests SET deleted_at = NULL WHERE id IN (9994, 9995)');
    $adm = admin_client();
    [$st] = $adm->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => 9994, 'csrf_token' => $adm->csrfFrom($adm->lastPage),
    ]]);
    assert_same(302, $st, 'админ удаляет любой тест');
    assert_true(db_val('SELECT deleted_at FROM tests WHERE id = 9994') !== null);

    cleanup('DELETE FROM grades WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM test_attempts WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM questions WHERE test_id IN (9994, 9995)');
    cleanup('DELETE FROM tests WHERE id = 9995');
    cleanup('DELETE FROM tests WHERE id = 9994');
});

t('R6: удалённый тест исчезает из списков и редактора, история в БД сохранена', function () {
    // используем seed-семейство 2/3 (v1+v2), удаляет админ, затем восстанавливаем
    $adm = admin_client();
    [$st] = $adm->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => 2, 'csrf_token' => $adm->csrfFrom($adm->lastPage),
    ]]);
    assert_same(302, $st);

    $adm->request('GET', $GLOBALS['__BASE'] . '/admin/materials.php'); // первый GET гасит flash
    [, $mat] = $adm->request('GET', $GLOBALS['__BASE'] . '/admin/materials.php');
    assert_not_contains($mat, 'Тест по уроку 2: Системное ПО и драйверы', 'удалённое семейство исчезло из материалов');
    [$st] = $adm->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=2');
    assert_same(404, $st, 'редактор удалённого теста отдаёт 404');

    // восстановить seed
    cleanup('UPDATE tests SET deleted_at = NULL, is_published = 1 WHERE id = 3');
    cleanup('UPDATE tests SET deleted_at = NULL, is_published = 0 WHERE id = 2');
});

// R7: создание теста и подтверждение удаления урока
function r7_cleanup_tests(string $titleLike = 'R7 %'): void
{
    cleanup('DELETE FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id IN (SELECT id FROM tests WHERE title LIKE ?))', [$titleLike]);
    cleanup('DELETE FROM questions WHERE test_id IN (SELECT id FROM tests WHERE title LIKE ?)', [$titleLike]);
    cleanup('DELETE FROM tests WHERE title LIKE ?', [$titleLike]);
}

t('R7: создание теста для урока с существующими/удалёнными тестами — версия MAX+1, не 500', function () {
    r7_cleanup_tests();

    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [$st, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php');
    assert_same(200, $st);
    $csrf = $c->csrfFrom($page);

    $before = (int) db_val('SELECT COALESCE(MAX(version), 0) FROM tests WHERE lesson_id = 2 AND kind = "self_control"');

    // 1. урок 2 уже имеет seed v1 и v2 — раньше здесь был duplicate key → 500
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php', ['body' => [
        'action' => 'save_test', 'title' => 'R7 Дополнительный тест урока 2', 'description' => '',
        'lesson_id' => 2, 'csrf_token' => $csrf,
    ]]);
    assert_same(302, $st, 'создание теста на занятом уроке не падает');

    $created = db_row('SELECT * FROM tests WHERE title = ? AND created_by = 2 ORDER BY id DESC LIMIT 1', ['R7 Дополнительный тест урока 2']);
    assert_true($created !== null, 'тест создан');
    assert_same($before + 1, (int) $created['version'], 'версия MAX+1 по уроку');
    assert_same(null, $created['family_id'], 'новое семейство');
    assert_same(0, (int) $created['is_current'], 'черновик не текущий');

    // 2. удаляем (R6) и создаём заново — мягко удалённая строка держит ключ
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/tests.php', ['body' => [
        'action' => 'delete_test', 'test_id' => (int) $created['id'], 'csrf_token' => $csrf,
    ]]);
    assert_same(302, $st, 'созданный тест удаляется');
    assert_true(db_val('SELECT deleted_at FROM tests WHERE id = ?', [(int) $created['id']]) !== null);

    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php', ['body' => [
        'action' => 'save_test', 'title' => 'R7 Дополнительный тест урока 2 (2)', 'description' => '',
        'lesson_id' => 2, 'csrf_token' => $csrf,
    ]]);
    assert_same(302, $st, 'повторное создание после удаления не падает');
    $recreated = db_row('SELECT * FROM tests WHERE title = ? AND created_by = 2 ORDER BY id DESC LIMIT 1', ['R7 Дополнительный тест урока 2 (2)']);
    assert_same($before + 2, (int) $recreated['version'], 'удалённая строка продолжает занимать версию');

    // 3. без урока — валидация вместо CHECK-нарушения и 500
    [$st, $page] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php', ['body' => [
        'action' => 'save_test', 'title' => 'R7 Без урока', 'description' => '', 'csrf_token' => $csrf,
    ]]);
    assert_same(200, $st, 'ошибка валидации возвращает страницу, а не 500');
    assert_contains($page, 'Выберите урок', 'подсказка о выборе урока');

    r7_cleanup_tests();
});

t('R7: «Создать новую версию» учитывает версии ДРУГИХ семейств того же урока', function () {
    r7_cleanup_tests();
    cleanup('DELETE FROM tests WHERE title = ?', ['R7 черновик-заглушка']);

    // На уроке 2 поднимаем чужое семейство с версией выше seed (1,2) — своё семейство ниже.
    $draftVersion = (int) db_val('SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE lesson_id = 2 AND kind = "self_control"');
    dbq(
        "INSERT INTO tests (topic_id, lesson_id, kind, version, family_id, is_current, title, description, created_by, is_published, created_at)
         VALUES (1, 2, 'self_control', ?, NULL, 0, 'R7 черновик-заглушка', NULL, 2, 0, NOW())",
        [$draftVersion]
    );
    $draftId = (int) db()->lastInsertId();

    // Автор seed-семейства (teacher2) создаёт новую версию теста 3 (family 2).
    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher2@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=3');
    [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=3', ['body' => [
        'action' => 'new_version', 'csrf_token' => $c->csrfFrom($page),
    ]]);
    assert_same(302, $st, 'новая версия создана без коллизии');

    $new = db_row('SELECT * FROM tests WHERE family_id = 2 AND id NOT IN (2, 3) ORDER BY id DESC LIMIT 1');
    assert_true($new !== null, 'новая версия семейства появилась');
    assert_same($draftVersion + 1, (int) $new['version'], 'версия считается по уроку, а не по семейству');

    cleanup('DELETE FROM answer_options WHERE question_id IN (SELECT id FROM questions WHERE test_id = ?)', [(int) $new['id']]);
    cleanup('DELETE FROM questions WHERE test_id = ?', [(int) $new['id']]);
    cleanup('DELETE FROM tests WHERE id = ?', [(int) $new['id']]);
    cleanup('DELETE FROM tests WHERE id = ?', [$draftId]);
});

t('R7: подтверждение удаления — своя модалка вместо window.confirm, у форм удаления уроков есть action', function () {
    $c = new TestHttpClient();
    [$st, $js] = $c->request('GET', $GLOBALS['__BASE'] . '/assets/js/app.js');
    assert_same(200, $st);
    assert_contains($js, 'confirm-modal', 'app.js открывает собственную модалку');
    assert_contains($js, 'form[data-confirm]', 'подтверждение навешано делегированием');
    assert_contains($js, 'pendingConfirmForm', 'форма отправляется из модалки');
    assert_not_contains($js, 'window.confirm', 'системный confirm не используется');

    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => ['email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp)]]);
    [, $page] = $c->request('GET', $GLOBALS['__BASE'] . '/teacher/lessons.php');
    assert_contains($page, 'id="confirm-modal"', 'модалка подтверждения есть в каркасе');
    assert_contains($page, 'name="action" value="delete_lesson"', 'формы удаления урока на месте');
    preg_match_all('#<form[^>]*action="[^"]*teacher/lessons\.php"[^>]*>#', $page, $m);
    preg_match_all('#name="action" value="delete_lesson"#', $page, $d);
    assert_true(count($m[0]) >= count($d[0]), 'у форм удаления урока есть action');
});


t('R9: тест публикуется с любым количеством вопросов — без 5–7 и без ровно 20', function () {
    cleanup('DELETE FROM questions WHERE test_id IN (SELECT id FROM tests WHERE title LIKE "R9 временный тест%")');
    cleanup('DELETE FROM tests WHERE title LIKE "R9 временный тест%"');

    $c = new TestHttpClient();
    [, $lp] = $c->request('GET', $GLOBALS['__BASE'] . '/login.php');
    $c->request('POST', $GLOBALS['__BASE'] . '/login.php', ['body' => [
        'email' => 'teacher@opora.local', 'password' => 'Teacher123!', 'csrf_token' => $c->csrfFrom($lp),
    ]]);
    $csrf = $c->csrfFrom($lp);

    // self_control: меньше 5 и больше 7; control: не 20
    $cases = [
        ['self_control', 3, 1, 4],
        ['self_control', 3, 8, 4],
        ['control', null, 3, 8],
    ];
    foreach ($cases as $i => [$kind, $lessonId, $count, $restoreId]) {
        if ($kind === 'control') {
            $version = (int) db_val('SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE kind = "control" AND topic_id = 1');
        } else {
            $version = (int) db_val('SELECT COALESCE(MAX(version), 0) + 1 FROM tests WHERE kind = "self_control" AND lesson_id = ?', [$lessonId]);
        }
        $title = 'R9 временный тест ' . ($i + 1);
        cleanup(
            'INSERT INTO tests (topic_id, lesson_id, kind, version, family_id, is_current, title, description, created_by, is_published, created_at)
             VALUES (1, ?, ?, ?, NULL, 0, ?, NULL, 2, 0, NOW())',
            [$lessonId, $kind, $version, $title]
        );
        $testId = (int) db_val('SELECT id FROM tests WHERE title = ? ORDER BY id DESC LIMIT 1', [$title]);
        for ($q = 0; $q < $count; $q++) {
            cleanup('INSERT INTO questions (test_id, question_text, sort_order, created_at) VALUES (?, ?, ?, NOW())',
                [$testId, 'Вопрос ' . ($q + 1), $q + 1]);
        }

        [$st] = $c->request('POST', $GLOBALS['__BASE'] . '/teacher/test_edit.php?id=' . $testId, ['body' => [
            'action' => 'publish', 'csrf_token' => $csrf,
        ]]);
        assert_same(302, $st, "$kind: публикация с $count вопросами не блокируется");
        assert_same(1, (int) db_val('SELECT is_published FROM tests WHERE id = ?', [$testId]), "$kind: тест опубликован ($count вопросов)");

        cleanup('DELETE FROM questions WHERE test_id = ?', [$testId]);
        cleanup('DELETE FROM tests WHERE id = ?', [$testId]);
        cleanup('UPDATE tests SET is_current = 1, is_published = 1 WHERE id = ?', [$restoreId]);
    }
});

// ============================================================================
section('13. Очистка после suite: фикстуры seed как после импорта');

t('тестовые пользователи и попытки удалены, seed-состояние восстановлено', function () {
    // попытки и ответы, созданные HTTP- и интеграционными тестами
    $v = $GLOBALS['VOLKOVA'];
    cleanup('DELETE FROM attempt_answers WHERE attempt_id IN (SELECT id FROM test_attempts WHERE test_id = 3 AND student_id IN (?, ?))', [$GLOBALS['SMIRNOV'], $v]);
    cleanup('DELETE FROM test_attempts WHERE test_id = 3 AND student_id IN (?, ?)', [$GLOBALS['SMIRNOV'], $v]);
    cleanup('DELETE FROM lesson_progress WHERE student_id = ? AND lesson_id = 2', [$v]);
    cleanup('DELETE FROM lesson_progress WHERE student_id = 4 AND lesson_id = 3 AND started_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
    cleanup('UPDATE lesson_progress SET status = "in_progress", completed_at = NULL WHERE student_id = 4 AND lesson_id = 3');
    // остатки тестовых уведомлений demo-аккаунтов (реальных пользователей не трогаем)
    cleanup('DELETE FROM notifications WHERE user_id <= 53 AND id > 10');
    // контрольные таблицы лимитов — пустые после очисток выше
    cleanup('DELETE FROM login_attempts WHERE email LIKE "%test.opora.local%"');
    cleanup('DELETE FROM registration_attempts WHERE ip_address LIKE "198.51.100.%" OR ip_address LIKE "203.0.113.%"');
    // оценка за тему из интеграционного теста удалена в самом тесте — проверим
    assert_same(0, (int) db_val('SELECT COUNT(*) FROM grades WHERE student_id = 4 AND topic_id = 1'));
    // фикстура оценки Смирнова на месте
    assert_same(5, (int) db_val('SELECT value FROM grades WHERE student_id = 4 AND test_id = 1'));
    // тест 2 (v1) остаётся заблокированным, тест 3 (v2) актуальным
    assert_same(0, (int) db_val('SELECT is_current FROM tests WHERE id = 2'));
    assert_same(1, (int) db_val('SELECT is_current FROM tests WHERE id = 3'));
    // Смирнов остаётся активным, Орлов заблокированным
    assert_same(0, (int) db_val('SELECT is_blocked FROM users WHERE id = 4'));
    assert_same(1, (int) db_val('SELECT is_blocked FROM users WHERE id = 5'));
    // код класса 10 А — оригинальный
    assert_same('K7M2Q9XR', db_val('SELECT invite_code FROM classes WHERE id = 1'));
});

t('сброс фикстур не трогает реальные аккаунты (регрессия: пользователи исчезали)', function () {
    $email = 'real.user.' . bin2hex(random_bytes(3)) . '@example.com';
    cleanup('INSERT INTO users (role_id, class_id, last_name, first_name, email, password_hash, created_at)
             VALUES (1, 1, "Реальный", "Пользователь", ?, "x", NOW())', [$email]);
    $id = (int) db_val('SELECT id FROM users WHERE email = ?', [$email]);
    assert_true($id > 53, 'аккаунт создан после seed — как при регистрации через сайт');
    fixtures_reset();
    assert_same(1, (int) db_val('SELECT COUNT(*) FROM users WHERE id = ?', [$id]), 'реальный аккаунт пережил сброс фикстур');
    cleanup('DELETE FROM users WHERE id = ?', [$id]);
});

// ============================================================================
echo "\n========================================\n";
echo "Пройдено: \033[32m{$GLOBALS['__PASS']}\033[0m · Провалено: " .
    ($GLOBALS['__FAIL'] ? "\033[31m{$GLOBALS['__FAIL']}\033[0m" : "\033[32m0\033[0m") . "\n";
if ($GLOBALS['__FAIL']) {
    echo "\nПроваленные тесты:\n";
    foreach ($GLOBALS['__FAILED'] as $name) {
        echo "  ✗ $name\n";
    }
    exit(1);
}
echo "Все тесты зелёные.\n";
exit(0);
