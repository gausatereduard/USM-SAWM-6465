<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../src/storage.php';
umask(0077);
try {
    if (!is_dir(STORAGE) && !mkdir(STORAGE, 0700) && !is_dir(STORAGE)) {
        throw new RuntimeException();
    }
    foreach (['actions', 'errors'] as $journal) {
        if (!touch(STORAGE . '/' . $journal . '.log')) {
            throw new RuntimeException();
        }
    }
    $db = database(true);
    $db->beginTransaction();
    $firstSetup = !$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='films'")->fetchColumn();
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    if ($firstSetup) {
        $db->exec(file_get_contents(__DIR__ . '/films.sql'));
    }
    $columns = array_column($db->query('PRAGMA table_info(films)')->fetchAll(), 'name');
    if (!in_array('summary', $columns, true)) {
        $db->exec("ALTER TABLE films ADD COLUMN summary TEXT NOT NULL DEFAULT ''");
    }
    $created = [];
    foreach (['viewer1' => 'user', 'viewer2' => 'user', 'admin' => 'admin'] as $login => $role) {
        if (query($db, 'SELECT id FROM users WHERE login = ?', [$login])->fetchColumn() !== false) {
            continue;
        }
        $password = bin2hex(random_bytes(12));
        query($db, 'INSERT INTO users (login, password_hash, role) VALUES (?, ?, ?)',
            [$login, password_hash($password, PASSWORD_DEFAULT), $role]);
        $created[$login] = $password;
    }
    $db->commit();
    echo "Киноархив готов. Существующие записи сохранены.\n";
    foreach ($created as $login => $password) {
        echo "$login: $password\n";
    }
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, "Не удалось подготовить архив. Проверьте pdo_sqlite и права на var/.\n");
    exit(1);
}
