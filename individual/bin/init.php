<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/database.php';

function seedDemo(PDO $db): array
{
    $addUser = $db->prepare('INSERT INTO users (email, password_hash, role, account_type, idno) VALUES (?, ?, ?, ?, ?)');
    $accounts = [
        ['admin@example.test', 'admin', 'person', null],
        ['buyer@example.test', 'user', 'person', null],
        ['transit@example.test', 'user', 'business', '0000000000001'],
        ['minibus@example.test', 'user', 'business', '0000000000002'],
    ];
    $userIds = [];
    $credentials = [];
    foreach ($accounts as [$email, $role, $type, $idno]) {
        $password = bin2hex(random_bytes(12));
        $addUser->execute([$email, password_hash($password, PASSWORD_DEFAULT), $role, $type, $idno]);
        $userIds[$email] = (int) $db->lastInsertId();
        $credentials[$email] = $password;
    }

    $addCategory = $db->prepare('INSERT INTO categories (name) VALUES (?)');
    $addListing = $db->prepare('INSERT INTO listings
        (seller_id, category_id, make, model, year, seats, description, price_bani)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)');

    $addCategory->execute(['Автобусы']);
    $addListing->execute([$userIds['transit@example.test'], (int) $db->lastInsertId(),
        'Setra', 'S 415 GT-HD', 2012, 49, 'Туристический автобус с багажными отсеками. Осмотр в Кишинёве.', 98_000_000]);
    $addCategory->execute(['Микроавтобусы']);
    $addListing->execute([$userIds['minibus@example.test'], (int) $db->lastInsertId(),
        'Mercedes-Benz', 'Sprinter 516', 2017, 19, 'Пассажирский микроавтобус с кондиционером. Осмотр в Кишинёве.', 52_500_000]);
    return $credentials;
}

function expandCatalog(PDO $db): void
{
    $vehicles = [
        ['transit@example.test', 'Автобусы', 'Iveco', 'Crossway', 2023, 53, 'Пригородный автобус с двумя широкими дверями и полками для ручной клади.', 185_000_000],
        ['transit@example.test', 'Автобусы', 'Mercedes-Benz', 'Tourismo', 2016, 51, 'Туристический автобус для дальних поездок. Под салоном расположены багажные отсеки.', 142_500_000],
        ['minibus@example.test', 'Микроавтобусы', 'Volkswagen', 'Crafter', 2010, 16, 'Микроавтобус с высокой крышей и отдельным багажным отделением за последним рядом.', 34_800_000],
        ['minibus@example.test', 'Микроавтобусы', 'Ford', 'Transit', 2015, 16, 'Пассажирский микроавтобус для трансферов. Боковая сдвижная дверь, проход между рядами.', 39_500_000],
    ];
    $category = $db->prepare('INSERT INTO categories(name) VALUES(?) ON CONFLICT(name) DO NOTHING');
    $insert = $db->prepare('INSERT INTO listings(seller_id,category_id,make,model,year,seats,description,price_bani)
        SELECT u.id,c.id,?,?,?,?,?,? FROM users u CROSS JOIN categories c WHERE u.email=? AND c.name=?');
    foreach ($vehicles as [$email, $group, $make, $model, $year, $seats, $description, $price]) {
        $category->execute([$group]);
        $insert->execute([$make, $model, $year, $seats, $description, $price, $email, $group]);
        if ($insert->rowCount() !== 1) throw new RuntimeException('Не найден демонстрационный продавец. Данные не изменены.');
    }
}

try {
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('Включите PDO SQLite: php -d extension=pdo_sqlite bin/init.php');
    }
    $directory = dirname(DATABASE_FILE);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог базы данных.');
    }
    $db = openDatabase(DATABASE_FILE);
    $db->exec('BEGIN IMMEDIATE');
    try {
        $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
        if ($version === 2) {
            $db->exec('COMMIT');
            echo "База уже подготовлена. Данные и пароли сохранены.\n";
            exit(0);
        }
        $credentials = [];
        if ($version === 0 && !$db->query("SELECT 1 FROM sqlite_schema WHERE name NOT LIKE 'sqlite_%' LIMIT 1")->fetchColumn()) {
            $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
            if ($schema === false) throw new RuntimeException('Не удалось прочитать схему базы данных.');
            $db->exec($schema);
            $credentials = seedDemo($db);
        } elseif ($version !== 1) {
            throw new RuntimeException('В файле уже есть другая база. Инициализация отменена.');
        }
        expandCatalog($db);
        $db->exec('PRAGMA user_version = 2');
        $db->exec('COMMIT');
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }

    echo $credentials ? "База подготовлена. Сохраните демонстрационные пароли: они выводятся один раз.\n"
                      : "Каталог дополнен четырьмя объявлениями. Существующие данные сохранены.\n";
    foreach ($credentials as $email => $password) {
        echo "$email  $password\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Не удалось подготовить базу: {$error->getMessage()}\n");
    exit(1);
}
