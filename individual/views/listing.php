<a class="back-link" href="<?= e(url()) ?>">← В каталог</a>
<article class="detail card">
    <?php $name = $item['make'] . ' ' . $item['model']; $photo = MODEL_PHOTOS[$name] ?? null; ?>
    <?php if ($photo): ?>
        <figure class="detail-photo">
            <img src="assets/vehicles/<?= e($photo[0]) ?>.jpg" alt="<?= e($name) ?>">
            <figcaption><?= e($item['category']) ?> · Фото модели. <a href="https://commons.wikimedia.org/?curid=<?= $photo[2] ?>"><?= e($photo[1]) ?> / Wikimedia Commons</a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>.</figcaption>
        </figure>
    <?php else: ?>
        <div class="detail-visual"><span><?= e($item['category']) ?></span><p>Фотографии пока нет</p><small>КИШИНЁВ</small></div>
    <?php endif; ?>
    <div class="detail-copy"><span class="eyebrow"><?= $item['status'] === 'sold' ? 'Продано' : 'В продаже' ?> · <?= $item['year'] ?></span>
        <h1><?= e($item['make']) ?><br><?= e($item['model']) ?></h1>
        <p class="detail-description"><?= e($item['description']) ?></p>
        <div class="specs"><span><b><?= $item['seats'] ?></b> мест</span><span><b>Кишинёв</b> осмотр</span></div>
        <div class="detail-price"><?= e(price($item['price_bani'])) ?></div>
        <?php if ($item['status'] === 'available'): ?>
            <form class="inquiry-form" method="post"><?php csrfField(); ?>
                <label>Почта для связи<input type="email" name="contact_email" value="<?= e($user['email'] ?? '') ?>" required></label>
                <button class="button primary">Оставить заявку на осмотр</button><small>Продавец согласует время осмотра по почте. Сделка проходит вне сайта.</small>
            </form>
        <?php else: ?><p>Этот транспорт продан. Новые заявки не принимаются.</p><?php endif; ?>
    </div>
</article>
