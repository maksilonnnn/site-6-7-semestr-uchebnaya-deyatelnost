<?php
/**
 * Общие помощники: экранирование, URL, даты, валидация (раздел 10), JSON.
 */

/** Экранирование для HTML-вывода (раздел 11.3). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Базовый URL до корня public/ без завершающего слэша — работает и под Apache (/opora/public/...), и у php -S (/). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $pos = strpos($script, '/public/');
    $base = ($pos !== false) ? substr($script, 0, $pos + 7) : '';
    return $base;
}

/** Ссылка на страницу: url('lesson.php?id=3'). */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Ссылка на ассет: asset('css/app.css'); ?v= — версия файла против кэша браузера. */
function asset(string $path): string
{
    $rel = ltrim($path, '/');
    $file = dirname(__DIR__) . '/public/assets/' . $rel;
    $v = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . $rel) . '?v=' . $v;
}

/** Формат даты: 24.09.2026 (раздел 7.10). */
function fmt_date(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    return date('d.m.Y', strtotime($dt));
}

/** Формат времени: 14:30. */
function fmt_time(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    return date('H:i', strtotime($dt));
}

/** Формат даты и времени: 24.09.2026, 14:30. */
function fmt_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    return date('d.m.Y, H:i', strtotime($dt));
}

/** Время для списка уведомлений: «Сегодня, 10:42», «Вчера, 16:20», иначе дата. */
function fmt_human_datetime(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    $today = strtotime('today');
    if ($ts >= $today) {
        return 'Сегодня, ' . date('H:i', $ts);
    }
    if ($ts >= $today - 86400) {
        return 'Вчера, ' . date('H:i', $ts);
    }
    return date('d.m.Y, H:i', $ts);
}

/** Текущее московское время в формате БД. */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/** IP клиента (для лимитов входа и регистрации). */
function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr($ip, 0, 45);
}

/** JSON-ответ для API. */
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Тело JSON-запроса как массив; пустой массив, если это не JSON-объект/массив. */
function json_body(): array
{
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

/** Редирект (для POST-Redirect-GET). */
function redirect(string $path): never
{
    header('Location: ' . (preg_match('~^https?://~i', $path) ? $path : url($path)));
    exit;
}

/** Страница 404. */
function http_404(): never
{
    http_response_code(404);
    render('layout/error.php', [
        'code'    => '404',
        'title'   => 'Страница не найдена',
        'message' => 'Проверьте адрес или вернитесь на главную.',
    ]);
    exit;
}

/** Страница 403. */
function http_403(string $message = 'У вас нет доступа к этой странице.'): never
{
    http_response_code(403);
    render('layout/error.php', [
        'code'    => '403',
        'title'   => 'Доступ запрещён',
        'message' => $message,
    ]);
    exit;
}

/** Рендер представления из src/views. */
function render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require dirname(__DIR__) . '/src/views/' . $view;
}

/** Полная страница: тело из src/views/$view внутри layout (сайдбар + топбар). */
function page(string $view, array $vars = [], array $layoutVars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view;
    $content = ob_get_clean();
    extract($layoutVars, EXTR_SKIP);
    require __DIR__ . '/views/layout/layout.php';
}

// ----------------------------------------------------------------------------
// Валидация (раздел 10)
// ----------------------------------------------------------------------------

/** ФИО: 1–100, буквы (кириллица/латиница), пробел, дефис. */
function valid_name(string $value): bool
{
    return (bool) preg_match('/^[\p{L}][\p{L} \-]{0,99}$/u', $value);
}

/** Email: формат, до 254 символов. */
function valid_email(string $value): bool
{
    return strlen($value) <= 254 && (bool) filter_var($value, FILTER_VALIDATE_EMAIL);
}

/**
 * Пароль: 8–72 БАЙТА (ограничение bcrypt), минимум 1 буква, 1 цифра,
 * 1 спецсимвол, без пробелов по краям (раздел 10.1).
 */
function valid_password(string $value): string|true
{
    if ($value !== trim($value)) {
        return 'Пароль не должен начинаться или заканчиваться пробелом';
    }
    if (strlen($value) < 8) {
        return 'Пароль: минимум 8 символов';
    }
    if (strlen($value) > 72) {
        return 'Пароль: максимум 72 байта (кириллица занимает 2 байта на символ)';
    }
    if (!preg_match('/\p{L}/u', $value) || !preg_match('/\d/u', $value)
        || !preg_match('/[^\p{L}\d]/u', $value)) {
        return 'Пароль должен содержать букву, цифру и спецсимвол';
    }
    return true;
}

/** Код класса: ровно 8 символов, заглавная латиница и цифры, без 0/O/1/I. */
function normalize_invite_code(string $value): string
{
    return strtoupper(trim($value));
}

function valid_invite_code(string $value): bool
{
    return (bool) preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $value);
}

/** Генерация кода класса: 8 случайных символов без похожих 0/O/1/I (раздел 11.8). */
function generate_invite_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $code;
}

/** Уникальный код класса: генерируется, пока не окажется свободным. */
function generate_unique_invite_code(?int $exceptClassId = null): string
{
    do {
        $code = generate_invite_code();
        $busy = db_val(
            'SELECT id FROM classes WHERE invite_code = ?'
                . ($exceptClassId ? ' AND id != ' . (int) $exceptClassId : ''),
            [$code]
        );
    } while ($busy);
    return $code;
}

/** Учебный год формата 2026/2027. */
function valid_academic_year(string $value): bool
{
    return (bool) preg_match('/^(20\d{2})\/(20\d{2})$/', $value, $m) && ((int) $m[2]) === ((int) $m[1]) + 1;
}

/** Русское склонение по числу: 1 урок, 2 урока, 5 уроков. */
function plural_ru(int $n, string $one, string $few, string $many): string
{
    $abs = abs($n) % 100;
    $last = $abs % 10;
    if ($abs > 10 && $abs < 20) {
        return $many;
    }
    if ($last === 1) {
        return $one;
    }
    if ($last >= 2 && $last <= 4) {
        return $few;
    }
    return $many;
}
