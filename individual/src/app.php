<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

const LOG_DIRECTORY = __DIR__ . '/../var/logs';

final class PageError extends RuntimeException {}

function fail(int $status, string $message): never
{
    throw new PageError($message, $status);
}

function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function param(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    if (!is_string($value) || !preg_match('//u', $value)) {
        fail(400, 'Некорректное значение поля формы.');
    }
    return $value;
}

function url(string $page = 'catalog', array $query = []): string
{
    return 'index.php?' . http_build_query(['route' => $page] + $query, '', '&');
}

function redirect(string $page, array $query = []): never
{
    header('Location: ' . url($page, $query), true, 303);
    exit;
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    return $stmt;
}

function startApp(): PDO
{
    ini_set('display_errors', '0');
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'self'; script-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $level)) return false;
        throw new ErrorException($message, 0, $level, $file, $line);
    });
    if (!is_dir(LOG_DIRECTORY) && !@mkdir(LOG_DIRECTORY, 0700, true) && !is_dir(LOG_DIRECTORY)) {
        throw new RuntimeException('log_directory');
    }
    session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => true,
        'cookie_samesite' => 'Lax', 'cookie_secure' => ($_SERVER['HTTPS'] ?? '') === 'on']);
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if (!is_file(DATABASE_FILE)) throw new RuntimeException('database_missing');
    return openDatabase(DATABASE_FILE);
}

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="', e($_SESSION['csrf']), '">';
}

function startIdentity(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id, 'csrf' => bin2hex(random_bytes(32))];
}

function currentUser(PDO $db): ?array
{
    if (!isset($_SESSION['user_id'])) return null;
    return query($db, 'SELECT id,email,role,account_type,idno FROM users WHERE id=?', [$_SESSION['user_id']])->fetch() ?: null;
}

function requireUser(?array $user): array
{
    if (!$user) {
        $_SESSION['notice'] = 'Войдите, чтобы открыть этот раздел.';
        redirect('login');
    }
    return $user;
}

function requireAdmin(?array $user): void
{
    if (requireUser($user)['role'] !== 'admin') fail(403, 'Этот раздел доступен только администратору.');
}

function requireSeller(?array $user): void
{
    if (requireUser($user)['account_type'] !== 'business') fail(403, 'Объявления публикуют только предприятия.');
}

function appendLog(string $journal, array $fields): void
{
    $line = json_encode(['time' => gmdate('Y-m-d H:i:s')] + $fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    if (@file_put_contents(LOG_DIRECTORY . '/' . $journal . '.log', $line . "\n", FILE_APPEND | LOCK_EX) === false) {
        error_log('Autoline: private journal unavailable: ' . $journal);
    }
}

function activity(string $event, ?int $id = null, string $result = 'Успешно'): void
{
    appendLog('activity', ['event' => $event, 'result' => $result, 'user' => $_SESSION['user_id'] ?? null, 'object' => $id]);
}

function price(int $bani): string
{
    return number_format(intdiv($bani, 100), 0, ',', ' ') . ',' . sprintf('%02d', $bani % 100) . ' MDL';
}

function view(string $template, string $title, ?array $user, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/layout.php';
}
