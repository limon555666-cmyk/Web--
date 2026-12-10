<div class="wrap inner">
    <section class="panel auth">
        <h1>Создать аккаунт</h1>
        <p>В кабинете можно сохранить туры и следить за заявками. Для демонстрации используй учебную почту.</p>
        <form class="fields" method="post" action="action.php">
            <?php hidden_action('register'); ?>
            <?php foreach ($return as $key => $value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
            <label>Имя<input name="name" minlength="2" maxlength="80" autocomplete="name" required></label>
            <label>Электронная почта<input type="email" name="email" maxlength="190" autocomplete="email" required></label>
            <label>Пароль<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
            <label>Повтори пароль<input type="password" name="confirmation" minlength="8" maxlength="72" autocomplete="new-password" required></label>
            <button type="submit" class="button primary">Зарегистрироваться</button>
        </form>
        <p><a href="<?= e(url('login', $return)) ?>">Уже есть аккаунт</a></p>
    </section>
</div>
