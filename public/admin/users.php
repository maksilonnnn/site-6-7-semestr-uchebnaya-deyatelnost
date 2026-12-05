<?php
/** Пользователи: поиск, фильтры, блокировка, разблокировка, удаление (FR-ADMIN-1..6).
 * Ограничения раздела 3.4 enforced здесь и в admin/user_edit.php:
 * нельзя блокировать себя и других админов; нельзя удалять других админов
 * и пользователей с оценками/попытками (только блокировка). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_role(ROLE_ADMIN);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['user_id'] ?? 0);
    $target = db_row(
        'SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?',
        [$targetId]
    );

    if (!$target || $target['deleted_at']) {
        $errors[] = 'Пользователь не найден';
    } elseif ($action === 'block') {
        // FR-ADMIN-5: нельзя блокировать себя и другого администратора
        if ((int) $target['id'] === (int) $user['id']) {
            $errors[] = 'Нельзя заблокировать свой аккаунт';
        } elseif ($target['role_code'] === 'admin') {
            $errors[] = 'Нельзя заблокировать администратора';
        } else {
            dbq('UPDATE users SET is_blocked = 1, blocked_at = ?, blocked_by = ? WHERE id = ?',
                [now(), (int) $user['id'], $targetId]);
            notify_admins('system_blocked', [
                'admin' => $user['last_name'] . ' ' . $user['first_name'],
                'user' => $target['last_name'] . ' ' . $target['first_name'],
                'entity_type' => 'user', 'entity_id' => $targetId,
            ]);
            flash_add('success', 'Пользователь заблокирован');
        }
    } elseif ($action === 'unblock') {
        dbq('UPDATE users SET is_blocked = 0, blocked_at = NULL, blocked_by = NULL WHERE id = ?', [$targetId]);
        flash_add('success', 'Пользователь разблокирован');
    } elseif ($action === 'delete') {
        // правило 22: пользователя с оценками/попытками нельзя удалить физически;
        // FR-ADMIN-6: нельзя удалить другого администратора (в т.ч. последнего)
        if ($target['role_code'] === 'admin') {
            $errors[] = 'Нельзя удалить администратора';
        } elseif (db_val('SELECT COUNT(*) FROM grades WHERE student_id = ?', [$targetId])
            || db_val('SELECT COUNT(*) FROM test_attempts WHERE student_id = ?', [$targetId])) {
            $errors[] = 'У пользователя есть оценки или попытки тестов — его можно только заблокировать';
        } elseif ($target['role_code'] === 'teacher' && db_val('SELECT COUNT(*) FROM classes WHERE teacher_id = ?', [$targetId])) {
            $errors[] = 'За преподавателем закреплён класс — сначала назначьте другому преподавателю (раздел 3.4)';
        } else {
            dbq('UPDATE users SET deleted_at = ? WHERE id = ?', [now(), $targetId]);
            flash_add('success', 'Пользователь удалён (мягко)');
        }
    }
    redirect('admin/users.php');
}

$search = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = ['u.deleted_at IS NULL'];
$params = [];
if ($search !== '') {
    $where[] = '(u.last_name LIKE ? OR u.first_name LIKE ? OR u.email LIKE ?)';
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
if (in_array($roleFilter, ['student', 'teacher', 'admin'], true)) {
    $where[] = 'r.code = ?';
    $params[] = $roleFilter;
}
if ($statusFilter === 'active') {
    $where[] = 'u.is_blocked = 0';
} elseif ($statusFilter === 'blocked') {
    $where[] = 'u.is_blocked = 1';
}
$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 10;
$total = (int) db_val(
    'SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE ' . implode(' AND ', $where),
    $params
);
$users = db_all(
    'SELECT u.*, r.code AS role_code, r.title AS role_title, c.name AS class_name
     FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN classes c ON c.id = u.class_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY u.created_at DESC LIMIT ' . (($page - 1) * $perPage) . ", $perPage",
    $params
);
$pages = max(1, (int) ceil($total / $perPage));

page('admin/users.php', [
    'user' => $user, 'users' => $users, 'errors' => $errors,
    'search' => $search, 'roleFilter' => $roleFilter, 'statusFilter' => $statusFilter,
    'page' => $page, 'pages' => $pages, 'total' => $total,
], ['title' => 'Пользователи', 'active' => 'a-users', 'user' => $user]);
