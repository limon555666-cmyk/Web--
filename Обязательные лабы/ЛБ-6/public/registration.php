<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/materials/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}

$error = null;
$username = '';
$email = '';
if (is_post()) {
    $username = trim(post_value('username'));
    $email = trim(post_value('email'));
    $password = post_value('password');
    if (!valid_form_token()) {
        $error = form_error('Срок действия формы истёк. Обновите страницу и попробуйте снова.', 403);
    } elseif (!preg_match('/\A[\p{L}\p{N}_-]{3,32}\z/u', $username)) {
        $error = form_error('Имя должно содержать от 3 до 32 букв, цифр, дефисов или знаков подчёркивания.');
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = form_error('Введите корректный адрес электронной почты.');
    } elseif (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = form_error('Пароль должен содержать не менее 8 символов и занимать до 72 байт.');
    } elseif ($password !== post_value('password_confirmation')) {
        $error = form_error('Пароли не совпадают.');
    } else {
        try {
            if (add_user($username, $email, password_hash($password, PASSWORD_DEFAULT))) {
                flash('Аккаунт создан. Теперь можно войти.');
                redirect('login.php');
            }
            $error = form_error('Пользователь с таким именем уже зарегистрирован.', 409);
        } catch (RuntimeException $exception) {
            $error = form_error('Регистрация пока недоступна. Попробуйте ещё раз позже.', 500);
        }
    }
}

start_page('Регистрация');
?>
<section class="panel auth" aria-labelledby="register-title">
    <h1 id="register-title">Регистрация</h1>
    <?php if ($error !== null): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form class="fields" method="post" action="registration.php">
        <input type="hidden" name="csrf" value="<?= form_token() ?>">
        <label for="username">Имя пользователя</label>
        <input id="username" name="username" required minlength="3" maxlength="32" autocomplete="username" value="<?= e($username) ?>">
        <label for="email">Электронная почта</label>
        <input id="email" name="email" type="email" required maxlength="254" autocomplete="email" value="<?= e($email) ?>">
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-note">
        <p id="password-note" class="hint">Не менее 8 символов.</p>
        <label for="confirmation">Повторите пароль</label>
        <input id="confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
        <button class="button" type="submit">Зарегистрироваться</button>
    </form>
    <p class="auth-link"><a href="login.php">Уже есть аккаунт</a></p>
</section>
<?php end_page(); ?>
