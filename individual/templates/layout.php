<!doctype html>
<html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Карманный киноархив</title><link rel="stylesheet" href="/archive.css">
<header><div class="bar"><a class="brand" href="/"><span class="mark" aria-hidden="true"></span>Карманный киноархив</a>
<nav aria-label="Разделы"><a href="/" <?= $page === 'catalog' ? 'aria-current="page"' : '' ?>>Каталог</a>
<?php if ($user): ?><a href="/?page=shelf" <?= $page === 'shelf' ? 'aria-current="page"' : '' ?>>Моя полка</a>
<?php if ($user['role'] === 'admin'): ?><a href="/?page=admin">Админка</a><?php endif; ?>
<form method="post" action="/?page=logout"><?= csrfField() ?><button class="quiet">Выйти</button></form>
<?php else: ?><a href="/?page=login">Войти</a><a class="soft" href="/?page=register">Регистрация</a><?php endif; ?></nav></div></header>
<main>
<?php if (!empty($notice)): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
<?php if ($page === 'message'): ?><section class="intro"><p class="eyebrow">Киноархив / <?= http_response_code() ?></p><h1><?= h($title) ?></h1><a href="/">Вернуться в каталог</a></section>
<?php elseif ($page === 'catalog' || $page === 'shelf'): require __DIR__ . '/films.php'; ?>
<?php elseif ($page === 'admin'): require __DIR__ . ($journalView ? '/journals.php' : '/admin.php'); ?>
<?php elseif ($page === 'admin-films'): require __DIR__ . '/admin-films.php'; ?>
<?php elseif ($page === 'admin-users'): require __DIR__ . '/admin-users.php'; ?>
<?php else: require __DIR__ . '/account.php'; endif; ?>
</main><footer>Карманный киноархив <span>Индивидуальная работа · USM</span></footer></html>
