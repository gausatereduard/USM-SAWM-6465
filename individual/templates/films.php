<section class="intro"><p class="eyebrow"><?= $page === 'catalog' ? 'Картотека / Кино' : 'Личный архив / ' . h($user['login']) ?></p>
<?php if ($page === 'catalog'): ?><h1>Карманный <em>киноархив</em></h1><p class="lead">Найдите фильм и сохраните его на своей полке.</p>
<?php if (($user['role'] ?? '') === 'admin'): ?><a href="/?page=admin-films">Добавить фильм</a><?php endif; ?>
<form class="search" method="get" action="/" role="search">
    <label class="sr-only" for="q">Название фильма</label><input id="q" type="search" name="q" maxlength="120" value="<?= h($search) ?>" placeholder="Русское или оригинальное название">
    <select name="genre" aria-label="Жанр"><option value="">Все жанры</option>
        <?php foreach ($genres as $option): ?><option value="<?= h($option) ?>" <?= $option === $genre ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Порядок по году"><option value="oldest">Сначала ранние</option><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Сначала новые</option></select>
    <button class="primary">Найти</button>
</form>
<?php else: ?><h1>Моя <em>полка</em></h1><p class="lead">Сохранённые фильмы и заметки, которые видите только вы.</p><?php endif; ?></section>
<div class="section-heading"><h2><?= $page === 'shelf' ? 'Сохранённые фильмы' : ($search === '' && $genre === '' ? 'Все фильмы' : 'Результаты поиска') ?></h2><span class="count"><?= count($films) ?></span></div>
<?php if (!$films): ?><div class="card empty"><p><?= $page === 'shelf' ? 'Полка пока пуста. Откройте каталог и выберите первый фильм.' : 'Совпадений нет. Попробуйте другое название.' ?></p><a href="/">К каталогу</a></div><?php endif; ?>
<div class="cards">
<?php foreach ($films as $film): $number = sprintf('%02d', $film['id']); ?>
<article class="card"><div class="ticket tone-<?= (int)$film['id'] % 4 ?>" aria-hidden="true"><span>FILM / <?= h($number) ?></span><strong><?= h($film['release_year']) ?></strong><i></i></div>
<div class="card-body"><p class="eyebrow"><?= h($film['genre']) ?></p><h3><?= h($film['title_ru']) ?></h3><p class="original"><?= h($film['original_title']) ?></p><?php if (($film['summary'] ?? '') !== ''): ?><p class="summary"><?= h($film['summary']) ?></p><?php endif; ?>
<?php if ($page === 'shelf'): ?>
<?php if ($film['note'] !== ''): ?><blockquote><?= h($film['note']) ?></blockquote><?php endif; ?>
<form method="post" action="/?page=shelf"><?= csrfField() ?><input type="hidden" name="film" value="<?= h($film['id']) ?>">
<label for="note-<?= h($number) ?>">Личная заметка</label><textarea id="note-<?= h($number) ?>" name="note" rows="3" maxlength="2000" placeholder="Что запомнилось?"><?= h($film['note']) ?></textarea>
<div class="controls"><button class="soft" name="action" value="edit">Сохранить заметку</button><button class="quiet" name="action" value="remove">Убрать с полки</button></div></form>
<?php elseif (!$user): ?><a href="/?page=login">Войти, чтобы сохранить</a>
<?php elseif ($film['saved'] !== null): ?><a href="/?page=shelf">На вашей полке →</a>
<?php else: ?><form method="post" action="/?page=shelf"><?= csrfField() ?><input type="hidden" name="film" value="<?= h($film['id']) ?>"><button class="soft" name="action" value="add">На полку</button></form><?php endif; ?>
</div></article><?php endforeach; ?></div>
