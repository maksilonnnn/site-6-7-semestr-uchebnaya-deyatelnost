<?php
/** Вход (раздел 7.5, FR-AUTH-1..11): двухколоночный экран, редирект по роли. */
require_once __DIR__ . '/../src/bootstrap.php';

$user = current_user();
if ($user) {
    redirect(role_home($user['role_code']));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    [$ok, $result] = auth_login($email, $password);
    if ($ok) {
        redirect(role_home($result['role_code']));
    }
    $error = $result;
}

$content = <<<'HTML'
<div class="auth-shell">
    <div class="auth-brand">
        <div class="logo-row">
            <div class="logo-mark">Оп</div>
            <div class="brand-name">опора</div>
        </div>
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
            <h2>Вход в аккаунт</h2>
            <p class="auth-sub">Введите email и пароль</p>
HTML;
if ($error) {
    $content .= '<div class="auth-error">' . e($error) . '</div>';
}
$content .= <<<'HTML'
            <form method="post" data-loading>
HTML;
$content .= csrf_field();
$content .= <<<'HTML'
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="example@mail.com" value="" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" placeholder="Введите пароль" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">Войти</button>
            </form>
            <div class="auth-link">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></div>
        </div>
    </div>
</div>
HTML;

$pageTitle = 'Вход';
include __DIR__ . '/../src/views/layout/auth.php';
