<?php
declare(strict_types=1);

function accountForm(PDO $db, ?array $user, string $route, bool $post): void
{
    if ($user) redirect('dashboard');
    $register = $route === 'register';
    $email = trim(param($_POST, 'email'));
    $type = param($_POST, 'account_type', 'person');
    $idno = trim(param($_POST, 'idno'));
    $error = null;
    if ($post) {
        $password = param($_POST, 'password');
        if (!$register) {
            $account = query($db, 'SELECT id,password_hash FROM users WHERE email=?', [$email])->fetch();
            if ($account && !str_contains($password, "\0") && password_verify($password, $account['password_hash'])) {
                startIdentity($account['id']);
                activity('Вход в аккаунт');
                redirect('dashboard');
            }
            activity('Вход в аккаунт', null, 'Отклонено');
            $error = 'Почта или пароль указаны неверно.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Укажите действительный адрес электронной почты.';
        } elseif (!in_array($type, ['business', 'person'], true)) {
            $error = 'Выберите тип аккаунта.';
        } elseif ($type === 'business' && !preg_match('/^[0-9]{13}$/D', $idno)) {
            $error = 'Для предприятия укажите IDNO из 13 цифр.';
        } elseif (preg_match_all('/./us', $password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'Пароль должен содержать от 8 символов и занимать не более 72 байтов.';
        } else {
            $insert = query($db, 'INSERT INTO users(email,password_hash,account_type,idno) VALUES(?,?,?,?) ON CONFLICT DO NOTHING',
                [$email, password_hash($password, PASSWORD_DEFAULT), $type, $type === 'business' ? $idno : null]);
            if ($insert->rowCount() === 1) {
                activity('Регистрация', (int) $db->lastInsertId());
                $_SESSION['notice'] = 'Аккаунт создан. Войдите с указанными почтой и паролем.';
                redirect('login');
            }
            $error = 'Невозможно создать аккаунт: почта или IDNO уже используются.';
        }
        http_response_code(422);
    }
    view('account', $register ? 'Регистрация' : 'Вход', null, compact('register', 'email', 'type', 'idno', 'error'));
}

function logout(): never
{
    activity('Выход из аккаунта');
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    redirect('catalog');
}

function dashboard(PDO $db, array $user): void
{
    $business = $user['account_type'] === 'business';
    $mine = $business ? query($db, 'SELECT * FROM listings WHERE seller_id=? ORDER BY id DESC', [$user['id']])->fetchAll() : [];
    $inquiries = query($db, 'SELECT i.contact_email,i.created_at,l.id,l.make,l.model FROM inquiries i
        JOIN listings l ON l.id=i.listing_id WHERE ' . ($business ? 'l.seller_id=?' : 'i.buyer_id=?') . ' ORDER BY i.id DESC', [$user['id']])->fetchAll();
    view('dashboard', 'Личный кабинет', $user, compact('business', 'mine', 'inquiries'));
}
