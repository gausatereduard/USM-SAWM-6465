<section class="dashboard-head"><div><span class="eyebrow">Управление сайтом</span><h1><?= e($title) ?></h1></div></section>
<nav class="tabs" aria-label="Разделы панели">
    <?php foreach ($tabs as $key => $label): ?><a class="<?= $tab === $key ? 'active' : '' ?>" href="<?= e(url('admin', ['tab'=>$key])) ?>"><?= e($label) ?></a><?php endforeach; ?>
</nav>
<?php if ($tab === 'categories'): ?><div class="admin-grid">
    <form class="form card" method="post" action="<?= e(url('category_add')) ?>"><?php csrfField(); ?><label>Название категории<input name="name" maxlength="80" required></label><button class="button primary">Добавить категорию</button></form>
    <div class="table-wrap card"><table><thead><tr><th>Категория</th><th>Объявлений</th><th>Действие</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= $row['total'] ?></td><td>
            <form method="post" action="<?= e(url('category_delete')) ?>"><?php csrfField(); ?><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="link-danger">Удалить</button></form>
        </td></tr><?php endforeach; ?>
    </tbody></table></div>
</div><?php elseif (!$rows): ?><p class="empty card">Журнал пока пуст.</p>
<?php else: ?><div class="table-wrap card"><table><thead><tr><th>Время (UTC)</th><th>Событие</th>
    <?php if ($tab === 'errors'): ?><th>Код обращения</th><th>Диагностика</th><?php else: ?><th>Результат</th><th>Аккаунт №</th><th>Объект №</th><?php endif; ?>
</tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><?= e($row['time']) ?></td><td><?= e($row['event']) ?></td>
        <?php if ($tab === 'errors'): ?><td><?= e($row['reference']) ?></td><td><?= e($row['type'].' · '.$row['source']) ?></td>
        <?php else: ?><td><?= e($row['result']) ?></td><td><?= e($row['user'] ?? '—') ?></td><td><?= e($row['object'] ?? '—') ?></td><?php endif; ?>
    </tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
