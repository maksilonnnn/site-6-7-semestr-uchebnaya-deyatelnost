<?php
/** Профиль (FR-PROFILE-1..5): ФИО, email, роль, класс; смена своего пароля. */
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

$classes = $user['role_code'] === ROLE_TEACHER
    ? teacher_classes((int) $user['id'])
    : [];

page('student/profile.php', [
    'user' => $user, 'errors' => $errors,
    'classes' => $classes,
], ['title' => 'Профиль', 'active' => 'profile', 'user' => $user]);
