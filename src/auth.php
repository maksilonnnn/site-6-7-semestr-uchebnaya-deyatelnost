<?php
/**
 * Аутентификация и права (разделы 3, 5.1, 11.5–11.7).
 * Пароли — password_hash/password_verify (раздел 11.1).
 */

const ROLE_GUEST   = null;
const ROLE_STUDENT = 'student';
const ROLE_TEACHER = 'teacher';
const ROLE_ADMIN   = 'admin';

/**
 * Вход по email и паролю (FR-AUTH-1..17).
 * Лимиты: 5 неудач за 15 минут — отдельно по email и отдельно по IP (FR-AUTH-16).
 * Возвращает [успех, сообщение об ошибке].
 */
function auth_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    $ip = client_ip();
    $window = date('Y-m-d H:i:s', time() - 900); // 15 минут

    // Независимые лимиты по email и по IP
    $byEmail = (int) db_val(
        'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > ? AND success = 0',
        [$email, $window]
    );
    $byIp = (int) db_val(
        'SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > ? AND success = 0',
        [$ip, $window]
    );
    if ($byEmail >= 5 || $byIp >= 5) {
        return [false, 'Слишком много неудачных попыток входа. Попробуйте через 15 минут'];
    }

    $user = db_row(
        'SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.email = ? AND u.deleted_at IS NULL',
        [$email]
    );

    if (!$user || !password_verify($password, $user['password_hash'])) {
        dbq('INSERT INTO login_attempts (email, ip_address, attempted_at, success) VALUES (?, ?, ?, 0)',
            [$email, $ip, now()]);
        return [false, 'Неверный email или пароль'];
    }

    dbq('INSERT INTO login_attempts (email, ip_address, attempted_at, success) VALUES (?, ?, ?, 1)',
        [$email, $ip, now()]);

    if ((int) $user['is_blocked'] === 1) {
        return [false, 'Аккаунт заблокирован. Обратитесь к администратору']; // FR-AUTH-9
    }

    session_regenerate_id(true); // FR-AUTH-7
    $_SESSION['user_id'] = (int) $user['id'];
    return [true, $user];
}

/** Выход: только POST с CSRF (FR-AUTH-11). */
function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Текущий пользователь с ролью; роль и блокировка читаются из БД
 * на каждом запросе (раздел 11.5), в сессии — только user_id.
 */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $user = null;
    }
    $user = db_row(
        'SELECT u.*, r.code AS role_code, r.title AS role_title,
                c.name AS class_name
         FROM users u
         JOIN roles r ON r.id = u.role_id
         LEFT JOIN classes c ON c.id = u.class_id
         WHERE u.id = ? AND u.deleted_at IS NULL',
        [(int) $id]
    );
    if (!$user) {
        return $user = null;
    }
    $user['id'] = (int) $user['id'];
    return $user;
}

function is_guest(): bool
{
    return current_user() === null;
}

function current_role(): ?string
{
    $u = current_user();
    return $u ? $u['role_code'] : null;
}

/** Редирект на «главную» роль (FR-AUTH-8). */
function role_home(string $role): string
{
    return match ($role) {
        ROLE_TEACHER => 'teacher/index.php',
        ROLE_ADMIN   => 'admin/index.php',
        default      => 'dashboard.php',
    };
}

/**
 * Проверка блокировки на каждом запросе (FR-AUTH-10, раздел 11.7):
 * сессия уничтожается, гость отправляется на вход, API получает 403.
 * Вызывается из bootstrap ПОСЛЕ старта сессии.
 */
function auth_check_blocked(): void
{
    $u = current_user();
    if ($u && (int) $u['is_blocked'] === 1) {
        $_SESSION = [];
        session_destroy();
        if (is_api_request()) {
            json_out(['ok' => false, 'error' => 'Аккаунт заблокирован'], 403);
        }
        if (!in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['login.php', 'logout.php'], true)) {
            flash_add('error', 'Аккаунт заблокирован. Обратитесь к администратору');
            redirect('login.php');
        }
    }
}

/** Требовать вход; гость → редирект на вход. Возвращает пользователя. */
function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (is_api_request()) {
            json_out(['ok' => false, 'error' => 'Требуется вход'], 401);
        }
        flash_add('error', 'Войдите, чтобы продолжить');
        redirect('login.php');
    }
    return $u;
}

/** Требовать одну из ролей; иначе 403 (права проверяются на сервере, правило 38). */
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role_code'], $roles, true)) {
        if (is_api_request()) {
            json_out(['ok' => false, 'error' => 'Недостаточно прав'], 403);
        }
        http_403();
    }
    return $u;
}

// ----------------------------------------------------------------------------
// Регистрация (FR-AUTH-1..3, 15..17; раздел 10.1)
// ----------------------------------------------------------------------------

/**
 * Регистрация ученика по коду класса.
 * Лимит кода: 10 неудач за час с одного IP (FR-AUTH-17).
 * Возвращает [success, errors[]|userId].
 */
