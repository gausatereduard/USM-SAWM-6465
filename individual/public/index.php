<?php
declare(strict_types=1);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (PHP_SAPI === 'cli-server' && ($path === '/assets/style.css' || preg_match('~^/assets/vehicles/[a-z]+\.jpg$~D', $path))) {
    return false;
}
require_once __DIR__ . '/../src/app.php';
require_once __DIR__ . '/../src/accounts.php';
require_once __DIR__ . '/../src/catalog.php';
require_once __DIR__ . '/../src/admin.php';

$user = null;
ob_start();
try {
    $db = startApp();
    $user = currentUser($db);
    if (!in_array($path, ['/', '/index.php'], true)) fail(404, 'Страница не найдена.');
    $route = param($_GET, 'route', 'catalog');
    $methods = [
        'catalog' => 'GET', 'contacts' => 'GET', 'listing' => 'GET POST', 'login' => 'GET POST', 'register' => 'GET POST',
        'logout' => 'POST', 'dashboard' => 'GET', 'listing_create' => 'GET POST', 'listing_edit' => 'GET POST',
        'sell' => 'POST', 'admin' => 'GET', 'category_add' => 'POST', 'category_delete' => 'POST',
    ];
    if (!isset($methods[$route])) fail(404, 'Страница не найдена.');
    if (!in_array($_SERVER['REQUEST_METHOD'], explode(' ', $methods[$route]), true)) {
        header('Allow: ' . str_replace(' ', ', ', $methods[$route]));
        fail(405, 'Эта операция недоступна для выбранного способа обращения.');
    }
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post && !hash_equals($_SESSION['csrf'], param($_POST, 'csrf'))) fail(403, 'Обновите страницу и отправьте форму ещё раз.');
    match ($route) {
        'catalog' => catalog($db, $user),
        'contacts' => view('contacts', 'Контакты', $user),
        'listing' => listing($db, $user, $post),
        'register', 'login' => accountForm($db, $user, $route, $post),
        'logout' => logout(),
        'dashboard' => dashboard($db, requireUser($user)),
        'listing_create', 'listing_edit' => editListing($db, $user, $route === 'listing_create', $post),
        'sell' => sell($db, $user),
        'admin', 'category_add', 'category_delete' => admin($db, $user, $route),
    };
} catch (PageError $error) {
    ob_clean();
    http_response_code($error->getCode());
    if ($error->getCode() === 403) activity('Отказ в доступе', null, 'Отклонено');
    view('error', 'Операция недоступна', $user, ['message' => $error->getMessage()]);
} catch (Throwable $error) {
    ob_clean();
    http_response_code(500);
    $reference = bin2hex(random_bytes(6));
    appendLog('errors', ['event' => 'Ошибка приложения', 'reference' => $reference,
        'type' => get_class($error), 'source' => basename($error->getFile()) . ':' . $error->getLine()]);
    require __DIR__ . '/../views/500.php';
}
