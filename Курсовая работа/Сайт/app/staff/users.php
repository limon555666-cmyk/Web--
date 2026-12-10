<?php
$search = input('q');
$role = array_key_exists(input('role'),ROLES) ? input('role') : '';
$conditions = [];
$params = [];
if ($search !== '') {
    $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions[] = "(name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
    array_push($params, $pattern, $pattern);
}
if ($role !== '') {
    $conditions[] = 'role=?';
    $params[] = $role;
}
$members = all('SELECT id,name,email,role,active FROM users'
    . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY id', $params);
?>
<section class="staff-section">
    <h2>Учётные записи</h2>
    <p>Сотрудник сначала создаёт обычный аккаунт. Затем администратор назначает роль менеджера.</p>
    <form class="panel filters staff-filter" action="index.php" method="get">
        <input type="hidden" name="page" value="staff"><input type="hidden" name="tab" value="users">
        <label>Имя или почта<input type="search" name="q" value="<?= e($search) ?>" maxlength="190"></label>
        <label>Роль<select name="role"><option value="">Все роли</option><?php choices(ROLES,$role); ?></select></label>
        <button class="button outline">Показать</button>
        <?php if ($search !== '' || $role !== ''): ?><a href="<?= e(url('staff',['tab'=>'users'])) ?>">Сбросить</a><?php endif; ?>
    </form>
    <div class="booking-list">
    <?php if (!$members): ?><p class="panel empty">По этим условиям пользователей нет.</p><?php endif; ?>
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
