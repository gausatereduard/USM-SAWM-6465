<section class="intro admin-intro"><p class="eyebrow">Администратор / Доступ</p><h1>Пользователи</h1><p class="lead">Проверяйте аккаунты и назначенные роли.</p><div class="admin-links"><a href="/?page=admin">Панель</a><a href="/?page=admin-films">Фильмы</a><a href="/?page=admin&amp;journal=actions">Журнал действий</a></div></section>
<section class="card admin-form"><h2>Новый аккаунт</h2>
<form method="post" class="film-form" action="/?page=admin-users">
    <?= csrfField() ?><input type="hidden" name="action" value="create">
    <label>Логин<input name="login" required minlength="3" maxlength="32" pattern="[A-Za-z0-9_\-]+" autocomplete="off"></label>
    <label>Начальный пароль<input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
    <label>Роль<select name="role"><option value="user">Зритель</option><option value="admin">Администратор</option></select></label>
    <button class="primary">Создать аккаунт</button>
</form></section>
<section class="card log"><h2>Аккаунты</h2>
<table><thead><tr><th>ID</th><th>Логин</th><th>Роль</th><th>Действие</th></tr></thead><tbody>
<?php foreach ($accounts as $account): ?>
<tr><td><?= h($account['id']) ?></td><td><?= h($account['login']) ?></td>
<td><span class="role-pill"><?= $account['role'] === 'admin' ? 'Администратор' : 'Зритель' ?></span></td><td>
<?php if ($account['id'] === $user['id'] || $account['login'] === 'admin'): ?>
    <span class="muted"><?= $account['id'] === $user['id'] ? 'Текущий аккаунт' : 'Основной администратор' ?></span>
<?php else: ?>
    <form method="post" class="role-form" action="/?page=admin-users">
        <?= csrfField() ?><input type="hidden" name="user_id" value="<?= h($account['id']) ?>">
        <select name="role" aria-label="Роль <?= h($account['login']) ?>"><option value="user" <?= $account['role'] === 'user' ? 'selected' : '' ?>>Зритель</option><option value="admin" <?= $account['role'] === 'admin' ? 'selected' : '' ?>>Администратор</option></select>
        <button class="soft" name="action" value="role">Сохранить</button>
    </form>
    <?php if (!in_array($account['login'], ['viewer1', 'viewer2'], true)): ?>
    <details><summary>Удалить аккаунт</summary><p>Удаление доступно только для пустой полки.</p>
        <form method="post" action="/?page=admin-users"><?= csrfField() ?><input type="hidden" name="user_id" value="<?= h($account['id']) ?>"><button name="action" value="delete">Подтвердить удаление</button></form>
    </details><?php endif; ?>
<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></section>
