<section class="form-page"><a class="back-link" href="<?= e(url('dashboard')) ?>">← В кабинет</a><h1><?= e($title) ?></h1>
    <form class="form card" method="post"><?php csrfField(); ?>
        <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <div class="form-grid">
            <?php foreach (['make'=>'Марка','model'=>'Модель','year'=>'Год выпуска','seats'=>'Число мест','price'=>'Цена, MDL'] as $key => $caption): ?>
                <label><?= e($caption) ?><input name="<?= $key ?>" value="<?= e($fields[$key] ?? '') ?>" required></label>
            <?php endforeach; ?>
            <label>Категория<select name="category_id" required><option value="">Выберите категорию</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>" <?= (int) ($fields['category_id'] ?? 0) === $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select></label>
        </div>
        <label>Описание<textarea name="description" rows="5" required><?= e($fields['description'] ?? '') ?></textarea></label>
        <button class="button primary">Сохранить объявление</button>
    </form>
</section>
