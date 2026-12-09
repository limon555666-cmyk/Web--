<?php
$tab = input('tab') === 'favorites' ? 'favorites' : 'bookings';
?>
<div class="wrap inner">
    <div class="section-heading account-heading">
        <header class="page-heading"><h1>Личный кабинет</h1><p data-greeting data-name="<?= e($current['name']) ?>">Привет, <?= e($current['name']) ?>!</p></header>
        <?php logout_form(); ?>
    </div>
    <nav class="tabs" aria-label="Личный кабинет">
        <a href="<?= e(url('account')) ?>" <?= $tab === 'bookings' ? 'aria-current="page"' : '' ?>>Мои заявки</a>
        <a href="<?= e(url('account',['tab'=>'favorites'])) ?>" <?= $tab === 'favorites' ? 'aria-current="page"' : '' ?>>Избранное</a>
    </nav>
    <?php if ($tab === 'favorites'): ?>
        <?php $saved = all('SELECT t.*,d.name AS destination,d.country,d.zone FROM favorites f JOIN tours t ON t.id=f.tour_id
            JOIN destinations d ON d.id=t.destination_id WHERE f.user_id=? AND t.is_published=1 ORDER BY t.id', [$current['id']]); ?>
        <?php if ($saved): tour_cards($saved); else: ?><div class="panel empty"><p>Здесь появятся сохранённые туры.</p><a href="<?= e(url('catalog')) ?>">Перейти в каталог</a></div><?php endif; ?>
    <?php else: ?>
        <?php $bookings = booking_rows((int) $current['id']); ?>
        <?php if (!$bookings): ?><div class="panel empty"><p>У тебя пока нет заявок.</p><a href="<?= e(url('catalog')) ?>">Выбрать тур</a></div><?php endif; ?>
        <div class="booking-list">
        <?php foreach ($bookings as $entry): ?>
            <article class="panel booking-row">
                <div>
                    <p class="meta">Заявка № <?= e($entry['id']) ?> · <?= e(date_label($entry['created_at'])) ?></p>
                    <h2><?= e($entry['title']) ?></h2>
                    <p>Выезд <?= e(date_label($entry['starts_on'])) ?> · Туристов <?= e($entry['people']) ?></p>
                    <?php if ($entry['demo_paid_at']): ?><p>Демонстрационная оплата отмечена <?= e(date_label($entry['demo_paid_at'])) ?>.</p><?php endif; ?>
                </div>
                <div class="booking-state">
                    <span class="status <?= e($entry['status']) ?>"><?= e(STATUSES[$entry['status']]) ?></span>
                    <strong><?= e(rub($entry['people'] * $entry['price_per_person'])) ?></strong>
                </div>
                <?php if ($entry['status'] === 'confirmed' && !$entry['demo_paid_at']): ?>
                    <details class="demo-payment">
                        <summary>Демонстрационная оплата</summary>
                        <p>Деньги не списываются. Платёжные реквизиты не нужны.</p>
                        <form class="actions" action="action.php" method="post">
                            <?php hidden_action('pay'); ?><input type="hidden" name="id" value="<?= e($entry['id']) ?>">
                            <label>Способ <select name="method"><option value="card">Учебная карта</option><option value="sbp">Учебная СБП</option></select></label>
                            <button class="button primary" type="submit">Подтвердить имитацию</button>
                        </form>
                    </details>
                <?php endif; ?>
                <?php if (in_array($entry['status'], ['new','confirmed'], true) && !$entry['demo_paid_at']): ?>
                    <form class="cancel-form" action="action.php" method="post">
                        <?php hidden_action('cancel'); ?><input type="hidden" name="id" value="<?= e($entry['id']) ?>">
                        <button class="text-button" type="submit">Отменить заявку</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
