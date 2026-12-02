<section class="error-page"><span class="eyebrow">Ошибка <?= http_response_code() ?></span><h1><?= e($message) ?></h1>
    <a class="button primary" href="<?= e(url()) ?>">В каталог</a>
    <?php if ($user): ?><a class="button ghost" href="<?= e(url('dashboard')) ?>">В кабинет</a><?php endif; ?>
</section>
