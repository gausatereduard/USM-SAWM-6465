<?php
declare(strict_types=1);

function journalEntries(string $journal): array
{
    $file = LOG_DIRECTORY . '/' . $journal . '.log';
    if (!file_exists($file)) return [];
    $entries = new SplQueue();
    foreach (new SplFileObject($file) as $line) {
        $entry = json_decode($line, true);
        if (!is_array($entry)) continue;
        $entries->enqueue($entry);
        if ($entries->count() > 100) $entries->dequeue();
    }
    return array_reverse(iterator_to_array($entries));
}

function admin(PDO $db, ?array $user, string $route): void
{
    requireAdmin($user);
    if ($route === 'category_add') {
        $name = trim(param($_POST, 'name'));
        if ($name === '' || preg_match_all('/./us', $name) > 80) fail(422, 'Укажите название категории длиной до 80 символов.');
        $insert = query($db, 'INSERT INTO categories(name) VALUES(?) ON CONFLICT(name) DO NOTHING', [$name]);
        if (!$insert->rowCount()) fail(409, 'Невозможно добавить категорию: такое название уже используется.');
        activity('Создание категории', (int) $db->lastInsertId());
        $_SESSION['notice'] = 'Категория добавлена.';
        redirect('admin');
    }
    if ($route === 'category_delete') {
        $id = param($_POST, 'id');
        $deleted = query($db, 'DELETE FROM categories WHERE id=? AND NOT EXISTS (SELECT 1 FROM listings WHERE category_id=categories.id)', [$id]);
        if (!$deleted->rowCount()) {
            if (!query($db, 'SELECT id FROM categories WHERE id=?', [$id])->fetch()) fail(404, 'Категория уже удалена.');
            fail(409, 'Невозможно удалить категорию: в ней есть объявления.');
        }
        activity('Удаление категории', (int) $id);
        $_SESSION['notice'] = 'Категория удалена.';
        redirect('admin');
    }
    $tab = param($_GET, 'tab', 'categories');
    $tabs = ['categories' => 'Категории', 'activity' => 'Журнал действий', 'errors' => 'Журнал ошибок'];
    if (!isset($tabs[$tab])) fail(404, 'Раздел не найден.');
    $rows = $tab === 'categories' ? $db->query('SELECT c.id,c.name,COUNT(l.id) total FROM categories c LEFT JOIN listings l ON l.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll() : journalEntries($tab);
    view('admin', 'Панель администратора', $user, compact('rows', 'tabs', 'tab'));
}
