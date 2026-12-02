<section class="form-page narrow"><span class="eyebrow">Личный кабинет</span><h1><?= e($title) ?></h1>
    <form class="form card" method="post"><?php csrfField(); ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($register): ?>
            <label>Тип аккаунта<select name="account_type">
                <option value="person">Физическое лицо</option><option value="business" <?= $type === 'business' ? 'selected' : '' ?>>Предприятие</option>
            </select></label>
            <label>IDNO (только для предприятия)<input name="idno" inputmode="numeric" maxlength="13" value="<?= e($idno) ?>"></label>
        <?php endif; ?>
        <label>Электронная почта<input type="email" name="email" autocomplete="username" value="<?= e($email) ?>" required></label>
        <label>Пароль<input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
        <button class="button primary"><?= $register ? 'Создать аккаунт' : 'Войти' ?></button>
    </form>
</section>
