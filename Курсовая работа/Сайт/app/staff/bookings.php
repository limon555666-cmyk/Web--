<?php
$status = array_key_exists(input('status'),STATUSES) ? input('status') : '';
$search = input('q');
$rows = booking_rows(null, $status, search: $search);
?>
<form class="panel filters staff-filter" action="index.php" method="get">
    <input type="hidden" name="page" value="staff"><input type="hidden" name="tab" value="bookings">
    <label>Номер, имя или почта<input type="search" name="q" value="<?= e($search) ?>" maxlength="190"></label>
    <label>Статус<select name="status"><option value="">Все заявки</option><?php choices(STATUSES,$status); ?></select></label>
    <button class="button outline">Показать</button>
    <?php if ($search !== '' || $status !== ''): ?><a href="<?= e(url('staff',['tab'=>'bookings'])) ?>">Сбросить</a><?php endif; ?>
</form>
<div class="booking-list">
    <?php if (!$rows): ?><p class="panel empty">По этим условиям заявок нет.</p><?php endif; ?>
    <?php foreach ($rows as $item): ?>
        <article class="panel booking-row">
            <div><p class="meta">№ <?= e($item['id']) ?> · <?= e(date_label($item['created_at'])) ?></p>
                <h2><?= e($item['title']) ?></h2>
                <p><?= e($item['contact_name']) ?> · <?= e($item['contact_email']) ?></p>
                <p>Выезд <?= e(date_label($item['starts_on'])) ?> · Туристов <?= e($item['people']) ?><?php if ($item['demo_paid_at']): ?> · Оплата учебная<?php endif; ?></p>
                <?php if ($item['note'] !== ''): ?><p class="comment"><?= e($item['note']) ?></p><?php endif; ?>
            </div>
            <div class="booking-state"><span class="status <?= e($item['status']) ?>"><?= e(STATUSES[$item['status']]) ?></span><strong><?= e(rub($item['people']*$item['price_per_person'])) ?></strong></div>
            <?php $next = match ($item['status']) {'new'=>['confirmed','cancelled'],'confirmed'=>['completed','cancelled'],default=>[]}; ?>
            <?php if ($next): ?>
                <form class="actions" method="post" action="action.php">
                    <?php hidden_action('booking_status'); ?><input type="hidden" name="id" value="<?= e($item['id']) ?>">
                    <input type="hidden" name="booking_q" value="<?= e($search) ?>">
                    <input type="hidden" name="booking_filter_status" value="<?= e($status) ?>">
                    <label>Новый статус <select name="status"><?php foreach ($next as $value): ?><option value="<?= e($value) ?>"><?= e(STATUSES[$value]) ?></option><?php endforeach; ?></select></label>
                    <button class="button primary" type="submit">Сохранить статус</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
