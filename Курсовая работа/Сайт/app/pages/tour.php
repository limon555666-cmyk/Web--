<?php
$dates = all("SELECT x.*,x.capacity-COALESCE((SELECT SUM(b.people) FROM bookings b
    WHERE b.departure_id=x.id AND b.status <> 'cancelled'),0) AS available FROM departures x
    WHERE x.tour_id=? AND x.is_open=1 AND x.starts_on>=? ORDER BY x.starts_on", [$tour['id'],date('Y-m-d')]);
$availableDates = array_values(array_filter($dates, fn(array $date): bool => $date['available'] > 0));
$tourist = $current && $current['role'] === 'tourist';
$saved = $tourist && one('SELECT tour_id FROM favorites WHERE user_id=? AND tour_id=?', [$current['id'],$tour['id']]);
?>
<div class="wrap inner">
    <a class="back" href="<?= e(url('catalog')) ?>">← Каталог туров</a>
    <header class="tour-heading">
        <div><p class="eyebrow"><?= e($tour['country']) ?> / <?= e(CATEGORIES[$tour['category']]) ?></p>
            <h1><?= e($tour['title']) ?></h1><p><?= e($tour['summary']) ?></p></div>
        <?php if ($tourist): ?>
            <form method="post" action="action.php">
                <?php hidden_action('favorite'); ?>
                <input type="hidden" name="tour_id" value="<?= e($tour['id']) ?>">
                <input type="hidden" name="slug" value="<?= e($tour['slug']) ?>">
                <input type="hidden" name="remove" value="<?= $saved ? '1' : '0' ?>">
                <button class="button outline" type="submit"><?= $saved ? 'Убрать из избранного' : 'В избранное' ?></button>
            </form>
        <?php endif; ?>
    </header>
    <div class="tour-layout">
        <div class="tour-story">
            <img class="tour-photo" src="assets/images/<?= e($tour['image']) ?>" alt="<?= e($tour['destination']) ?>" width="420" height="280">
            <section><h2>Программа</h2><ol class="itinerary"><?php foreach (preg_split('/\R/u',$tour['itinerary']) as $stop): if (trim($stop) === '') continue; ?>
                <li><?= e($stop) ?></li><?php endforeach; ?></ol></section>
            <section><h2>Что входит</h2><p><?= e($tour['includes_text']) ?></p></section>
        </div>
        <section class="panel booking" aria-labelledby="booking-title">
            <p class="meta"><?= e($tour['days']) ?> дн. · Цена за человека</p>
            <p class="price"><?= e(rub($tour['price'])) ?></p><h2 id="booking-title">Выезд и заявка</h2>
            <?php if ($availableDates): ?>
                <p class="countdown" data-countdown="<?= e($availableDates[0]['starts_on']) ?>">Ближайший выезд <?= e(date_label($availableDates[0]['starts_on'])) ?></p>
                <?php if ($tourist): ?>
                    <form class="fields" action="action.php" method="post" data-calculator data-price="<?= e($tour['price']) ?>">
                        <?php hidden_action('book'); ?>
                        <input type="hidden" name="slug" value="<?= e($tour['slug']) ?>">
                        <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(16))) ?>">
                        <label>Дата выезда<select name="departure" required>
                            <?php foreach ($availableDates as $date): ?><option value="<?= e($date['id']) ?>" data-capacity="<?= e(min(10,$date['available'])) ?>"><?= e(date_label($date['starts_on'])) ?> · мест <?= e($date['available']) ?></option><?php endforeach; ?>
                        </select></label>
                        <label>Туристов<input type="number" name="people" min="1" max="<?= e(min(10,$availableDates[0]['available'])) ?>" value="1" required></label>
                        <label>Имя<input name="name" autocomplete="name" required maxlength="80" value="<?= e($current['name']) ?>"></label>
                        <label>Электронная почта<input type="email" name="email" autocomplete="email" required maxlength="190" value="<?= e($current['email']) ?>"></label>
                        <label>Комментарий <span class="muted">(по желанию)</span><textarea name="note" rows="2" maxlength="500"></textarea></label>
                        <div class="total"><span>Стоимость</span><output aria-live="polite"><?= e(rub($tour['price'])) ?></output></div>
                        <button class="button primary" type="submit">Отправить заявку</button>
                    </form>
                <?php elseif (!$current): ?>
                    <ul class="date-list"><?php foreach ($availableDates as $date): ?><li><?= e(date_label($date['starts_on'])) ?> <span>мест <?= e($date['available']) ?></span></li><?php endforeach; ?></ul>
                    <a class="button primary" href="<?= e(url('login')) ?>">Войти для заявки</a>
                <?php else: ?>
                    <p>Оформление заявок доступно в кабинете туриста.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>На ближайшие даты мест пока нет.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
