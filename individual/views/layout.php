<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Autoline MD</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">A</span> Autoline <b>MD</b></a>
    <nav aria-label="Основная навигация">
        <a href="<?= e(url()) ?>">Каталог</a>
        <a href="<?= e(url('contacts')) ?>">Контакты</a>
        <?php if ($user): ?>
            <a href="<?= e(url('dashboard')) ?>">Личный кабинет</a>
            <?php if ($user['role'] === 'admin'): ?><a href="<?= e(url('admin')) ?>">Админ-панель</a><?php endif; ?>
            <form method="post" action="<?= e(url('logout')) ?>"><?php csrfField(); ?><button class="button ghost">Выйти</button></form>
        <?php else: ?>
            <a href="<?= e(url('login')) ?>">Войти</a><a class="nav-button" href="<?= e(url('register')) ?>">Регистрация</a>
        <?php endif; ?>
    </nav>
</header>
<main class="page"><div class="container">
    <?php if (isset($_SESSION['notice'])): ?>
        <p class="notice success" role="status"><?= e($_SESSION['notice']) ?></p>
        <?php unset($_SESSION['notice']); ?>
    <?php endif; ?>
    <?php require __DIR__ . '/' . $template . '.php'; ?>
</div></main>
<footer><div class="container footer-inner"><span>Autoline MD</span><a href="<?= e(url('contacts')) ?>">Контакты и адрес</a><span>Кишинёв, Молдова · Цены в MDL</span></div></footer>
</body></html>
