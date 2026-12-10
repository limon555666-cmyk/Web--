<?php
$tours = all('SELECT id,title FROM tours WHERE is_archived=0 ORDER BY title');
$filterTour = ctype_digit(input('tour')) ? input('tour') : '';
$dates = all("SELECT x.*,t.title,x.capacity-COALESCE((SELECT SUM(b.people) FROM bookings b
    WHERE b.departure_id=x.id AND b.status <> 'cancelled'),0) AS remaining FROM departures x JOIN tours t ON t.id=x.tour_id"
    . ' WHERE t.is_archived=0' . ($filterTour ? ' AND x.tour_id=?' : '') . ' ORDER BY x.starts_on,x.id', $filterTour ? [$filterTour] : []);
$id = ctype_digit(input('edit')) ? (int) input('edit') : 0;
$date = $id ? one('SELECT x.* FROM departures x JOIN tours t ON t.id=x.tour_id WHERE x.id=? AND t.is_archived=0',[$id]) : null;
$departureForm = ($staffForm['action'] ?? '') === 'departure' ? $staffForm : null;
$draft = $departureForm['values'] ?? [];
$filterParams = $filterTour === '' ? [] : ['tour' => $filterTour];
?>
<section class="staff-section">
    <div class="section-heading"><h2>Даты и места</h2><a href="<?= e(url('staff',['tab'=>'departures'] + $filterParams)) ?>#departure-editor">Добавить выезд</a></div>
    <form class="panel filters staff-filter" method="get" action="index.php">
        <input type="hidden" name="page" value="staff"><input type="hidden" name="tab" value="departures">
        <label>Тур<select name="tour"><option value="">Все туры</option><?php choices(array_column($tours,'title','id'),$filterTour); ?></select></label>
        <button type="submit" class="button outline">Показать</button>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Тур</th><th>Дата</th><th>Свободно / всего</th><th>Доступ</th><th>Действие</th></tr></thead><tbody>
    <?php foreach ($dates as $item): ?><tr><td><?= e($item['title']) ?></td><td><?= e(date_label($item['starts_on'])) ?></td><td><?= e($item['remaining']) ?> / <?= e($item['capacity']) ?></td>
        <td><?= $item['is_open'] ? 'Открыт' : 'Закрыт' ?></td><td><a href="<?= e(url('staff',['tab'=>'departures','edit'=>$item['id']] + $filterParams)) ?>#departure-editor">Изменить</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<section class="panel staff-section" id="departure-editor">
    <h2><?= $date || ($departureForm && $id) ? 'Изменить выезд' : 'Добавить выезд' ?></h2>
    <form class="fields edit-grid" method="post" action="action.php">
        <?php hidden_action('departure'); ?><input type="hidden" name="id" value="<?= e($date['id'] ?? ($departureForm ? $id : 0)) ?>">
        <input type="hidden" name="tour_filter" value="<?= e($filterTour) ?>">
        <label>Тур<select name="tour_id" <?= $date ? 'disabled' : '' ?>><?php choices(array_column($tours,'title','id'),(string) ($date['tour_id'] ?? $draft['tour_id'] ?? $filterTour)); ?></select></label>
        <?php if ($date): ?><input type="hidden" name="tour_id" value="<?= e($date['tour_id']) ?>"><?php endif; ?>
        <label>Дата выезда<input name="date" type="date" required value="<?= e($draft['date'] ?? $date['starts_on'] ?? '') ?>" <?= $date ? '' : 'min="' . e(date('Y-m-d')) . '"' ?>></label>
        <?php if ($departureForm): ?><p class="notice error span-all" role="alert"><?= e($departureForm['message']) ?></p><?php endif; ?>
        <label>Мест всего<input name="capacity" type="number" min="1" max="200" value="<?= e($draft['capacity'] ?? $date['capacity'] ?? 12) ?>" required></label>
        <label class="check"><input type="checkbox" name="open" value="1" <?= ($draft['open'] ?? $date['is_open'] ?? true) ? 'checked' : '' ?>> Открыт для заявок</label>
        <button class="button primary" type="submit">Сохранить выезд</button>
    </form>
</section>
