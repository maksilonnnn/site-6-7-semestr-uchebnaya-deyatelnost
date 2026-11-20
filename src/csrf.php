<?php
/**
 * CSRF-защита (раздел 11.4): скрытое поле в POST-формах,
 * заголовок X-CSRF-Token для AJAX, токен в сессии, при неудаче — 403.
 */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Поле для формы. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Проверка токена из POST-поля или заголовка X-CSRF-Token. */
function csrf_check(): void
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || $sent === '' || !hash_equals(csrf_token(), $sent)) {
        if (is_api_request()) {
            json_out(['ok' => false, 'error' => 'CSRF-токен недействителен'], 403);
        }
        http_response_code(403);
        render('layout/error.php', [
            'code'    => '403',
            'title'   => 'Доступ запрещён',
            'message' => 'Недействительный CSRF-токен. Вернитесь на страницу и попробуйте ещё раз.',
        ]);
        exit;
    }
}

/** Запрос к /api/? */
function is_api_request(): bool
{
    return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}
