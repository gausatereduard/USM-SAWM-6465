<?php
declare(strict_types=1);

function h(string|int|null $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $name): string
{
    return is_string($input[$name] ?? null) ? $input[$name] : '';
}

function redirect(string $page, string $notice = ''): never
{
    if ($notice !== '') {
        $_SESSION['notice'] = $notice;
    }
    header('Location: /?page=' . rawurlencode($page), true, 303);
    exit;
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function stopRequest(int $status, string $message): never
{
    http_response_code($status);
    $page = 'message';
    $user = $_SESSION['user'] ?? null;
    $title = $message;
    require __DIR__ . '/../templates/layout.php';
    exit;
}

function handleAccount(PDO $db, string $page): string
{
    if ($page === 'logout') {
        writeEvent('actions', 'logout', 'ok', $_SESSION['user']['id'] ?? null);
        $_SESSION = [];
        session_destroy();
        redirect('catalog');
    }
    $login = trim(field($_POST, 'login'));
    $password = field($_POST, 'password');
    if ($page === 'register') {
        if (!preg_match('/\A[A-Za-z0-9_-]{3,32}\z/', $login)) {
            return 'Логин: от 3 до 32 латинских букв, цифр, дефисов или знаков подчёркивания.';
        }
        if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
            return 'Используйте пароль длиной от 10 до 72 байт.';
        }
        $statement = query($db, "INSERT INTO users (login, password_hash, role) VALUES (?, ?, 'user') ON CONFLICT(login) DO NOTHING",
            [$login, password_hash($password, PASSWORD_DEFAULT)]);
        if (!$statement->rowCount()) {
            return 'Этот логин уже занят.';
        }
        writeEvent('actions', 'register', 'ok', (int)$db->lastInsertId());
        redirect('login', 'Аккаунт создан. Войдите, чтобы открыть свою полку.');
    }
    $account = query($db, 'SELECT id, login, password_hash, role FROM users WHERE login = ?', [$login])->fetch();
    if (!$account || strlen($password) > 72 || str_contains($password, "\0") || !password_verify($password, $account['password_hash'])) {
        writeEvent('actions', 'login', 'denied', null);
        return 'Не удалось войти. Проверьте логин и пароль.';
    }
    session_regenerate_id(true);
    $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'user' => [
        'id' => (int)$account['id'], 'login' => $account['login'], 'role' => $account['role'],
    ]];
    writeEvent('actions', 'login', 'ok', (int)$account['id']);
    redirect($account['role'] === 'admin' ? 'admin' : 'catalog');
}

function changeShelf(PDO $db, int $userId): void
{
    $filmId = filter_var(field($_POST, 'film'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$filmId || !query($db, 'SELECT 1 FROM films WHERE id = ?', [$filmId])->fetchColumn()) {
        stopRequest(404, 'Фильм не найден');
    }
    $action = field($_POST, 'action');
    switch ($action) {
        case 'add':
            query($db, 'INSERT INTO shelf_entries (user_id, film_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$userId, $filmId]);
            $notice = 'Фильм на вашей полке.';
            break;
        case 'edit':
            $note = field($_POST, 'note');
            if (!preg_match('/\A.{0,2000}\z/us', $note)) {
                stopRequest(422, 'Заметка должна содержать не более 2000 символов');
            }
            $statement = query($db, 'UPDATE shelf_entries SET note = ? WHERE user_id = ? AND film_id = ?', [$note, $userId, $filmId]);
            if (!$statement->rowCount()) {
                stopRequest(404, 'На вашей полке нет этого фильма');
            }
            $notice = 'Заметка сохранена.';
            break;
        case 'remove':
            query($db, 'DELETE FROM shelf_entries WHERE user_id = ? AND film_id = ?', [$userId, $filmId]);
            $notice = 'Фильм убран с полки.';
            break;
        default:
            stopRequest(400, 'Неизвестное действие');
    }
    writeEvent('actions', 'shelf.' . $action, 'ok', $userId);
    redirect('shelf', $notice);
}
