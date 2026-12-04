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

function createAccount(PDO $db, string $login, string $password, string $role): string
{
    if (!preg_match('/\A[A-Za-z0-9_-]{3,32}\z/', $login)) {
        return 'Логин: от 3 до 32 латинских букв, цифр, дефисов или знаков подчёркивания.';
    }
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        return 'Используйте пароль длиной от 10 до 72 байт.';
    }
    $statement = query($db, 'INSERT INTO users (login, password_hash, role) VALUES (?, ?, ?) ON CONFLICT(login) DO NOTHING',
        [$login, password_hash($password, PASSWORD_DEFAULT), $role]);
    return $statement->rowCount() ? '' : 'Этот логин уже занят.';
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
        $error = createAccount($db, $login, $password, 'user');
        if ($error !== '') {
            return $error;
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
    $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'account_stamp' => hash('sha256', $account['password_hash']), 'user' => [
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

function validateFilmInput(): array
{
    $title = trim(field($_POST, 'title_ru'));
    $original = trim(field($_POST, 'original_title'));
    $genre = trim(field($_POST, 'genre'));
    $summary = trim(field($_POST, 'summary'));
    $year = filter_var(field($_POST, 'release_year'), FILTER_VALIDATE_INT);
    if (!preg_match('/\A.{1,120}\z/u', $title) || !preg_match('/\A.{1,160}\z/u', $original)) {
        stopRequest(422, 'Введите русское название (до 120 символов) и оригинальное (до 160)');
    }
    if (!$year || $year < 1888 || $year > ((int)date('Y') + 5)) {
        stopRequest(422, 'Укажите год от 1888 до ближайших пяти лет');
    }
    if (!preg_match('/\A.{1,60}\z/u', $genre) || !preg_match('/\A.{0,1000}\z/us', $summary)) {
        stopRequest(422, 'Проверьте жанр и описание фильма');
    }
    return [$title, $original, $year, $genre, $summary];
}

function changeAdminFilm(PDO $db): void
{
    $action = field($_POST, 'action');
    if ($action === 'delete') {
        $filmId = filter_var(field($_POST, 'film_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$filmId) {
            stopRequest(422, 'Фильм не найден');
        }
        $statement = query($db, 'DELETE FROM films WHERE id = ? AND NOT EXISTS (SELECT 1 FROM shelf_entries WHERE film_id = films.id)', [$filmId]);
        if (!$statement->rowCount()) {
            if (query($db, 'SELECT id FROM films WHERE id = ?', [$filmId])->fetchColumn()) {
                stopRequest(409, 'Фильм сохранён на личной полке. Можно изменить его карточку, но нельзя удалить');
            }
            stopRequest(404, 'Фильм не найден');
        }
        writeEvent('actions', 'film.delete', 'ok', $_SESSION['user']['id']);
        redirect('admin-films', 'Фильм удалён из каталога.');
    }
    [$title, $original, $year, $genre, $summary] = validateFilmInput();
    if ($action === 'create') {
        $statement = query($db, 'INSERT INTO films (title_ru, original_title, release_year, genre, summary) VALUES (?, ?, ?, ?, ?) ON CONFLICT(original_title, release_year) DO NOTHING',
            [$title, $original, $year, $genre, $summary]);
        if (!$statement->rowCount()) {
            stopRequest(409, 'Такой фильм уже есть в каталоге');
        }
        writeEvent('actions', 'film.create', 'ok', $_SESSION['user']['id']);
        redirect('admin-films', 'Фильм добавлен в каталог.');
    }
    if ($action === 'update') {
        $filmId = filter_var(field($_POST, 'film_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$filmId) {
            stopRequest(422, 'Фильм не найден');
        }
        $statement = query($db, 'UPDATE OR IGNORE films SET title_ru = ?, original_title = ?, release_year = ?, genre = ?, summary = ? WHERE id = ?',
            [$title, $original, $year, $genre, $summary, $filmId]);
        if (!$statement->rowCount()) {
            if (query($db, 'SELECT id FROM films WHERE id = ?', [$filmId])->fetchColumn()) {
                stopRequest(409, 'Такой фильм уже есть в каталоге');
            }
            stopRequest(404, 'Фильм не найден');
        }
        writeEvent('actions', 'film.update', 'ok', $_SESSION['user']['id']);
        redirect('admin-films', 'Карточка фильма обновлена.');
    }
    stopRequest(400, 'Неизвестное действие');
}

function changeAdminUser(PDO $db): void
{
    $action = field($_POST, 'action');
    $userId = filter_var(field($_POST, 'user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $role = field($_POST, 'role');
    if ($action !== 'delete' && !in_array($role, ['user', 'admin'], true)) {
        stopRequest(422, 'Некорректная роль');
    }
    if ($action === 'create') {
        $error = createAccount($db, trim(field($_POST, 'login')), field($_POST, 'password'), $role);
        if ($error !== '') {
            stopRequest(422, $error);
        }
        writeEvent('actions', 'user.create', 'ok', $_SESSION['user']['id']);
        redirect('admin-users', 'Аккаунт создан.');
    }
    if (!$userId) {
        stopRequest(422, 'Укажите аккаунт');
    }
    if ($userId === (int)$_SESSION['user']['id']) {
        stopRequest(422, 'Нельзя изменить собственную роль в текущем сеансе');
    }
    if ($action === 'delete') {
        $statement = query($db, "DELETE FROM users WHERE id = ? AND login NOT IN ('admin','viewer1','viewer2')
            AND NOT EXISTS (SELECT 1 FROM shelf_entries WHERE user_id = users.id)", [$userId]);
        if (!$statement->rowCount()) {
            stopRequest(409, 'Удалить можно только дополнительный аккаунт с пустой полкой');
        }
        writeEvent('actions', 'user.delete', 'ok', $_SESSION['user']['id']);
        redirect('admin-users', 'Аккаунт удалён.');
    }
    if ($action !== 'role') {
        stopRequest(400, 'Неизвестное действие');
    }
    $statement = query($db, "UPDATE users SET role = ? WHERE id = ? AND login <> 'admin'", [$role, $userId]);
    if (!$statement->rowCount()) {
        stopRequest(422, 'Аккаунт не найден или это основной администратор');
    }
    writeEvent('actions', 'user.role_change', 'ok', $_SESSION['user']['id']);
    redirect('admin-users', 'Роль пользователя изменена.');
}
