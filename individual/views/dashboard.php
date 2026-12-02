<section class="dashboard-head"><div><span class="eyebrow"><?= $business ? 'Предприятие' : 'Аккаунт' ?></span><h1>Личный кабинет</h1>
    <p><?= e($user['email']) ?><?= $business ? ' · IDNO ' . e($user['idno']) : '' ?></p></div>
    <?php if ($business): ?><a class="button primary" href="<?= e(url('listing_create')) ?>">Новое объявление</a><?php endif; ?>
</section>
<?php if ($business): ?>
    <h2>Мои объявления</h2>
    <?php if (!$mine): ?><p class="empty card">Объявлений пока нет.</p>
    <?php else: ?><div class="table-wrap card"><table><thead><tr><th>Транспорт</th><th>Цена</th><th>Статус</th><th>Действия</th></tr></thead><tbody>
        <?php foreach ($mine as $item): ?><tr>
            <td><a href="<?= e(url('listing', ['id'=>$item['id']])) ?>"><?= e($item['make'].' '.$item['model']) ?></a></td>
            <td><?= e(price($item['price_bani'])) ?></td><td><?= $item['status'] === 'sold' ? 'Продано' : 'В продаже' ?></td>
            <td><a href="<?= e(url('listing_edit', ['id'=>$item['id']])) ?>">Изменить</a>
                <?php if ($item['status'] === 'available'): ?><form method="post" action="<?= e(url('sell')) ?>"><?php csrfField(); ?>
                    <input type="hidden" name="id" value="<?= $item['id'] ?>"><button class="button ghost">Отметить продажу</button>
                </form><?php endif; ?>
            </td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
<?php endif; ?>
<h2><?= $business ? 'Полученные заявки' : 'Мои заявки на осмотр' ?></h2>
<?php if (!$inquiries): ?><p class="empty card">Заявок пока нет.</p>
<?php else: ?><div class="inquiry-list">
    <?php foreach ($inquiries as $inquiry): ?><article class="inquiry card">
        <div><a href="<?= e(url('listing', ['id'=>$inquiry['id']])) ?>"><?= e($inquiry['make'].' '.$inquiry['model']) ?></a>
            <small><?= e($inquiry['created_at']) ?> UTC</small></div><span><?= e($inquiry['contact_email']) ?></span>
    </article><?php endforeach; ?>
</div><?php endif; ?>
