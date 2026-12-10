<div class="wrap inner">
    <section class="panel auth">
        <h1>Вход в кабинет</h1>
        <form class="fields" method="post" action="action.php">
            <?php hidden_action('login'); ?>
            <?php foreach ($return as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
            <label>Электронная почта<input type="email" name="email" maxlength="190" autocomplete="username" required></label>
            <label>Пароль<input type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
            <button type="submit" class="button primary">Войти</button>
        </form>
        <p>Впервые здесь? <a href="<?= e(url('register', $return)) ?>">Создать аккаунт</a></p>
    </section>
</div>
