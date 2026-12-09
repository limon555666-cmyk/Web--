<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/materials/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}

$error = null;
$username = '';
if (is_post()) {
    $username = trim(post_value('username'));
    $password = post_value('password');
    if (!valid_form_token()) {
        $error = form_error('Срок действия формы истёк. Обновите страницу и попробуйте снова.', 403);
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $error = form_error('Неверное имя пользователя или пароль.');
    } else {
        try {
            $hash = user_password_hash($username);
            if ($hash !== null && password_verify($password, $hash)) {
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['username'] = $username;
                redirect('index.php');
            }
            $error = form_error('Неверное имя пользователя или пароль.');
        } catch (RuntimeException $exception) {
            $error = form_error('Вход пока недоступен. Попробуйте ещё раз позже.', 500);
        }
    }
}

$notice = take_flash();
start_page('Вход');
?>
<section class="panel auth" aria-labelledby="login-title">
    <h1 id="login-title">Вход</h1>
    <?php if ($notice !== null): ?>
        <p class="notice" role="status"><?= e($notice) ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form class="fields" method="post" action="login.php">
        <input type="hidden" name="csrf" value="<?= form_token() ?>">
        <label for="username">Имя пользователя</label>
        <input id="username" name="username" required maxlength="32" autocomplete="username" value="<?= e($username) ?>">
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password">
        <button class="button" type="submit">Войти</button>
    </form>
    <p class="auth-link"><a href="registration.php">Создать аккаунт</a></p>
</section>
<?php end_page(); ?>
