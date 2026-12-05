<?php
/**
 * Создание и редактирование пользователя (FR-ADMIN-2, 3; правила 3.5).
 *
 * Ключевые ограничения (разделы 3.4, 3.5):
 * - роль другого администратора менять нельзя; собственную — только если
 *   в системе остаётся другой администратор;
 * - пароль и email другого администратора менять нельзя;
 * - при переходе ученик→преподаватель class_id очищается; преподаватель→ученик
 *   требует указания класса в той же транзакции и передачи его классов;
 * - понижение нельзя обойти через смену роли.
 */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$id = (int) ($_GET['id'] ?? 0);
$target = $id ? db_row(
    'SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
    [$id]
) : null;
if ($id && !$target) {
    http_404();
}
$isOtherAdmin = $target && $target['role_code'] === 'admin' && (int) $target['id'] !== (int) $user['id'];
$classes = db_all('SELECT * FROM classes ORDER BY name');
$teachers = db_all("SELECT u.id, u.last_name, u.first_name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.code = 'teacher' AND u.deleted_at IS NULL ORDER BY u.last_name");

$errors = [];
$old = [
    'last_name' => $target['last_name'] ?? '', 'first_name' => $target['first_name'] ?? '',
    'middle_name' => $target['middle_name'] ?? '', 'email' => $target['email'] ?? '',
    'role' => $target['role_code'] ?? 'student', 'class_id' => $target['class_id'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'set_password') {
        // FR-PROFILE-3: пароль другого администратора менять нельзя
        if ($isOtherAdmin) {
            $errors[] = 'Пароль администратора может изменить только он сам (раздел 3.4)';
        } else {
            $new = $_POST['new_password'] ?? '';
            $check = valid_password($new);
            if ($check !== true) {
                $errors[] = $check;
            } else {
                dbq('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?',
                    [password_hash($new, PASSWORD_DEFAULT), now(), $id]);
                flash_add('success', 'Пароль обновлён');
                redirect('admin/user_edit.php?id=' . $id);
            }
        }
    } else {
        // Основные данные и роль
        $newRole = $_POST['role'] ?? $old['role'];
        $newEmail = mb_strtolower(trim($_POST['email'] ?? ''));
        $newClassId = ((int) ($_POST['class_id'] ?? 0)) ?: null;
        $isSelf = (int) $target['id'] === (int) $user['id'];

        foreach (['last_name', 'first_name'] as $f) {
            if (!valid_name(trim($_POST[$f] ?? ''))) {
                $errors[] = 'Фамилия и имя: буквы, пробел, дефис (1–100 символов)';
                break;
            }
        }
        $middle = trim($_POST['middle_name'] ?? '');
        if ($middle !== '' && !valid_name($middle)) {
            $errors[] = 'Отчество: буквы, пробел, дефис';
        }
        if (!valid_email($newEmail)) {
            $errors[] = 'Некорректный email';
        }

        // Правила смены роли (раздел 3.5)
        $adminsCount = (int) db_val(
            "SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.code = 'admin' AND u.deleted_at IS NULL"
        );
        if ($target && $isOtherAdmin && $newRole !== 'admin') {
            $errors[] = 'Нельзя понизить другого администратора (раздел 3.4)';
        }
        if ($target && $target['role_code'] === 'admin' && $isSelf && $newRole !== 'admin' && $adminsCount <= 1) {
            $errors[] = 'Нельзя снять роль последнего администратора (FR-ADMIN-6)';
        }

        $roleTransition = $target ? ($target['role_code'] !== $newRole) : false;
        if (!$errors && $roleTransition && $newRole === 'student' && !$newClassId) {
            $errors[] = 'Для перехода в ученика укажите класс в этой же операции (раздел 3.5)';
        }
        if (!$errors && $target && $target['role_code'] === 'teacher' && $newRole !== 'teacher') {
            $stillTeaches = (int) db_val('SELECT COUNT(*) FROM classes WHERE teacher_id = ?', [$id]);
            if ($stillTeaches > 0) {
                $errors[] = "Сначала передайте его классы другому преподавателю (за ним закреплено: $stillTeaches)";
            }
        }

        if (!$errors) {
            $roleId = (int) db_val('SELECT id FROM roles WHERE code = ?', [$newRole]);
            $classId = $newRole === 'student' ? $newClassId : null; // не-ученик без класса

            $pdo = db();
            $check = null;
            $pdo->beginTransaction(); // смена роли и класс — одна транзакция (FR-ADMIN-12)
            try {
                if ($target) {
                    // email другого администратора менять нельзя (FR-PROFILE-4)
                    $email = $isOtherAdmin ? $target['email'] : $newEmail;
                    if ($email !== $target['email'] && db_val('SELECT id FROM users WHERE email = ? AND id != ?', [$email, $id])) {
                        throw new RuntimeException('Этот email уже занят');
                    }
                    dbq(
                        'UPDATE users SET role_id = ?, class_id = ?, last_name = ?, first_name = ?, middle_name = ?, email = ?, updated_at = ?
                         WHERE id = ?',
                        [$roleId, $classId, trim($_POST['last_name']), trim($_POST['first_name']),
                         $middle !== '' ? $middle : null, $email, now(), $id]
                    );
                    $msg = 'Пользователь сохранён';
                } else {
                    $email = $newEmail;
                    if (db_val('SELECT id FROM users WHERE email = ?', [$email])) {
                        throw new RuntimeException('Этот email уже занят');
                    }
                    $password = $_POST['password'] ?? '';
                    $check = valid_password($password);
                    if ($check !== true) {
                        throw new RuntimeException($check);
                    }
                    dbq(
                        'INSERT INTO users (role_id, class_id, last_name, first_name, middle_name, email, password_hash, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                        [$roleId, $classId, trim($_POST['last_name']), trim($_POST['first_name']),
                         $middle !== '' ? $middle : null, $email, password_hash($password, PASSWORD_DEFAULT), now()]
                    );
                    $id = (int) $pdo->lastInsertId();
                    $msg = 'Пользователь создан';
                }
                $pdo->commit();
                flash_add('success', $msg);
                redirect('admin/user_edit.php?id=' . $id);
            } catch (Throwable $ex) {
                $pdo->rollBack();
                $errors[] = $ex->getMessage() === 'Этот email уже занят' || $ex->getMessage() === $check
                    ? $ex->getMessage() : 'Не удалось сохранить пользователя';
            }
        }
    }
    // перечитываем введённые значения при ошибке
    foreach (['last_name', 'first_name', 'middle_name', 'email'] as $f) {
        $old[$f] = trim($_POST[$f] ?? $old[$f]);
    }
    $old['role'] = $_POST['role'] ?? $old['role'];
    $old['class_id'] = ((int) ($_POST['class_id'] ?? 0)) ?: '';
}

page('admin/user_edit.php', [
    'user' => $user, 'target' => $target, 'errors' => $errors, 'old' => $old,
    'classes' => $classes, 'teachers' => $teachers, 'isOtherAdmin' => $isOtherAdmin,
], ['title' => $target ? 'Пользователь: ' . $target['last_name'] : 'Новый пользователь', 'active' => 'a-users', 'user' => $user]);
