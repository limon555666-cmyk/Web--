<?php
$destinations = all('SELECT * FROM destinations ORDER BY country,name');
$canArchive = $current['role'] === 'admin';
$archive = $canArchive && input('archive') === '1';
$tours = all('SELECT t.*,d.name AS destination FROM tours t JOIN destinations d ON d.id=t.destination_id WHERE t.is_archived=? ORDER BY t.id', [(int) $archive]);
$tourId = ctype_digit(input('edit')) ? (int) input('edit') : 0;
$editing = $tourId ? one('SELECT * FROM tours WHERE id=? AND is_archived=0', [$tourId]) : null;
$placesByCountry = [];
foreach ($destinations as $item) $placesByCountry[$item['country']][$item['id']] = $item['name'];
$placeId = ctype_digit(input('edit_destination')) ? (int) input('edit_destination') : 0;
$place = $placeId ? one('SELECT * FROM destinations WHERE id=?', [$placeId]) : null;
$tourForm = ($staffForm['action'] ?? '') === 'tour_save' ? $staffForm : null;
$placeForm = ($staffForm['action'] ?? '') === 'destination' ? $staffForm : null;
$tourDraft = $tourForm['values'] ?? [];
$placeDraft = $placeForm['values'] ?? [];
?>
<section class="staff-section">
    <div class="section-heading">
        <h2><?= $archive ? 'Архив туров' : 'Туры' ?></h2>
        <div class="actions">
            <?php if ($archive): ?>
                <a class="button outline compact" href="<?= e(url('staff',['tab'=>'catalog'])) ?>">К списку туров</a>
            <?php else: ?>
                <?php if ($canArchive): ?><a class="button outline compact" href="<?= e(url('staff',['tab'=>'catalog','archive'=>1])) ?>">Архив туров</a><?php endif; ?>
                <a class="button primary compact" href="<?= e(url('staff',['tab'=>'catalog'])) ?>#tour-editor">Добавить тур</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!$tours): ?>
        <p class="panel"><?= $archive ? 'В архиве пока нет туров.' : 'В каталоге пока нет туров.' ?></p>
    <?php else: ?>
        <div class="table-wrap staff-tours-table"><table role="table">
            <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Тур</th><th scope="col" role="columnheader">Направление</th><th scope="col" role="columnheader">Цена</th><th scope="col" role="columnheader">Публикация</th><th scope="col" role="columnheader">Действие</th></tr></thead>
            <tbody role="rowgroup">
            <?php foreach ($tours as $tour): ?><tr role="row">
                <td role="cell" class="staff-tour-title"><?= e($tour['title']) ?></td>
                <td role="cell"><span class="staff-tour-label" aria-hidden="true">Направление</span><?= e($tour['destination']) ?></td>
                <td role="cell" class="nowrap"><span class="staff-tour-label" aria-hidden="true">Цена</span><?= e(rub($tour['price'])) ?></td>
                <td role="cell"><span class="staff-tour-label" aria-hidden="true">Публикация</span><?= $archive ? 'В архиве' : ($tour['is_published'] ? 'Открыт' : 'Скрыт') ?></td>
                <td role="cell" class="staff-tour-actions"><div class="staff-row-actions">
                    <?php if ($archive): ?>
                        <form action="action.php" method="post">
                            <?php hidden_action('tour_restore'); ?><input type="hidden" name="id" value="<?= e($tour['id']) ?>">
                            <button class="button outline compact" type="submit" aria-label="Восстановить: <?= e($tour['title']) ?>">Восстановить</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= e(url('staff',['tab'=>'catalog','edit'=>$tour['id']])) ?>#tour-editor">Изменить</a>
                        <?php if ($canArchive): ?>
                            <form action="action.php" method="post">
                                <?php hidden_action('tour_duplicate'); ?><input type="hidden" name="tour_id" value="<?= e($tour['id']) ?>">
                                <button class="button outline compact" type="submit" aria-label="Дублировать тур «<?= e($tour['title']) ?>»">Дублировать</button>
                            </form>
                            <details class="tour-remove">
                                <summary>В архив</summary>
                                <form action="action.php" method="post">
                                    <?php hidden_action('tour_delete'); ?><input type="hidden" name="id" value="<?= e($tour['id']) ?>">
                                    <p>Тур исчезнет из каталога. Заявки останутся в истории.</p>
                                    <button class="button danger compact" type="submit" aria-label="Перенести в архив: <?= e($tour['title']) ?>">Перенести в архив</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    <?php endif; ?>
                </div></td>
            </tr><?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php if (!$archive): ?>
