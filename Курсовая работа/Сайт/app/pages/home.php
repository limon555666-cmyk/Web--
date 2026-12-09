<section class="hero">
    <img class="hero-image" src="assets/images/hero.webp" alt="" width="1600" height="900" fetchpriority="high">
    <div class="wrap hero-copy">
        <p class="eyebrow"><span aria-hidden="true">✦</span> Турагентство из Воронежа</p>
        <h1>Путешествия<br>начинаются здесь</h1>
        <p class="hero-lead">Туры по России и за рубеж с понятными маршрутами, датами и ценами.</p>
        <a class="button primary" href="<?= e(url('catalog')) ?>">Посмотреть туры <span aria-hidden="true">↗</span></a>
    </div>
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
</div>
