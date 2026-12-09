<?php
$thisMonth = new DateTimeImmutable('first day of this month 00:00:00');
$lastMonth = $thisMonth->modify('+12 months');
$lastDate = one('SELECT MAX(x.starts_on) AS last_date FROM departures x JOIN tours t ON t.id=x.tour_id
    WHERE x.is_open=1 AND t.is_published=1 AND t.is_archived=0')['last_date'] ?? null;
if ($lastDate !== null) {
    $lastMonth = max($lastMonth, (new DateTimeImmutable($lastDate))->modify('first day of this month'));
}
$requested = input('month') . '-01';
$month = valid_date($requested) ? new DateTimeImmutable($requested) : $thisMonth;
$month = max($thisMonth, min($month, $lastMonth));
$monthKey = $month->format('Y-m');
$dates = all("SELECT x.id, x.starts_on, t.slug, t.title, t.price, d.name AS destination,
    x.capacity-COALESCE((SELECT SUM(b.people) FROM bookings b WHERE b.departure_id=x.id AND b.status <> 'cancelled'),0) AS available
    FROM departures x JOIN tours t ON t.id=x.tour_id JOIN destinations d ON d.id=t.destination_id
    WHERE x.starts_on >= ? AND x.starts_on < ? AND x.is_open=1 AND t.is_published=1 AND t.is_archived=0
    HAVING available > 0 ORDER BY x.starts_on,t.title",
    [max($month->format('Y-m-d'),date('Y-m-d')), $month->modify('+1 month')->format('Y-m-d')]);
$byDate = [];
foreach ($dates as $item) $byDate[(int) substr($item['starts_on'], 8)][] = $item;
$firstWeekday = (int) $month->format('N');
$monthLength = (int) $month->format('t');
$monthName = MONTHS[(int) $month->format('n')] . ' ' . $month->format('Y');
?>
<div class="wrap inner">
    <?php page_heading('Календарь выездов', 'Выберите месяц или сезон. В календаре отмечены даты, на которые ещё есть места.'); ?>
    <nav class="tabs season-links" aria-label="Туры по сезонам">
        <?php foreach (SEASONS as $code => [$name]): ?><a href="<?= e(url('catalog',['season'=>$code])) ?>"><?= e($name) ?> · туры</a><?php endforeach; ?>
    </nav>
    <section class="panel travel-calendar" aria-labelledby="calendar-title">
        <div class="section-heading calendar-heading">
            <h2 id="calendar-title"><?= e($monthName) ?></h2>
            <nav class="actions" aria-label="Выбор месяца">
                <?php if ($month > $thisMonth): ?><a class="button outline compact" href="<?= e(url('calendar',['month'=>$month->modify('-1 month')->format('Y-m')])) ?>">← Предыдущий</a><?php endif; ?>
                <?php if ($month < $lastMonth): ?><a class="button outline compact" href="<?= e(url('calendar',['month'=>$month->modify('+1 month')->format('Y-m')])) ?>">Следующий →</a><?php endif; ?>
            </nav>
        </div>
        <form class="calendar-picker actions" action="index.php" method="get">
            <input type="hidden" name="page" value="calendar">
            <label>Месяц<input type="month" name="month" value="<?= e($monthKey) ?>" min="<?= e($thisMonth->format('Y-m')) ?>" max="<?= e($lastMonth->format('Y-m')) ?>" required></label>
            <button type="submit" class="button primary compact">Показать</button>
        </form>
        <table class="month-grid" aria-label="<?= e($monthName) ?>">
            <thead><tr><?php foreach (['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $day): ?><th scope="col"><?= e($day) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php for ($cell = 1; $cell <= $monthLength + $firstWeekday - 1 || ($cell - 1) % 7 !== 0; $cell++):
                $day = $cell - $firstWeekday + 1;
                if ($cell % 7 === 1) echo '<tr>';
                if ($day < 1 || $day > $monthLength): ?><td></td>
                <?php elseif (isset($byDate[$day])): ?><td><a href="#day-<?= $day ?>" aria-label="<?= e($day . ' · выездов ' . count($byDate[$day])) ?>"><?= $day ?></a></td>
                <?php else: ?><td><?= $day ?></td><?php endif;
                if ($cell % 7 === 0) echo '</tr>';
            endfor; ?>
            </tbody>
        </table>
    </section>
    <section class="section" aria-labelledby="departure-list">
        <div class="section-heading"><h2 id="departure-list">Выезды в этом месяце</h2></div>
        <?php if (!$byDate): ?><p class="panel">В этом месяце свободных выездов пока нет. Посмотрите соседние месяцы.</p><?php endif; ?>
        <div class="calendar-departures"><?php foreach ($byDate as $day => $items): ?>
            <div class="panel calendar-day" id="day-<?= $day ?>">
                <h3><time datetime="<?= e($items[0]['starts_on']) ?>"><?= e(date_label($items[0]['starts_on'])) ?></time></h3>
                <ul><?php foreach ($items as $item): ?><li>
                    <a href="<?= e(url('tour',['id'=>$item['slug'],'departure'=>$item['id']])) ?>#booking-title"><?= e($item['title']) ?></a>
                    <span><?= e(rub($item['price'])) ?> · мест <?= e($item['available']) ?></span>
                </li><?php endforeach; ?></ul>
            </div>
        <?php endforeach; ?></div>
    </section>
</div>