<section class="panel staff-section" id="tour-editor">
    <h2><?= $editing || ($tourForm && $tourId) ? 'Изменить тур' : 'Добавить тур' ?></h2>
    <?php if ($tourForm): ?><p class="notice error" role="alert"><?= e($tourForm['message']) ?></p><?php endif; ?>
    <form class="fields edit-grid" action="action.php" method="post">
        <?php hidden_action('tour_save'); ?><input type="hidden" name="id" value="<?= e($editing['id'] ?? ($tourForm ? $tourId : 0)) ?>">
        <label>Название<input name="title" value="<?= e($tourDraft['title'] ?? $editing['title'] ?? '') ?>" required minlength="3" maxlength="120"></label>
        <label>Направление<select name="destination" required><option value="">Выберите направление</option>
            <?php foreach ($placesByCountry as $country => $items): ?><optgroup label="<?= e($country) ?>"><?php choices($items,(string) ($tourDraft['destination'] ?? $editing['destination_id'] ?? '')); ?></optgroup><?php endforeach; ?>
        </select></label>
        <label>Вид отдыха<select name="kind"><?php choices(CATEGORIES,$tourDraft['kind'] ?? $editing['category'] ?? ''); ?></select></label>
        <label>Длительность, дней<input name="days" type="number" min="1" max="60" required value="<?= e($tourDraft['days'] ?? $editing['days'] ?? '') ?>"></label>
        <label>Цена за человека, ₽<input name="price" type="number" min="1" max="20000000" required value="<?= e($tourDraft['price'] ?? $editing['price'] ?? '') ?>"></label>
        <?php if (!$editing): ?>
            <label>Первый выезд <span class="muted">(по желанию)</span><input name="first_date" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($tourDraft['first_date'] ?? '') ?>"></label>
            <label>Мест на первом выезде<input name="first_capacity" type="number" min="1" max="200" value="<?= e($tourDraft['first_capacity'] ?? 12) ?>"></label>
        <?php endif; ?>
        <details class="form-details span-all" <?= $editing || $tourForm ? 'open' : '' ?>>
            <summary>Описание, программа и фотографии</summary>
            <div class="fields">
                <label>Галерея<select name="image"><option value="">Автоматически по направлению</option>
                    <?php choices(TOUR_IMAGES,$tourDraft['image'] ?? $editing['image'] ?? ''); ?></select></label>
                <label>Краткое описание<textarea name="summary" rows="2" maxlength="300"><?= e($tourDraft['summary'] ?? $editing['summary'] ?? '') ?></textarea></label>
                <label>Программа, по пункту на строку<textarea name="itinerary" rows="4" maxlength="4000"><?= e($tourDraft['itinerary'] ?? $editing['itinerary'] ?? '') ?></textarea></label>
                <label>Что включено<textarea name="includes" rows="2" maxlength="350"><?= e($tourDraft['includes'] ?? $editing['includes_text'] ?? '') ?></textarea></label>
            </div>
        </details>
        <label class="check"><input type="checkbox" name="published" value="1" <?= ($tourDraft['published'] ?? $editing['is_published'] ?? true) ? 'checked' : '' ?>> Показывать в каталоге</label>
        <button class="button primary" type="submit">Сохранить тур</button>
    </form>
</section>
<section class="staff-section">
    <div class="section-heading"><h2>Направления</h2><a href="<?= e(url('staff',['tab'=>'catalog'])) ?>#destination-editor">Добавить направление</a></div>
    <div class="table-wrap"><table><thead><tr><th>Название</th><th>Страна</th><th>География</th><th>Действие</th></tr></thead><tbody>
    <?php foreach ($destinations as $item): ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['country']) ?></td><td><?= e(ZONES[$item['zone']]) ?></td>
        <td><a href="<?= e(url('staff',['tab'=>'catalog','edit_destination'=>$item['id']])) ?>#destination-editor">Изменить</a></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="panel staff-section" id="destination-editor"><h3><?= $place ? 'Изменить направление' : 'Добавить направление' ?></h3>
        <?php if ($placeForm): ?><p class="notice error" role="alert"><?= e($placeForm['message']) ?></p><?php endif; ?>
        <form class="fields edit-grid" action="action.php" method="post">
            <?php hidden_action('destination'); ?><input type="hidden" name="id" value="<?= e($place['id'] ?? 0) ?>">
            <label>Название<input name="name" required minlength="2" maxlength="80" value="<?= e($placeDraft['name'] ?? $place['name'] ?? '') ?>"></label>
            <label>Страна<input name="country" required minlength="2" maxlength="80" value="<?= e($placeDraft['country'] ?? $place['country'] ?? '') ?>"></label>
            <label>География<select name="zone"><?php choices(ZONES,$placeDraft['zone'] ?? $place['zone'] ?? ''); ?></select></label>
            <button type="submit" class="button primary">Сохранить направление</button>
        </form>
    </div>
</section>
<?php endif; ?>
