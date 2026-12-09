<?php
$destinations = all('SELECT * FROM destinations ORDER BY name');
$tours = all('SELECT t.*,d.name AS destination FROM tours t JOIN destinations d ON d.id=t.destination_id ORDER BY t.id');
$tourId = ctype_digit(input('edit')) ? (int) input('edit') : 0;
$editing = $tourId ? one('SELECT * FROM tours WHERE id=?', [$tourId]) : null;
$placeId = ctype_digit(input('edit_destination')) ? (int) input('edit_destination') : 0;
$place = $placeId ? one('SELECT * FROM destinations WHERE id=?', [$placeId]) : null;
?>
<section class="staff-section">
    <div class="section-heading"><h2>Туры</h2><a href="<?= e(url('staff',['tab'=>'catalog'])) ?>#tour-editor">Добавить тур</a></div>
    <div class="table-wrap"><table><thead><tr><th>Тур</th><th>Направление</th><th>Цена</th><th>Публикация</th><th>Действие</th></tr></thead><tbody>
    <?php foreach ($tours as $tour): ?><tr>
        <td><?= e($tour['title']) ?></td><td><?= e($tour['destination']) ?></td><td class="nowrap"><?= e(rub($tour['price'])) ?></td><td><?= $tour['is_published'] ? 'Открыт' : 'Скрыт' ?></td>
        <td><a href="<?= e(url('staff',['tab'=>'catalog','edit'=>$tour['id']])) ?>#tour-editor">Изменить</a></td>
    </tr><?php endforeach; ?></tbody></table></div>
</section>
<section class="panel staff-section" id="tour-editor">
    <h2><?= $editing ? 'Изменить тур' : 'Добавить тур' ?></h2>
    <form class="fields edit-grid" action="action.php" method="post">
        <?php hidden_action('tour_save'); ?><input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
        <label>Название<input name="title" value="<?= e($editing['title'] ?? '') ?>" required minlength="3" maxlength="120"></label>
        <label>Направление<select name="destination" required><?php choices(array_column($destinations,'name','id'),(string) ($editing['destination_id'] ?? '')); ?></select></label>
        <label>Вид отдыха<select name="kind"><?php choices(CATEGORIES,$editing['category'] ?? ''); ?></select></label>
        <label>Длительность, дней<input name="days" type="number" min="1" max="60" required value="<?= e($editing['days'] ?? '') ?>"></label>
        <label>Цена за человека, ₽<input name="price" type="number" min="1" max="20000000" required value="<?= e($editing['price'] ?? '') ?>"></label>
        <label>Фото<select name="image"><?php choices(array_combine(TOUR_IMAGES,['Алтай','Петербург','Казань','Байкал','Карелия','Кавказ','Стамбул','Грузия','Котор']),$editing['image'] ?? ''); ?></select></label>
        <label class="span-all">Краткое описание<textarea name="summary" rows="2" required maxlength="300"><?= e($editing['summary'] ?? '') ?></textarea></label>
        <label class="span-all">Программа, по пункту на строку<textarea name="itinerary" rows="4" required maxlength="4000"><?= e($editing['itinerary'] ?? '') ?></textarea></label>
        <label class="span-all">Что включено<textarea name="includes" rows="2" required maxlength="350"><?= e($editing['includes_text'] ?? '') ?></textarea></label>
        <label class="check"><input type="checkbox" name="published" value="1" <?= ($editing['is_published'] ?? true) ? 'checked' : '' ?>> Показывать в каталоге</label>
        <button class="button primary" type="submit">Сохранить тур</button>
    </form>
</section>
<section class="staff-section">
    <div class="section-heading"><h2>Направления</h2><a href="<?= e(url('staff',['tab'=>'catalog'])) ?>#destination-editor">Добавить направление</a></div>
    <div class="table-wrap"><table><thead><tr><th>Название</th><th>Страна</th><th>География</th><th>Действие</th></tr></thead><tbody>
    <?php foreach ($destinations as $item): ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['country']) ?></td><td><?= e(ZONES[$item['zone']]) ?></td>
        <td><a href="<?= e(url('staff',['tab'=>'catalog','edit_destination'=>$item['id']])) ?>#destination-editor">Изменить</a></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="panel staff-section" id="destination-editor"><h3><?= $place ? 'Изменить направление' : 'Добавить направление' ?></h3>
        <form class="fields edit-grid" action="action.php" method="post">
            <?php hidden_action('destination'); ?><input type="hidden" name="id" value="<?= e($place['id'] ?? 0) ?>">
            <label>Название<input name="name" required minlength="2" maxlength="80" value="<?= e($place['name'] ?? '') ?>"></label>
            <label>Страна<input name="country" required minlength="2" maxlength="80" value="<?= e($place['country'] ?? '') ?>"></label>
            <label>География<select name="zone"><?php choices(ZONES,$place['zone'] ?? ''); ?></select></label>
            <button type="submit" class="button primary">Сохранить направление</button>
        </form>
    </div>
</section>