function register_student(array $in): array
{
    $errors = [];
    $lastName = trim($in['last_name'] ?? '');
    $firstName = trim($in['first_name'] ?? '');
    $middleName = trim($in['middle_name'] ?? '');
    $email = mb_strtolower(trim($in['email'] ?? ''));
    $password = $in['password'] ?? '';
    $confirm = $in['password_confirm'] ?? '';
    $code = normalize_invite_code($in['invite_code'] ?? '');
    $ip = client_ip();

    if (!valid_name($lastName)) {
        $errors['last_name'] = 'Фамилия: 1–100 символов, только буквы, пробел и дефис';
    }
    if (!valid_name($firstName)) {
        $errors['first_name'] = 'Имя: 1–100 символов, только буквы, пробел и дефис';
    }
    if ($middleName !== '' && !valid_name($middleName)) {
        $errors['middle_name'] = 'Отчество: буквы, пробел и дефис, до 100 символов';
    }
    if (!valid_email($email)) {
        $errors['email'] = 'Некорректный email';
    }
    $pwCheck = valid_password($password);
    if ($pwCheck !== true) {
        $errors['password'] = $pwCheck;
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }
    if (!valid_invite_code($code)) {
        $errors['invite_code'] = 'Код класса: 8 символов, заглавная латиница и цифры';
    }
    if ($errors) {
        return [false, $errors];
    }

    // Лимит попыток ввода кода: 10 неудач за час с одного IP (FR-AUTH-17)
    $hourAgo = date('Y-m-d H:i:s', time() - 3600);
    $fails = (int) db_val(
        'SELECT COUNT(*) FROM registration_attempts WHERE ip_address = ? AND attempted_at > ? AND success = 0',
        [$ip, $hourAgo]
    );
    if ($fails >= 10) {
        return [false, ['invite_code' => 'Слишком много неудачных попыток ввода кода. Попробуйте через час']];
    }

    // Лимит успешных регистраций с одного IP за час (M5): школьный NAT — до 30.
    $successLimit = (int) (config()['registration_success_limit_per_hour'] ?? 30);
    $successes = (int) db_val(
        'SELECT COUNT(*) FROM registration_attempts WHERE ip_address = ? AND attempted_at > ? AND success = 1',
        [$ip, $hourAgo]
    );
    if ($successes >= $successLimit) {
        return [false, ['invite_code' => 'Слишком много регистраций с этого адреса. Попробуйте позже']];
    }

    if (db_val('SELECT id FROM users WHERE email = ?', [$email])) {
        return [false, ['email' => 'Этот email уже зарегистрирован']]; // FR-AUTH-4
    }

    $class = db_row('SELECT * FROM classes WHERE invite_code = ?', [$code]);
    if (!$class) {
        dbq('INSERT INTO registration_attempts (ip_address, invite_code, attempted_at, success) VALUES (?, ?, ?, 0)',
            [$ip, $code, now()]);
        return [false, ['invite_code' => 'Код класса не найден. Проверьте код у преподавателя']];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $studentRoleId = (int) db_val("SELECT id FROM roles WHERE code = 'student'");
        dbq(
            'INSERT INTO users (role_id, class_id, last_name, first_name, middle_name, email, password_hash, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$studentRoleId, (int) $class['id'], $lastName, $firstName,
             $middleName !== '' ? $middleName : null, $email,
             password_hash($password, PASSWORD_DEFAULT), now()]
        );
        $userId = (int) $pdo->lastInsertId();
        dbq('INSERT INTO registration_attempts (ip_address, invite_code, attempted_at, success) VALUES (?, ?, ?, 1)',
            [$ip, $code, now()]);

        // Уведомления: администратору и преподавателю класса (правила 17, Приложение B)
        $full = trim($lastName . ' ' . $firstName . ' ' . $middleName);
        notify_admins('system_registration', ['student' => $full, 'class' => $class['name']]);
        if ($class['teacher_id']) {
            notify_user((int) $class['teacher_id'], 'student_joined',
                ['student' => $full, 'class' => $class['name']]);
        }
        $pdo->commit();
        return [true, $userId];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('[opora] register failed: ' . $ex->getMessage());
        return [false, ['email' => 'Не удалось создать аккаунт. Попробуйте ещё раз']];
    }
}

// ----------------------------------------------------------------------------
// Права владения (раздел 3.3)
// ----------------------------------------------------------------------------

/** Преподаватель ведёт класс? */
function teacher_owns_class(int $teacherId, int $classId): bool
{
    return (bool) db_val(
        'SELECT id FROM classes WHERE id = ? AND teacher_id = ?',
        [$classId, $teacherId]
    );
}

/** Ученик принадлежит классу преподавателя? */
function teacher_owns_student(int $teacherId, int $studentId): bool
{
    return (bool) db_val(
        'SELECT u.id FROM users u JOIN classes c ON c.id = u.class_id
         WHERE u.id = ? AND c.teacher_id = ? AND u.deleted_at IS NULL',
        [$studentId, $teacherId]
    );
}

/** Классы преподавателя. */
function teacher_classes(int $teacherId): array
{
    return db_all('SELECT * FROM classes WHERE teacher_id = ? ORDER BY name', [$teacherId]);
}

/** Пользователь — автор материала или администратор (право редактирования, 3.3). */
function can_edit_material(array $user, string $createdBy): bool
{
    return $user['role_code'] === ROLE_ADMIN || (int) $user['id'] === (int) $createdBy;
}
