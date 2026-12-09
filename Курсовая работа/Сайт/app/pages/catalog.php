<?php
$places = all('SELECT id,name FROM destinations ORDER BY name');
$filter = [
    'zone' => array_key_exists(input('zone'), ZONES) ? input('zone') : '',
    'kind' => array_key_exists(input('kind'), CATEGORIES) ? input('kind') : '',
    'place' => ctype_digit(input('place')) ? input('place') : '',
    'max' => ctype_digit(input('max')) && (int) input('max') > 0 ? input('max') : '',
    'date' => valid_date(input('date')) ? max(input('date'), date('Y-m-d')) : '',
    'sort' => input('sort'),
];
$tours = catalog($filter);
?>
<div class="wrap inner">
    <?php page_heading('Каталог туров', 'Выберите направление, даты и бюджет.'); ?>
    <form class="panel filters" method="get" action="index.php">
        <input type="hidden" name="page" value="catalog">
        <label>География<select name="zone"><option value="">Любая</option><?php choices(ZONES,$filter['zone']); ?></select></label>
        <label>Направление<select name="place"><option value="">Все направления</option><?php choices(array_column($places,'name','id'),$filter['place']); ?></select></label>
        <label>Вид отдыха<select name="kind"><option value="">Все виды</option><?php choices(CATEGORIES,$filter['kind']); ?></select></label>
        <label>Выезд после<input type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($filter['date']) ?>"></label>
        <label>Цена до, ₽<input type="number" name="max" min="1" max="20000000" step="1" placeholder="Например, 60000" value="<?= e($filter['max']) ?>"></label>
        <label>Сортировка<select name="sort"><?php choices([''=>'По порядку','cheap'=>'Сначала дешевле','expensive'=>'Сначала дороже','short'=>'Сначала короткие'],$filter['sort']); ?></select></label>
        <div class="actions"><button type="submit" class="button primary">Показать туры</button><a href="<?= e(url('catalog')) ?>">Сбросить</a></div>
    </form>
    <div class="section-heading results"><h2>Подходящие туры <small><?= count($tours) ?></small></h2></div>
    <?php tour_cards($tours); ?>
</div>
