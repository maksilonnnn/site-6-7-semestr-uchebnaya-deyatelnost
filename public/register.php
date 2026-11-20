<?php
/** Регистрация ученика по коду класса (раздел 7.6, FR-AUTH-1..3, 15–17). */
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
if ($user) {
    redirect(role_home($user['role_code']));
}

if (!setting_bool('registration_open')) {
    $content = '<div class="auth-shell"><div class="auth-side" style="grid-column:1/-1">'
        . '<div class="auth-card"><h2>Регистрация закрыта</h2>'
        . '<p class="auth-sub">Обратитесь к администратору системы.</p></div></div></div>';
    $pageTitle = 'Регистрация';
    include __DIR__ . '/../src/views/layout/auth.php';
    exit;
}

$errors = [];
$old = ['last_name' => '', 'first_name' => '', 'middle_name' => '', 'email' => '', 'invite_code' => ''];
$topError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    [$ok, $result] = register_student($_POST);
    if ($ok) {
        // сразу вход после регистрации (раздел 4.1)
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $result;
        flash_add('success', 'Аккаунт создан. Добро пожаловать в «Опору»!');
        redirect('dashboard.php');
    }
    $errors = $result;
    if (isset($errors['invite_code']) && str_contains($errors['invite_code'], 'Слишком много')) {
        $topError = $errors['invite_code'];
        unset($errors['invite_code']);
    }
}

$err = fn(string $key) => isset($errors[$key])
    ? '<div class="field-error">' . e($errors[$key]) . '</div>'
    : '';

$content = '<div class="auth-shell">
    <div class="auth-brand">
        <div class="logo-row"><div class="logo-mark">Оп</div><div class="brand-name">опора</div></div>
        <div class="tagline">учиться получается</div>
        <h1>Учиться получается</h1>
        <p class="sub">Информатика для 10 класса: теория, тесты и обратная связь в одном месте.</p>
        <ul class="auth-points">
            <li>Теория и тесты в одном месте</li>
            <li>Оценки и прогресс всегда под рукой</li>
            <li>Встречи с преподавателем без лишних ссылок</li>
        </ul>
    </div>
    <div class="auth-side">
        <div class="auth-card">
            <h2>Создать аккаунт</h2>
            <p class="auth-sub">Заполните данные, чтобы начать обучение</p>';
if ($topError) {
    $content .= '<div class="auth-error">' . e($topError) . '</div>';
}
$content .= '<form method="post" data-loading>' . csrf_field() . '
    <div class="field"><label for="last_name">Фамилия</label>
        <input id="last_name" name="last_name" placeholder="Иванов" value="' . e($old['last_name']) . '" required>' . $err('last_name') . '</div>
    <div class="field"><label for="first_name">Имя</label>
        <input id="first_name" name="first_name" placeholder="Алексей" value="' . e($old['first_name']) . '" required>' . $err('first_name') . '</div>
    <div class="field"><label for="middle_name">Отчество (если есть)</label>
        <input id="middle_name" name="middle_name" placeholder="Андреевич" value="' . e($old['middle_name']) . '">' . $err('middle_name') . '</div>
    <div class="field"><label for="invite_code">Код класса</label>
        <input id="invite_code" name="invite_code" placeholder="K7M2Q9XR" value="' . e($old['invite_code']) . '" required style="text-transform:uppercase;font-family:monospace;letter-spacing:.08em">
        <div class="hint">Код выдаёт преподаватель или администратор</div>' . $err('invite_code') . '</div>
    <div class="field"><label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="example@mail.com" value="' . e($old['email']) . '" required>' . $err('email') . '</div>
    <div class="field"><label for="password">Пароль</label>
        <input type="password" id="password" name="password" placeholder="Минимум 8 символов" required>
        <div class="hint">8–72 байта, минимум буква, цифра и спецсимвол</div>' . $err('password') . '</div>
    <div class="field"><label for="password_confirm">Повторите пароль</label>
        <input type="password" id="password_confirm" name="password_confirm" placeholder="Ещё раз" required>' . $err('password_confirm') . '</div>
    <div class="field" style="display:flex;gap:10px;align-items:flex-start">
        <input type="checkbox" id="accept_rules" name="accept_rules" value="1" style="width:auto;height:auto;margin-top:4px">
        <label for="accept_rules" style="font-weight:400;margin:0">Я принимаю <a href="rules.php">правила использования</a></label>
    </div>' . $err('accept_rules') . '
    <button type="submit" class="btn btn-primary" style="width:100%">Зарегистрироваться</button>
</form>
<div class="auth-link">Уже есть аккаунт? <a href="login.php">Войти</a></div>
        </div>
    </div>
</div>';

$pageTitle = 'Регистрация';
include __DIR__ . '/../src/views/layout/auth.php';
