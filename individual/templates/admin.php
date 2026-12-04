<section class="intro"><p class="eyebrow">Служебная картотека / Администратор</p><h1>Панель <em>архива</em></h1><p class="lead">Управляйте каталогом и аккаунтами из одного места.</p></section>
<div class="admin-grid">
<a class="admin-card tone-yellow" href="/?page=admin-films"><span class="eyebrow">Каталог</span><strong><?= h($stats['films']) ?></strong><b>Управление фильмами</b><small>Добавить, изменить или убрать карточку</small></a>
<a class="admin-card tone-blue" href="/?page=admin-users"><span class="eyebrow">Аккаунты</span><strong><?= h($stats['users']) ?></strong><b>Пользователи</b><small>Просмотр аккаунтов и ролей</small></a>
<a class="admin-card tone-dark" href="/?page=admin&amp;journal=actions"><span class="eyebrow">Полки</span><strong><?= h($stats['shelf']) ?></strong><b>Сохранения</b><small>Количество записей на личных полках</small></a>
</div>
<nav class="tabs" aria-label="Журналы"><a href="/?page=admin&amp;journal=actions">Действия</a><a href="/?page=admin&amp;journal=errors">Ошибки</a></nav>
<section class="card admin-recent"><div class="section-heading"><h2>Последние действия</h2><a href="/?page=admin&amp;journal=actions">Открыть журнал</a></div>
<?php if (!$rows): ?><p>Действий пока нет.</p><?php else: ?><table><thead><tr><th>Время UTC</th><th>Событие</th><th>Результат</th></tr></thead><tbody><?php foreach (array_slice($rows, 0, 8) as $row): ?><tr><td><?= h($row['time']) ?></td><td><?= h($row['event']) ?></td><td><?= h($row['result']) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></section>
