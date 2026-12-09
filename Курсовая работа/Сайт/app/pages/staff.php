<?php
$tabs = ['bookings'=>'Заявки','catalog'=>'Каталог','departures'=>'Выезды','stats'=>'Статистика'];
if ($current['role'] === 'admin') $tabs['users']='Пользователи';
$tab = array_key_exists(input('tab'),$tabs) ? input('tab') : 'bookings';
?>
<div class="wrap inner">
    <div class="section-heading account-heading">
        <header class="page-heading"><p class="eyebrow"><?= e(ROLES[$current['role']]) ?></p><h1>Панель управления</h1></header>
        <?php logout_form(); ?>
    </div>
    <nav class="tabs" aria-label="Панель управления">
        <?php foreach ($tabs as $name => $label): ?><a href="<?= e(url('staff',['tab'=>$name])) ?>" <?= $name === $tab ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <?php require dirname(__DIR__) . '/staff/' . $tab . '.php'; ?>
</div>
