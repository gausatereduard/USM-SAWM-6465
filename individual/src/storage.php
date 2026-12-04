<?php
declare(strict_types=1);

const STORAGE = __DIR__ . '/../var';

function database(bool $initialize = false): Pdo\Sqlite
{
    $flags = Pdo\Sqlite::OPEN_READWRITE;
    if ($initialize) {
        $flags |= Pdo\Sqlite::OPEN_CREATE;
    }
    $db = new Pdo\Sqlite('sqlite:' . STORAGE . '/cinema.sqlite', null, null, [
        Pdo\Sqlite::ATTR_OPEN_FLAGS => $flags,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
    return $db;
}

function query(PDO $db, string $sql, array $parameters = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function writeEvent(string $journal, string $event, string $result, ?int $userId): void
{
    $entry = ['time' => gmdate('Y-m-d\TH:i:s\Z'), 'event' => $event, 'result' => $result, 'user_id' => $userId];
    $line = json_encode($entry, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . "\n";
    if (file_put_contents(STORAGE . '/' . $journal . '.log', $line, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Journal unavailable');
    }
}

function recentEvents(string $journal): array
{
    $file = new SplFileObject(STORAGE . '/' . $journal . '.log', 'r');
    $file->flock(LOCK_SH);
    $file->fseek(0, SEEK_END);
    // Строки содержат только короткие служебные поля. Читаем конец файла.
    $offset = max(0, $file->ftell() - 32768);
    $file->fseek($offset);
    if ($offset > 0) {
        $file->fgets();
    }
    $rows = [];
    while (!$file->eof()) {
        $line = trim($file->fgets());
        if ($line !== '') {
            $rows[] = json_decode($line, true, 16, JSON_THROW_ON_ERROR);
        }
    }
    return array_slice(array_reverse($rows), 0, 50);
}
