<?php
/** Профиль (FR-PROFILE-1..5): ФИО, email, роль, класс; смена своего пароля;
 * результаты контрольных тестов (6-й семестр). */
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'Текущий пароль неверный';
    }
    $check = valid_password($new);
    if ($check !== true) {
        $errors[] = $check;
    } elseif ($new !== $confirm) {
        $errors[] = 'Новые пароли не совпадают';
    }
    if (!$errors) {
        // Смена пароля СВОЕГО аккаунта разрешена всем; чужого админа менять нельзя
        // (FR-PROFILE-3) — здесь меняют только себе, роль не важна.
        dbq('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?',
            [password_hash($new, PASSWORD_DEFAULT), now(), (int) $user['id']]);
        flash_add('success', 'Пароль изменён');
        redirect('profile.php');
    }
}

$controlResults = db_all(
    'SELECT ta.*, t.title FROM test_attempts ta JOIN tests t ON t.id = ta.test_id
     WHERE ta.student_id = ? AND t.kind = "control" AND ta.status IN ("finished","expired")
     ORDER BY ta.started_at DESC',
    [(int) $user['id']]
);
$classes = $user['role_code'] === ROLE_TEACHER
    ? teacher_classes((int) $user['id'])
    : [];

page('student/profile.php', [
    'user' => $user, 'errors' => $errors, 'controlResults' => $controlResults,
    'classes' => $classes,
], ['title' => 'Профиль', 'active' => 'profile', 'user' => $user]);
