<?php
$dates = all("SELECT x.*,x.capacity-COALESCE((SELECT SUM(b.people) FROM bookings b
    WHERE b.departure_id=x.id AND b.status <> 'cancelled'),0) AS available FROM departures x
    WHERE x.tour_id=? AND x.is_open=1 AND x.starts_on>=? ORDER BY x.starts_on", [$tour['id'],date('Y-m-d')]);
$availableDates = array_values(array_filter($dates, fn(array $date): bool => $date['available'] > 0));
$selectedDeparture = $availableDates[0] ?? null;
foreach ($availableDates as $date) {
    if ((string) $date['id'] === input('departure')) $selectedDeparture = $date;
}
$photos = tour_photos($tour['image']);
$tourist = $current && $current['role'] === 'tourist';
$saved = $tourist && one('SELECT tour_id FROM favorites WHERE user_id=? AND tour_id=?', [$current['id'],$tour['id']]);
?>
<div class="wrap inner">
    <a class="back" href="<?= e(url('catalog')) ?>">← Каталог туров</a>
    <header class="tour-heading">
        <div><p class="eyebrow"><?= e($tour['country']) ?> / <?= e(CATEGORIES[$tour['category']]) ?></p>
            <h1 class="reveal-text"><?= e($tour['title']) ?></h1><?php if ($tour['summary'] !== ''): ?><p><?= e($tour['summary']) ?></p><?php endif; ?></div>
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
            <?php if ($photos): ?>
                <section class="tour-gallery" aria-labelledby="gallery-title" data-gallery>
                    <h2 id="gallery-title">Что увидите в поездке</h2>
                    <?php foreach ($photos as $index => $photo): ?>
                        <figure id="tour-photo-<?= $index ?>" data-gallery-slide>
                            <img class="tour-photo" src="assets/images/<?= e($photo['file']) ?>" alt="<?= e($photo['label']) ?>" width="780" height="490" <?= $index === 0 ? '' : 'loading="lazy"' ?>>
                            <figcaption>
                                <span><?= e($photo['label']) ?></span>
                                <?php if (!empty($photo['source'])): ?>
                                    <a href="<?= e($photo['source']) ?>"><?= e($photo['author'] ?: 'Wikimedia Commons') ?></a>
                                    <?php if ($photo['license_url'] !== ''): ?> · <a href="<?= e($photo['license_url']) ?>"><?= e($photo['license']) ?></a><?php else: ?> · <?= e($photo['license']) ?><?php endif; ?>
                                <?php else: ?><small>Иллюстрация маршрута</small><?php endif; ?>
                            </figcaption>
                        </figure>
                    <?php endforeach; ?>
                    <?php if (count($photos) > 1): ?>
                        <div class="gallery-thumbs" data-gallery-controls hidden>
                            <?php foreach ($photos as $index => $photo): ?>
                                <button type="button" aria-label="<?= e($photo['label']) ?>" aria-controls="tour-photo-<?= $index ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" data-gallery-select="<?= $index ?>">
                                    <img src="assets/images/<?= e($photo['file']) ?>" alt="" width="100" height="68" loading="lazy">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php else: ?><img class="tour-photo" src="assets/images/<?= e(cover_photo($tour['image'])) ?>" alt="" width="780" height="490"><?php endif; ?>
            <?php if ($tour['itinerary'] !== ''): ?><section><h2>Программа</h2><ol class="itinerary"><?php foreach (preg_split('/\R/u',$tour['itinerary']) as $stop): if (trim($stop) === '') continue; ?>
                <li><?= e($stop) ?></li><?php endforeach; ?></ol></section><?php endif; ?>
            <?php if ($tour['includes_text'] !== ''): ?><section><h2>Что входит</h2><p><?= e($tour['includes_text']) ?></p></section><?php endif; ?>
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
                            <?php foreach ($availableDates as $date): ?><option value="<?= e($date['id']) ?>" <?= $date['id'] === $selectedDeparture['id'] ? 'selected' : '' ?> data-capacity="<?= e(min(10,$date['available'])) ?>"><?= e(date_label($date['starts_on'])) ?> · <?= e(SEASONS[season_for($date['starts_on'])][0]) ?> · мест <?= e($date['available']) ?></option><?php endforeach; ?>
                        </select></label>
                        <label>Туристов<input type="number" name="people" min="1" max="<?= e(min(10,$selectedDeparture['available'])) ?>" value="1" required></label>
                        <label>Имя<input name="name" autocomplete="name" required maxlength="80" value="<?= e($current['name']) ?>"></label>
                        <label>Электронная почта<input type="email" name="email" autocomplete="email" required maxlength="190" value="<?= e($current['email']) ?>"></label>
                        <label>Комментарий <span class="muted">(по желанию)</span><textarea name="note" rows="2" maxlength="500"></textarea></label>
                        <div class="total"><span>Стоимость</span><output aria-live="polite"><?= e(rub($tour['price'])) ?></output></div>
                        <button class="button primary" type="submit">Отправить заявку</button>
                    </form>
                <?php elseif (!$current): ?>
                    <ul class="date-list"><?php foreach ($availableDates as $date): ?><li><?= e(date_label($date['starts_on'])) ?> <span>мест <?= e($date['available']) ?></span></li><?php endforeach; ?></ul>
                    <?php
                    $loginParams = ['tour' => $tour['slug']];
                    if (input('departure') === (string) $selectedDeparture['id']) {
                        $loginParams['departure'] = $selectedDeparture['id'];
                    }
                    ?>
                    <a class="button primary" href="<?= e(url('login', $loginParams)) ?>">Войти для заявки</a>
                <?php else: ?>
                    <p>Оформление заявок доступно в кабинете туриста.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>На ближайшие даты мест пока нет.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
