<?php
/**
 * Тестовая среда: загружает ядро приложения и создаёт подключение к БД.
 * Запуск: php tests/run-tests.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Тесты запускаются только из CLI');
}

define('OPORA_ROOT', dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/public/index.php'; // base_url() => '/public/'

require OPORA_ROOT . '/src/bootstrap.php';

/** Прямое подключение для тестов (чтение correct-ответов, очистка после тестов). */
function test_db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = config()['db'];
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'], $cfg['port'], $cfg['dbname'], $cfg['charset']),
            $cfg['user'],
            $cfg['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

/** HTTP-клиент с cookie-jar: имитирует браузер для HTTP-тестов. */
class TestHttpClient
{
    public array $cookies = [];
    public string $lastHeaders = '';
    public int $lastStatus = 0;
    public array $lastSetCookies = [];
    public ?string $lastPage = null;

    public function request(string $method, string $url, array $opts = []): array
    {
        $headers = $opts['headers'] ?? [];
        $headers['Cookie'] = $this->cookieHeader();
        if (isset($opts['body']) && is_array($opts['body']) && !isset($opts['raw'])) {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
            $content = http_build_query($opts['body']);
        } else {
            $content = $opts['body'] ?? null;
        }
        if (isset($opts['json'])) {
            $headers['Content-Type'] = 'application/json';
            $content = json_encode($opts['json'], JSON_UNESCAPED_UNICODE);
        }
        $headerLines = '';
        foreach ($headers as $k => $v) {
            $headerLines .= "$k: $v\r\n";
        }
        $ctx = stream_context_create([
            'http' => [
                'method'  => $method,
                'header'  => $headerLines,
                'content' => $content,
                'ignore_errors' => true,
                'follow_location' => (int) ($opts['follow'] ?? 0),
                'timeout' => 30,
            ]
        ]);
        $body = @file_get_contents($url, false, $ctx);
        $this->lastHeaders = implode("\n", $http_response_header ?? []);
        $this->lastStatus = 0;
        $this->lastSetCookies = [];
        if (preg_match('/^HTTP\/[\d.]+\s+(\d+)/m', $this->lastHeaders, $m)) {
            $this->lastStatus = (int) $m[1];
        }
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
                $this->cookies[trim($m[1])] = urldecode($m[2]);
            }
        }
        return [$this->lastStatus, (string) $body, $this->lastHeaders];
    }

    private function cookieHeader(): string
    {
        $parts = [];
        foreach ($this->cookies as $k => $v) {
            $parts[] = "$k=$v";
        }
        return implode('; ', $parts);
    }

    /** Получить CSRF-токен со страницы. */
    public function csrfFrom(string $html): ?string
    {
        if (preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m)) {
            return $m[1];
        }
        return null;
    }
}
