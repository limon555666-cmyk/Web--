<?php
$teriberka = array_values(array_filter(tour_photos('murmansk.webp'), static fn(array $photo): bool =>
    str_contains($photo['label'], 'Териберк')));
$scenes = [['Алтай','hero.webp'], ['Которская бухта',cover_photo('kotor.webp')],
    ['Териберка',$teriberka[0]['file'] ?? cover_photo('murmansk.webp')]];
$scenes = array_values(array_filter($scenes, static fn(array $scene): bool => $scene[0] === 'Алтай' || $scene[1] !== 'hero.webp'));
?>
<section class="hero" data-hero>
    <div class="hero-scenes" aria-hidden="true">
        <?php foreach ($scenes as $index => [$place,$image]): ?>
            <img class="hero-image <?= $index === 0 ? 'is-current' : '' ?>" width="1600" height="900" alt=""
                <?= $index === 0 ? 'src' : 'data-src' ?>="assets/images/<?= e($image) ?>" <?= $index === 0 ? 'fetchpriority="high"' : '' ?> data-hero-scene>
        <?php endforeach; ?>
    </div>
    <div class="wrap hero-copy">
        <p class="eyebrow"><span aria-hidden="true">✦</span> Турагентство из Воронежа</p>
        <p class="hero-greeting" data-greeting data-name="<?= e($current['name'] ?? '') ?>"><?= e(greeting($current['name'] ?? '')) ?></p>
        <h1 class="reveal-text">Путешествия<br>начинаются здесь</h1>
        <p class="hero-lead">Туры по России и за рубеж с понятными маршрутами, датами и ценами.</p>
        <a class="button primary" href="<?= e(url('catalog')) ?>">Посмотреть туры <span aria-hidden="true">↗</span></a>
    </div>
    <?php if (count($scenes) > 1): ?>
        <div class="wrap hero-controls" data-hero-controls hidden>
            <div class="hero-switch" aria-label="Локации на главной">
                <?php foreach ($scenes as $index => [$place]): ?>
                    <button type="button" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>" data-hero-select="<?= $index ?>"><?= e($place) ?></button>
                <?php endforeach; ?>
                <button type="button" class="hero-pause" aria-label="Приостановить смену фона" data-hero-pause>Ⅱ</button>
            </div>
        </div>
    <?php endif; ?>
</section>
<div class="wrap">
    <nav class="destinations" aria-label="Быстрый выбор направления">
        <a href="<?= e(url('catalog',['zone'=>'ru'])) ?>">По России <b aria-hidden="true">↗</b></a>
        <a href="<?= e(url('catalog',['zone'=>'abroad'])) ?>">За рубеж <b aria-hidden="true">↗</b></a>
        <a href="<?= e(url('catalog',['kind'=>'active'])) ?>">Активный отдых <b aria-hidden="true">↗</b></a>
    </nav>
    <section class="section" aria-labelledby="selected">
        <div class="section-heading"><h2 id="selected">Куда поедем?</h2><a href="<?= e(url('catalog')) ?>">Все направления ↗</a></div>
        <?php tour_cards(catalog([], true)); ?>
    </section>
    <section class="promo" aria-label="Идеи для короткой поездки">
        <div><p class="eyebrow">Маршруты на выходные</p><h2>Несколько дней в новом городе</h2></div>
        <a class="button light" href="<?= e(url('catalog',['kind'=>'city','sort'=>'short'])) ?>">Смотреть городские туры ↗</a>
    </section>
    <section class="section seasonal-home" aria-labelledby="seasonal-title">
        <div class="section-heading"><h2 id="seasonal-title">Когда поедем?</h2><a href="<?= e(url('calendar')) ?>">Календарь выездов ↗</a></div>
        <div class="seasonal-links">
            <?php foreach (SEASONS as $key => [$name]): ?><a class="panel" href="<?= e(url('catalog',['season'=>$key])) ?>"><?= e($name) ?> <span aria-hidden="true">↗</span></a><?php endforeach; ?>
        </div>
    </section>
    <div class="travel-status" data-status-line>
        <strong>На ближайший выезд</strong>
        <?php
        $nextTrips = all("SELECT x.starts_on,t.title,t.slug FROM departures x JOIN tours t ON t.id=x.tour_id
            WHERE x.starts_on>=? AND x.is_open=1 AND t.is_published=1 AND t.is_archived=0
            AND x.capacity>(SELECT COALESCE(SUM(b.people),0) FROM bookings b WHERE b.departure_id=x.id AND b.status <> 'cancelled')
            ORDER BY x.starts_on,t.id LIMIT 4", [date('Y-m-d')]);
        ?>
        <?php if ($nextTrips): ?>
            <div class="marquee-viewport"><div class="marquee-track">
                <?php foreach ([0,1] as $copy): ?><ul <?= $copy ? 'aria-hidden="true"' : '' ?>>
                    <?php foreach ($nextTrips as $trip): ?><li><?= e(date_label($trip['starts_on'])) ?> · <?= e($trip['title']) ?></li><?php endforeach; ?>
                </ul><?php endforeach; ?>
            </div></div>
            <button type="button" class="button compact outline" data-status-pause hidden>Пауза</button>
        <?php else: ?><span>Ближайшие даты появятся в календаре.</span><?php endif; ?>
    </div>
</div>
