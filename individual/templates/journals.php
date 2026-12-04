<section class="intro"><p class="eyebrow">Служебная картотека / Администратор</p><h1>Журналы</h1><p class="lead">Последние 50 записей, начиная с новых. Время указано в UTC.</p></section>
<nav class="tabs" aria-label="Вид журнала"><a href="/?page=admin&amp;journal=actions" <?= $journal === 'actions' ? 'aria-current="page"' : '' ?>>Действия</a><a href="/?page=admin&amp;journal=errors" <?= $journal === 'errors' ? 'aria-current="page"' : '' ?>>Ошибки</a></nav>
<section class="card log"><h2><?= $journal === 'actions' ? 'Действия пользователей' : 'Ошибки приложения' ?></h2>
<?php if (!$rows): ?><p>Записей пока нет.</p><?php else: ?><table><thead><tr><th>Время UTC</th><th>Событие</th><th>Результат</th><th>ID аккаунта</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= h($row['time']) ?></td><td><?= h($row['event']) ?></td><td><?= h($row['result']) ?></td><td><?= h($row['user_id'] ?? '—') ?></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?></section>
