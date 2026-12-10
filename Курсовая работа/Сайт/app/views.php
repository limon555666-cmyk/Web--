<?php
declare(strict_types=1);

function open_page(string $title, string $page, ?array $current): void
{
    $notice = take_flash();
    ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Туда Сюда — учебный сайт турагентства из Воронежа. Туры по России и за рубеж.">
    <title><?= e($title) ?> · Туда Сюда</title>
    <link rel="icon" href="assets/images/tuda-mark.webp" type="image/webp">
    <link rel="stylesheet" href="assets/site.css">
    <?php if ($page === 'compare'): ?><link rel="stylesheet" href="assets/catalog-features.css"><?php endif; ?>
    <script defer src="assets/site.js"></script>
</head>
<body>
<a href="#main" class="skip">Перейти к содержанию</a>
<header class="masthead">
    <div class="wrap nav-row">
        <?php brand(); ?>
        <nav class="main-nav" aria-label="Основная навигация">
            <?php
            $zone = input('zone');
            $menu = [['home','Главная',[]], ['catalog','Каталог',[]], ['catalog','По России',['zone'=>'ru']],
                ['catalog','За рубеж',['zone'=>'abroad']], ['calendar','Календарь',[]], ['help','Как забронировать',[]]];
            foreach ($menu as [$name,$label,$params]):
                $active = $page === $name && ($name !== 'catalog' || $zone === ($params['zone'] ?? ''));
            ?>
                <a href="<?= e(url($name,$params)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="nav-actions">
            <?php if ($current): ?>
                <a class="button outline compact" href="<?= e(url($current['role'] === 'tourist' ? 'account' : 'staff')) ?>">Личный кабинет</a>
                <?php logout_form(); ?>
            <?php else: ?>
                <a class="button outline compact" href="<?= e(url('login')) ?>">Войти <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main id="main" tabindex="-1">
    <?php if ($notice): ?>
        <div class="wrap notice <?= e($notice[1]) ?>" role="<?= $notice[1] === 'error' ? 'alert' : 'status' ?>"><?= e($notice[0]) ?></div>
    <?php endif; ?>
    <?php
}

function close_page(): void
{
    ?>
</main>
<footer class="footer">
    <div class="wrap footer-row">
        <?php brand(); ?>
        <p>Воронеж · Учебный проект. Туры и цены демонстрационные.</p>
        <nav class="actions" aria-label="Сведения о сайте"><a href="<?= e(url('photos')) ?>">Фотографии</a><a href="<?= e(url('help')) ?>">Справка</a></nav>
    </div>
</footer>
</body>
</html>
    <?php
}

function hidden_action(string $action): void
{
    ?><input type="hidden" name="csrf" value="<?= e(token()) ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><?php
}

function brand(): void
{
    ?><a class="brand" href="<?= e(url()) ?>" aria-label="Туда Сюда — на главную">
        <img src="assets/images/tuda-mark.webp" alt="" width="45" height="45">
        <span class="brand-name" aria-hidden="true">Туда<br>Сюда</span>
    </a><?php
}

function logout_form(): void
{
    ?><form action="action.php" method="post"><?php hidden_action('logout'); ?><button class="button compact sign-out" type="submit">Выйти</button></form><?php
}

function tour_cards(array $tours, bool $showDeparture = false): void
{
    if (!$tours) {
        ?><div class="panel empty"><p>По этим условиям туров пока нет.</p><a href="<?= e(url('catalog')) ?>">Открыть весь каталог</a></div><?php
        return;
    }
    ?>
<div class="tour-grid">
    <?php foreach ($tours as $tour): ?>
        <article class="tour-card">
            <a class="card-photo" href="<?= e(url('tour', ['id' => $tour['slug']])) ?>" aria-label="<?= e($tour['title']) ?>">
                <img src="assets/images/<?= e(cover_photo($tour['image'])) ?>" alt="" width="420" height="280" loading="lazy">
                <span><?= e($tour['destination']) ?></span>
            </a>
            <div class="card-copy">
                <p class="meta"><?= e(CATEGORIES[$tour['category']]) ?> · <?= e($tour['days']) ?> дн.</p>
                <h3><a href="<?= e(url('tour', ['id' => $tour['slug']])) ?>"><?= e($tour['title']) ?></a></h3>
                <p><?= e($tour['summary']) ?></p>
                <?php if ($showDeparture): ?>
                    <?php if ($tour['next_starts_on']): ?>
                        <p class="meta">Ближайший выезд <time datetime="<?= e($tour['next_starts_on']) ?>"><?= e(date_label($tour['next_starts_on'])) ?></time> · Свободных мест <?= e($tour['next_available']) ?></p>
                    <?php else: ?>
                        <p class="meta">Нет доступных выездов</p>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="card-bottom"><strong>от <?= e(rub($tour['price'])) ?></strong><a aria-label="Подробнее о туре <?= e($tour['title']) ?>" href="<?= e(url('tour', ['id' => $tour['slug']])) ?>">Подробнее ↗</a></div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
    <?php
}

function choices(array $values, string $selected): void
{
    foreach ($values as $value => $label) {
        ?><option value="<?= e($value) ?>" <?= (string) $value === $selected ? 'selected' : '' ?>><?= e($label) ?></option><?php
    }
}

function page_heading(string $title, string $caption = ''): void
{
    ?><header class="page-heading"><h1 class="reveal-text"><?= e($title) ?></h1><?php if ($caption !== ''): ?><p><?= e($caption) ?></p><?php endif; ?></header><?php
}
