<?php
$tabs = ['bookings'=>'Мои заявки','favorites'=>'Избранное','profile'=>'Ваши данные','security'=>'Дополнительная защита'];
$tab = array_key_exists(input('tab'), $tabs) ? input('tab') : 'bookings';
?>
<div class="wrap inner">
    <div class="section-heading account-heading">
        <header class="page-heading"><h1>Личный кабинет</h1><p data-greeting data-name="<?= e($current['name']) ?>"><?= e(greeting($current['name'])) ?></p></header>
    </div>
    <nav class="tabs" aria-label="Личный кабинет">
        <?php foreach ($tabs as $name => $label): ?>
            <a href="<?= e(url('account',$name === 'bookings' ? [] : ['tab'=>$name])) ?>" <?= $tab === $name ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($tab === 'favorites'): ?>
        <?php $saved = all('SELECT t.*,d.name AS destination,d.country,d.zone FROM favorites f JOIN tours t ON t.id=f.tour_id
            JOIN destinations d ON d.id=t.destination_id WHERE f.user_id=? AND t.is_published=1 ORDER BY t.id', [$current['id']]); ?>
        <?php if ($saved): tour_cards($saved); else: ?><div class="panel empty"><p>Здесь появятся сохранённые туры.</p><a href="<?= e(url('catalog')) ?>">Перейти в каталог</a></div><?php endif; ?>
    <?php elseif ($tab === 'profile'): ?>
        <section class="panel profile-panel" aria-labelledby="profile-title">
            <h2 id="profile-title">Ваши данные</h2>
            <form class="fields" action="action.php" method="post">
                <?php hidden_action('profile_save'); ?>
                <label>Имя<input name="name" autocomplete="name" required minlength="2" maxlength="80" value="<?= e($current['name']) ?>"></label>
                <label>Почта для входа<input type="email" readonly value="<?= e($current['email']) ?>"></label>
                <p class="meta">Дата регистрации: <?= e(date_label($current['created_at'])) ?></p>
                <button class="button primary" type="submit">Сохранить имя</button>
            </form>
        </section>
    <?php elseif ($tab === 'security'): ?>
        <section class="panel profile-panel" aria-labelledby="security-title">
            <h2 id="security-title">Сменить пароль</h2>
            <p>Понадобится текущий пароль. После смены остальные сеансы завершатся.</p>
            <form class="fields" action="action.php" method="post">
                <?php hidden_action('password_change'); ?>
                <label>Текущий пароль<input name="current_password" type="password" autocomplete="current-password" maxlength="72" required></label>
                <label>Новый пароль<input name="new_password" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
                <label>Повторите новый пароль<input name="confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
                <label class="check" hidden data-password-control><input type="checkbox" data-show-passwords> Показать пароли</label>
                <button class="button primary" type="submit">Сменить пароль</button>
            </form>
        </section>
    <?php else: ?>
        <?php $bookings = booking_rows((int) $current['id']); ?>
        <?php if (!$bookings): ?><div class="panel empty"><p>У тебя пока нет заявок.</p><a href="<?= e(url('catalog')) ?>">Выбрать тур</a></div><?php endif; ?>
        <div class="booking-list">
        <?php foreach ($bookings as $entry): ?>
            <article class="panel booking-row">
                <div>
                    <p class="meta">Заявка № <?= e($entry['id']) ?> · <?= e(date_label($entry['created_at'])) ?></p>
                    <h2><?php if ($entry['is_published']): ?><a href="<?= e(url('tour',['id'=>$entry['slug']])) ?>"><?= e($entry['title']) ?></a><?php else: ?><?= e($entry['title']) ?><?php endif; ?></h2>
                    <p>Выезд <?= e(date_label($entry['starts_on'])) ?> · Туристов <?= e($entry['people']) ?></p>
                    <?php if ($entry['demo_paid_at']): ?><p>Демонстрационная оплата отмечена <?= e(date_label($entry['demo_paid_at'])) ?>.</p><?php endif; ?>
                </div>
                <div class="booking-state">
                    <span class="status <?= e($entry['status']) ?>"><?= e(STATUSES[$entry['status']]) ?></span>
                    <strong><?= e(rub($entry['people'] * $entry['price_per_person'])) ?></strong>
                </div>
                <?php if ($entry['status'] === 'confirmed' && !$entry['demo_paid_at']): ?>
                    <details class="demo-payment">
                        <summary>Демонстрационная оплата</summary>
                        <p>Деньги не списываются. Платёжные реквизиты не нужны.</p>
                        <form class="actions" action="action.php" method="post">
                            <?php hidden_action('pay'); ?><input type="hidden" name="id" value="<?= e($entry['id']) ?>">
                            <label>Способ <select name="method"><option value="card">Учебная карта</option><option value="sbp">Учебная СБП</option></select></label>
                            <button class="button primary" type="submit">Подтвердить имитацию</button>
                        </form>
                    </details>
                <?php endif; ?>
                <?php if (in_array($entry['status'], ['new','confirmed'], true) && !$entry['demo_paid_at']): ?>
                    <form class="cancel-form" action="action.php" method="post">
                        <?php hidden_action('cancel'); ?><input type="hidden" name="id" value="<?= e($entry['id']) ?>">
                        <button class="text-button" type="submit">Отменить заявку</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
