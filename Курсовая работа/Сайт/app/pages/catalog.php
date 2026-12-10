<?php
$places = all('SELECT id,name,country,zone FROM destinations
    WHERE EXISTS (SELECT 1 FROM tours t WHERE t.destination_id=destinations.id AND t.is_published=1 AND t.is_archived=0)
    ORDER BY country,name');
$countryZones = array_column($places,'zone','country');
preg_match('/\A.{0,120}/us', input('q'), $search);
$filter = [
    'q' => $search[0] ?? '',
    'zone' => array_key_exists(input('zone'), ZONES) ? input('zone') : '',
    'kind' => array_key_exists(input('kind'), CATEGORIES) ? input('kind') : '',
    'country' => isset($countryZones[input('country')]) ? input('country') : '',
    'place' => ctype_digit(input('place')) ? input('place') : '',
    'max' => filter_var(input('max'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>20000000]]) ?: '',
    'date' => valid_date(input('date')) ? max(input('date'), date('Y-m-d')) : '',
    'season' => array_key_exists(input('season'), SEASONS) ? input('season') : '',
    'sort' => input('sort'),
];
$tours = catalog($filter);
?>
<div class="wrap inner">
    <?php page_heading('Каталог туров', 'Выберите направление, сезон, даты и бюджет.'); ?>
    <form class="panel filters catalog-filters" method="get" action="index.php" data-catalog-filters>
        <input type="hidden" name="page" value="catalog">
        <label class="span-all">Поиск тура<input type="search" name="q" maxlength="120" placeholder="Название, направление или страна" value="<?= e($filter['q']) ?>"></label>
        <label>Направление<select name="place"><option value="">Все направления</option>
            <?php foreach ($places as $place): ?><option value="<?= e($place['id']) ?>" data-country="<?= e($place['country']) ?>" data-zone="<?= e($place['zone']) ?>" <?= $filter['place'] === (string) $place['id'] ? 'selected' : '' ?>><?= e($place['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Цена до, ₽<input type="number" name="max" min="1" max="20000000" step="1" placeholder="Например, 100000" value="<?= e($filter['max']) ?>"></label>
        <div class="filter-budget">
            <button type="button" class="button compact budget-shortcut" data-budget="100000" hidden>До 100 000 ₽</button>
            <a href="<?= e(url('calendar')) ?>">Календарь выездов</a>
        </div>
        <button type="button" class="button outline compact catalog-filter-toggle" aria-controls="catalog-more-filters" aria-expanded="false" data-filter-toggle hidden>Все фильтры</button>
        <div class="catalog-extra" id="catalog-more-filters">
            <label>География<select name="zone"><option value="">Любая</option><?php choices(ZONES,$filter['zone']); ?></select></label>
            <label>Страна<select name="country"><option value="">Все страны</option>
                <?php foreach ($countryZones as $country => $zone): ?><option value="<?= e($country) ?>" data-zone="<?= e($zone) ?>" <?= $filter['country'] === $country ? 'selected' : '' ?>><?= e($country) ?></option><?php endforeach; ?>
            </select></label>
            <label>Вид отдыха<select name="kind"><option value="">Все виды</option><?php choices(CATEGORIES,$filter['kind']); ?></select></label>
            <label>Сезон<select name="season"><option value="">Любой</option><?php foreach (SEASONS as $key => [$name]) choices([$key=>$name],$filter['season']); ?></select></label>
            <label>Выезд после<input type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($filter['date']) ?>"></label>
            <label>Сортировка<select name="sort"><?php choices([''=>'По порядку','cheap'=>'Сначала дешевле','expensive'=>'Сначала дороже','short'=>'Сначала короткие'],$filter['sort']); ?></select></label>
        </div>
        <div class="actions span-all"><button type="submit" class="button primary">Показать туры</button><a href="<?= e(url('catalog')) ?>">Сбросить</a></div>
        <span class="filter-flight" aria-hidden="true" data-filter-flight></span>
    </form>
    <div class="section-heading results"><h2>Подходящие туры <small><?= count($tours) ?></small></h2></div>
    <?php tour_cards($tours, true); ?>
</div>
