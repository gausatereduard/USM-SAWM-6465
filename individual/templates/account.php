<?php $register = $page === 'register'; ?>
<section class="account"><p class="eyebrow">Читательский билет / Киноархив</p><h1><?= h($title) ?></h1>
<p class="lead"><?= $register ? 'Заведите свою полку для фильмов и заметок.' : 'Войдите, чтобы вернуться к своей коллекции.' ?></p>
<form class="card form-card" method="post"><?= csrfField() ?>
<?php if ($error !== ''): ?><p class="notice warning" role="alert"><?= h($error) ?></p><?php endif; ?>
<label for="login">Логин</label><input id="login" name="login" value="<?= h(field($_POST, 'login')) ?>" required maxlength="32" autocomplete="username" <?= $register ? 'aria-describedby="login-hint"' : '' ?>>
<?php if ($register): ?><small id="login-hint">3–32 латинские буквы, цифры, дефис или знак подчёркивания.</small><?php endif; ?>
<label for="password">Пароль</label><input id="password" name="password" type="password" required autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'aria-describedby="password-hint"' : '' ?>>
<?php if ($register): ?><small id="password-hint">От 10 до 72 байт. Латинские буквы занимают по одному байту.</small><?php endif; ?>
<button class="primary"><?= $register ? 'Создать аккаунт' : 'Войти' ?></button></form>
<a href="/?page=<?= $register ? 'login' : 'register' ?>"><?= $register ? 'Уже есть аккаунт? Войти' : 'Нет аккаунта? Зарегистрироваться' ?></a></section>
