<?php
declare(strict_types=1);

ini_set('display_errors', '0');
require __DIR__ . '/../src/storage.php';
require __DIR__ . '/../src/web.php';

set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    throw new ErrorException('PHP warning', 0, $level, $file, $line);
});
set_exception_handler(static function (Throwable $error): void {
    // Не сохраняем сообщение исключения: оно может содержать значения из запроса.
    $diagnosis = get_class($error) . ' @ ' . basename($error->getFile()) . ':' . $error->getLine();
    try {
        writeEvent('errors', 'request.failed', $diagnosis, $_SESSION['user']['id'] ?? null);
    } catch (Throwable) {
        error_log('cinema: error journal unavailable; ' . $diagnosis);
    }
    if (ob_get_level()) {
        ob_clean();
    }
    http_response_code(500);
    require __DIR__ . '/../templates/error.php';
});
ob_start();
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; script-src 'none'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
session_name('cinema');
session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => true,
    'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$user = $_SESSION['user'] ?? null;
$page = $_GET['page'] ?? 'catalog';
$titles = ['catalog' => 'Каталог', 'shelf' => 'Моя полка', 'login' => 'Вход', 'register' => 'Регистрация', 'admin' => 'Журналы', 'logout' => 'Выход'];
if (!is_string($page) || !isset($titles[$page]) || !in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/', '/index.php'], true)) {
    stopRequest(404, 'Страница не найдена');
}
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true) || ($page === 'logout' && $method !== 'POST') || ($method === 'POST' && in_array($page, ['catalog', 'admin'], true))) {
    header('Allow: ' . match ($page) { 'logout' => 'POST', 'admin', 'catalog' => 'GET', default => 'GET, POST' });
    stopRequest(405, 'Метод запроса недоступен');
}
if ($page === 'admin' && ($user['role'] ?? '') !== 'admin') {
    stopRequest(403, 'Журналы доступны только администратору');
}
if ($page === 'shelf' && !$user) {
    redirect('login', 'Войдите, чтобы открыть личную полку.');
}
$title = $titles[$page];
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
if ($page === 'admin') {
    $journal = field($_GET, 'journal') === 'errors' ? 'errors' : 'actions';
    $rows = recentEvents($journal);
} else {
    $db = database();
    if ($method === 'POST') {
        if (!hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
            stopRequest(403, 'Форма устарела. Откройте её снова');
        }
        if ($page === 'shelf') {
            changeShelf($db, $user['id']);
        }
        $error = handleAccount($db, $page);
        http_response_code(422);
    }
    if ($page === 'catalog') {
        $search = trim(field($_GET, 'q'));
        if (strlen($search) > 512 || !preg_match('//u', $search)) {
            stopRequest(422, 'Слишком длинный или некорректный поисковый запрос');
        }
        // SQLite LIKE не учитывает регистр кириллицы. Шаблон ищет только буквальный текст.
        $contains = static fn(string $title, string $needle): int => preg_match('~' . preg_quote($needle, '~') . '~iu', $title);
        $db->createFunction('title_contains', $contains, 2);
        $films = query($db, 'SELECT films.*, shelf_entries.user_id AS saved FROM films
            LEFT JOIN shelf_entries ON shelf_entries.film_id = films.id AND shelf_entries.user_id = ?
            WHERE title_contains(title_ru, ?) OR title_contains(original_title, ?) ORDER BY release_year, films.id',
            [$user['id'] ?? null, $search, $search])->fetchAll();
    } elseif ($page === 'shelf') {
        $films = query($db, 'SELECT films.*, note FROM films JOIN shelf_entries ON films.id = film_id WHERE user_id = ? ORDER BY release_year, films.id', [$user['id']])->fetchAll();
    }
}
require __DIR__ . '/../templates/layout.php';
