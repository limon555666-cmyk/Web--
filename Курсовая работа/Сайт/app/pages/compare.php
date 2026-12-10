<?php
$saved = array_column(favorite_tours((int) $current['id']), null, 'id');
$requested = $_GET['tours'] ?? [];
$requestedIds = is_array($requested) ? array_filter($requested, 'is_string') : [];
$selectedTours = array_intersect_key($saved, array_flip($requestedIds));
$submitted = isset($_GET['show']) || isset($_GET['tours']);
$selectionSize = count($selectedTours);
$validSelection = $submitted && is_array($requested) && $selectionSize >= 2 && $selectionSize <= 3
    && $selectionSize === count($requested);
$departures = [];
if ($validSelection) {
    foreach (compare_departures(array_keys($selectedTours)) as $departure) {
        $departures[$departure['tour_id']][] = $departure['starts_on'];
    }
}
?>
<div class="wrap inner">
    <a class="back" href="<?= e(url('account', ['tab' => 'favorites'])) ?>">← Избранное</a>
    <?php page_heading('Сравнение туров'); ?>
    <?php if (count($saved) < 2): ?>
        <div class="panel empty">
            <p>Для сравнения сохраните в избранное хотя бы два тура.</p>
            <a href="<?= e(url('catalog')) ?>">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <form class="panel fields compare-panel" method="get" action="index.php">
            <input type="hidden" name="page" value="compare">
            <input type="hidden" name="show" value="1">
            <fieldset class="compare-choices">
                <legend>Выберите два или три тура из избранного</legend>
                <div class="compare-options">
                    <?php foreach ($saved as $id => $tour): ?>
                        <label class="check">
                            <input type="checkbox" name="tours[]" value="<?= e($id) ?>" <?= isset($selectedTours[$id]) ? 'checked' : '' ?>>
                            <span><?= e($tour['title']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <?php if ($submitted && !$validSelection): ?>
                <p class="notice error" role="alert">Выберите два или три разных тура из списка.</p>
            <?php endif; ?>
            <button type="submit" class="button primary">Сравнить</button>
        </form>
        <?php if ($validSelection): ?>
            <div class="table-wrap" role="region" aria-label="Таблица сравнения туров" tabindex="0">
                <table class="compare-table">
                    <thead>
                        <tr>
                            <th scope="col">Тур</th>
                            <?php foreach ($selectedTours as $tour): ?>
                                <th scope="col"><a href="<?= e(url('tour', ['id' => $tour['slug']])) ?>"><?= e($tour['title']) ?></a></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <th scope="row">Цена за человека</th>
                            <?php foreach ($selectedTours as $tour): ?><td><?= e(rub($tour['price'])) ?></td><?php endforeach; ?>
                        </tr>
                        <tr>
                            <th scope="row">Даты выездов</th>
                            <?php foreach ($selectedTours as $id => $tour): ?>
                                <td>
                                    <?php if (isset($departures[$id])): ?>
                                        <ul class="date-list">
                                            <?php foreach ($departures[$id] as $date): ?>
                                                <li><time datetime="<?= e($date) ?>"><?= e(date_label($date)) ?></time></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        Нет доступных выездов
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <tr>
                            <th scope="row">Длительность</th>
                            <?php foreach ($selectedTours as $tour): ?><td><?= e($tour['days']) ?> дн.</td><?php endforeach; ?>
                        </tr>
                        <tr>
                            <th scope="row">Что входит</th>
                            <?php foreach ($selectedTours as $tour): ?>
                                <td><?= e($tour['includes_text'] !== '' ? $tour['includes_text'] : 'Уточняйте у менеджера') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
