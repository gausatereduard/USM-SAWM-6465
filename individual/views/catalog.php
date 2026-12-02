<section class="hero">
    <div><span class="eyebrow">Каталог · Кишинёв</span><h1>Автобусы и <em>микроавтобусы</em></h1>
        <p class="lead">Выберите транспорт и оставьте продавцу почту для осмотра. Регистрация для этого не нужна.</p></div>
    <aside class="hero-note"><span class="route-line">МЕСТО ОСМОТРА</span><strong>Кишинёв,<br>Молдова</strong><span>Продажа напрямую у предприятия</span></aside>
</section>
<section class="catalog-head"><div><span class="eyebrow">Объявления</span><h2>Выбор транспорта</h2></div>
    <form class="search" method="get">
        <label>Поиск<input name="q" value="<?= e($search) ?>" placeholder="Марка или модель"></label>
        <label>Категория<select name="category"><option value="">Все категории</option>
            <?php foreach ($categories as $option): ?>
                <option value="<?= $option['id'] ?>" <?= (string) $option['id'] === $category ? 'selected' : '' ?>><?= e($option['name']) ?></option>
            <?php endforeach; ?>
        </select></label><button class="button primary">Найти</button>
    </form>
</section>
<?php if (!$rows): ?>
    <div class="empty card"><h2>Подходящего транспорта нет</h2><a class="button ghost" href="<?= e(url()) ?>">Сбросить фильтры</a></div>
<?php else: ?><div class="listing-grid">
    <?php foreach ($rows as $item):
        $name = $item['make'] . ' ' . $item['model'];
        $photo = MODEL_PHOTOS[$name] ?? null;
    ?>
        <article class="listing-card card <?= $item['status'] === 'sold' ? 'is-sold' : '' ?>">
            <a class="listing-link" href="<?= e(url('listing', ['id' => $item['id']])) ?>" aria-labelledby="name-<?= $item['id'] ?>">
            <div class="vehicle-visual">
                <?php if ($photo): ?><img src="assets/vehicles/<?= e($photo[0]) ?>.jpg" alt="<?= e($name) ?>" loading="lazy"><?php else: ?><b>Без фото</b><?php endif; ?>
                <span><?= e($item['category']) ?></span>
            </div>
            <div class="listing-body"><div class="listing-meta"><span><?= $item['status'] === 'sold' ? 'Продано' : 'В продаже' ?></span><span><?= $item['year'] ?></span></div>
                <h3 id="name-<?= $item['id'] ?>"><?= e($item['make']) ?> <strong><?= e($item['model']) ?></strong></h3><p><?= e($item['seats']) ?> мест · Кишинёв</p>
                <div class="listing-foot"><strong><?= e(price($item['price_bani'])) ?></strong><span class="button outlined">Подробнее</span></div>
            </div>
            </a>
        </article>
    <?php endforeach; ?>
</div><?php endif; ?>
