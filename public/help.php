<?php
/** Помощь (статическая страница, раздел 6.1). */
require_once __DIR__ . '/../src/bootstrap.php';

$home = current_user() ? url(role_home(current_user()['role_code'])) : url('index.php');
$content = '<div class="card" style="max-width:820px;margin:24px auto">
    <h1>Помощь</h1>
    <h3>Не получается войти</h3>
    <ul style="padding-left:22px;line-height:1.8;color:var(--ink-800)">
        <li>Проверьте раскладку клавиатуры и Caps Lock.</li>
        <li>После 5 неудачных попыток за 15 минут вход временно блокируется — подождите.</li>
        <li>Забыли пароль? Его может сменить администратор: обратитесь к нему.</li>
    </ul>
    <h3>Код класса не подходит</h3>
    <ul style="padding-left:22px;line-height:1.8;color:var(--ink-800)">
        <li>Код — 8 символов, заглавные буквы и цифры. Вводите без пробелов.</li>
        <li>После 10 неверных попыток за час регистрация с вашего адреса временно закрыта.</li>
        <li>Код мог быть перегенерирован: попросите новый у преподавателя.</li>
    </ul>
    <h3>Тесты</h3>
    <ul style="padding-left:22px;line-height:1.8;color:var(--ink-800)">
        <li>Тест самоконтроля можно проходить повторно; лучший результат сохраняется в истории.</li>
        <li>Если тест «заблокирован» — преподаватель обновит его новой версией, ваши старые результаты не пропадут.</li>
    </ul>
    <p><a class="btn btn-primary" href="' . e($home) . '">Вернуться</a></p>
</div>';
$title = 'Помощь';
require __DIR__ . '/../src/views/layout/guest.php';
