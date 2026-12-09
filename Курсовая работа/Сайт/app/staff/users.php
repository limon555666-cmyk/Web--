<?php $members = all('SELECT id,name,email,role,active FROM users ORDER BY id'); ?>
<section class="staff-section">
    <h2>Учётные записи</h2>
    <p>Сотрудник сначала создаёт обычный аккаунт. Затем администратор назначает роль менеджера.</p>
    <div class="booking-list">
    <?php foreach ($members as $member): ?>
        <article class="panel booking-row">
            <div><h3><?= e($member['name']) ?></h3><p><?= e($member['email']) ?> · <?= e(ROLES[$member['role']]) ?></p></div>
            <span class="status <?= $member['active'] ? 'confirmed' : 'cancelled' ?>"><?= $member['active'] ? 'Активен' : 'Заблокирован' ?></span>
            <?php if ($member['role'] !== 'admin'): ?><form class="actions" action="action.php" method="post">
                <?php hidden_action('staff_user'); ?><input type="hidden" name="id" value="<?= e($member['id']) ?>">
                <label>Роль <select name="role"><?php choices(['tourist'=>'Турист','manager'=>'Менеджер'],$member['role']); ?></select></label>
                <label class="check"><input type="checkbox" name="active" value="1" <?= $member['active'] ? 'checked' : '' ?>> Активен</label>
                <button class="button outline" type="submit">Сохранить</button>
            </form><?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
</section>
