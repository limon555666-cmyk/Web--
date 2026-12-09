<?php
$since = valid_date(input('from')) ? input('from') : date('Y-m-01');
$until = valid_date(input('to')) ? input('to') : date('Y-m-d');
if ($since > $until) [$since, $until] = [$until, $since];
$rows = booking_rows(null, '', $since, $until);
$counts = array_fill_keys(array_keys(STATUSES),0);
$destinations = [];
foreach ($rows as $row) {
    ++$counts[$row['status']];
    $destinations[$row['destination']] = ($destinations[$row['destination']] ?? 0) + 1;
}
arsort($destinations);
?>
<form class="panel filters staff-filter" action="index.php" method="get">
    <input type="hidden" name="page" value="staff"><input type="hidden" name="tab" value="stats">
    <label>Период с<input type="date" name="from" value="<?= e($since) ?>" required></label>
    <label>По<input type="date" name="to" value="<?= e($until) ?>" required></label>
    <button class="button outline" type="submit">Обновить</button>
</form>
<section class="staff-section">
    <div class="section-heading"><h2>Заявки за период</h2><p><?= e(date_label($since)) ?> — <?= e(date_label($until)) ?></p></div>
    <div class="metrics"><?php foreach ($counts as $key => $value): ?><div class="panel"><span><?= e(STATUSES[$key]) ?></span><strong><?= e($value) ?></strong></div><?php endforeach; ?></div>
</section>
<section class="panel staff-section">
    <h2>Направления по числу заявок</h2>
    <?php if (!$destinations): ?><p>В этом периоде заявок нет.</p><?php endif; ?>
    <?php foreach ($destinations as $name => $count): ?>
        <div class="stat-row"><span><?= e($name) ?></span><meter min="0" max="<?= e(count($rows)) ?>" value="<?= e($count) ?>"><?= e($count) ?></meter><strong><?= e($count) ?></strong></div>
    <?php endforeach; ?>
</section>
