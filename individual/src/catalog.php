<?php
declare(strict_types=1);

const LISTING_QUERY = 'SELECT l.*, c.name category FROM listings l JOIN categories c ON c.id=l.category_id';

// Иллюстрации моделей: не привязываем фото к изменяемому объявлению по его ID.
const MODEL_PHOTOS = [
    'Setra S 415 GT-HD' => ['setra', 'Lukas 3z', 4592504],
    'Mercedes-Benz Sprinter 516' => ['sprinter', 'Lukas 3z', 20983224],
    'Iveco Crossway' => ['crossway', 'ArildV', 194758320],
    'Mercedes-Benz Tourismo' => ['tourismo', 'Matti Blume', 72655348],
    'Volkswagen Crafter' => ['crafter', 'Calreyn88', 165615680],
    'Ford Transit' => ['transit', 'Mtaylor848', 80833931],
];

function categories(PDO $db): array
{
    return $db->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
}

function catalog(PDO $db, ?array $user): void
{
    $category = param($_GET, 'category');
    $search = trim(param($_GET, 'q'));
    $rows = query($db, LISTING_QUERY . " WHERE (?='' OR l.category_id=?)
        AND instr(lower(l.make || ' ' || l.model || ' ' || l.description), lower(?))>0
        ORDER BY l.status, l.id DESC", [$category, $category, $search])->fetchAll();
    view('catalog', 'Каталог транспорта', $user, ['categories' => categories($db)] + compact('rows', 'category', 'search'));
}

function listing(PDO $db, ?array $user, bool $post): void
{
    $id = param($_GET, 'id');
    $item = query($db, LISTING_QUERY . ' WHERE l.id=?', [$id])->fetch();
    if (!$item) fail(404, 'Объявление не найдено.');
    if ($post) {
        $email = trim(param($_POST, 'contact_email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail(422, 'Укажите корректную почту для связи.');
        $insert = query($db, "INSERT INTO inquiries(listing_id,buyer_id,contact_email)
            SELECT id,?,? FROM listings WHERE id=? AND status='available'", [$user['id'] ?? null, $email, $id]);
        if (!$insert->rowCount()) fail(409, 'Невозможно отправить заявку: транспорт уже продан.');
        activity('Заявка на осмотр', $item['id']);
        $_SESSION['notice'] = 'Заявка отправлена. Продавец получил вашу контактную почту.';
        redirect('listing', ['id' => $id]);
    }
    view('listing', $item['make'] . ' ' . $item['model'], $user, compact('item'));
}

function listingError(array $fields): ?string
{
    foreach (['make' => 80, 'model' => 120, 'description' => 2000] as $key => $limit) {
        if ($fields[$key] === '' || preg_match_all('/./us', $fields[$key]) > $limit) {
            return 'Укажите марку (до 80 символов), модель (до 120) и описание (до 2000).';
        }
    }
    if (!ctype_digit($fields['year']) || (int) $fields['year'] < 1886 || (int) $fields['year'] > (int) date('Y') + 1) return 'Проверьте год выпуска.';
    if (!ctype_digit($fields['seats']) || (int) $fields['seats'] < 1 || (int) $fields['seats'] > 500) return 'Число мест должно быть от 1 до 500.';
    if (!preg_match('/^[0-9]{1,9}([.,][0-9]{1,2})?$/D', $fields['price']) || !preg_match('/[1-9]/', $fields['price'])) return 'Укажите положительную цену в MDL с точностью до двух знаков.';
    return null;
}

function editListing(PDO $db, ?array $user, bool $create, bool $post): void
{
    requireSeller($user);
    $id = param($_GET, 'id');
    $fields = [];
    if (!$create) {
        $fields = query($db, 'SELECT * FROM listings WHERE id=? AND seller_id=?', [$id, $user['id']])->fetch();
        if (!$fields) fail(403, 'Невозможно изменить объявление: оно не принадлежит вашему предприятию.');
        $fields['price'] = sprintf('%d,%02d', intdiv($fields['price_bani'], 100), $fields['price_bani'] % 100);
    }
    $error = null;
    if ($post) {
        foreach (['make','model','description','category_id','year','seats','price'] as $key) $fields[$key] = trim(param($_POST, $key));
        $error = listingError($fields);
        if (!$error && !query($db, 'SELECT id FROM categories WHERE id=?', [$fields['category_id']])->fetch()) $error = 'Выберите существующую категорию.';
        if (!$error) {
            [$lei, $bani] = array_pad(explode('.', str_replace(',', '.', $fields['price'])), 2, '');
            $values = [$fields['category_id'], $fields['make'], $fields['model'], $fields['year'], $fields['seats'], $fields['description'], (int) $lei * 100 + (int) str_pad($bani, 2, '0')];
            try {
                if ($create) {
                    query($db, 'INSERT INTO listings(category_id,make,model,year,seats,description,price_bani,seller_id) VALUES(?,?,?,?,?,?,?,?)', [...$values, $user['id']]);
                    $id = $db->lastInsertId();
                } else {
                    query($db, 'UPDATE listings SET category_id=?,make=?,model=?,year=?,seats=?,description=?,price_bani=? WHERE id=? AND seller_id=?', [...$values, $id, $user['id']]);
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') fail(409, 'Данные изменились. Проверьте категорию и повторите сохранение.');
                throw $exception;
            }
            activity($create ? 'Публикация объявления' : 'Изменение объявления', (int) $id);
            $_SESSION['notice'] = $create ? 'Объявление опубликовано.' : 'Изменения сохранены.';
            redirect('dashboard');
        }
        http_response_code(422);
    }
    view('edit', $create ? 'Новое объявление' : 'Изменить объявление', $user, ['categories' => categories($db)] + compact('fields','error'));
}

function sell(PDO $db, ?array $user): never
{
    requireSeller($user);
    $id = param($_POST, 'id');
    $updated = query($db, "UPDATE listings SET status='sold' WHERE id=? AND seller_id=? AND status='available'", [$id, $user['id']]);
    if (!$updated->rowCount()) fail(409, 'Невозможно отметить продажу: транспорт уже продан или объявление вам не принадлежит.');
    activity('Продажа транспорта', (int) $id);
    $_SESSION['notice'] = 'Транспорт отмечен как проданный. Новые заявки отключены.';
    redirect('dashboard');
}
