<?php
declare(strict_types=1);

// Встроенный сервер может направить несуществующий адрес в index.php.
if (PHP_SAPI === 'cli-server' && !in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/', '/index.php'], true)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Страница не найдена.');
}

require_once dirname(__DIR__) . '/materials/bootstrap.php';

$user = current_user();
$error = null;
$theme = '';
$text = '';
if (is_post()) {
    $theme = trim(post_value('theme'));
    $text = trim(post_value('text'));
    if ($user === null) {
        $error = form_error('Чтобы оставить сообщение, войдите в аккаунт.', 403);
    } elseif (!valid_form_token()) {
        $error = form_error('Срок действия формы истёк. Обновите страницу и попробуйте снова.', 403);
    } elseif (!preg_match('/\A.{1,100}\z/us', $theme) || !preg_match('/\A.{1,2000}\z/us', $text)) {
        $error = form_error('Введите тему до 100 символов и сообщение до 2000 символов.');
    } else {
        try {
            add_message($user, $theme, $text);
            flash('Сообщение добавлено.');
            redirect('index.php');
        } catch (RuntimeException $exception) {
            $error = form_error('Запись пока недоступна. Попробуйте ещё раз позже.', 500);
        }
    }
}

$notice = take_flash();
$readError = false;
try {
    $entries = messages();
} catch (RuntimeException $exception) {
    $entries = [];
    $readError = true;
    http_response_code(500);
}
start_page('Главная');
?>
<header class="intro">
    <h1>Гостевая книга</h1>
    <p>Читайте записи гостей и оставляйте свои сообщения.</p>
</header>

<?php if ($notice !== null): ?>
    <p class="notice" role="status"><?= e($notice) ?></p>
<?php endif; ?>
<?php if ($error !== null): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section class="panel" aria-labelledby="new-entry">
    <h2 id="new-entry">Новое сообщение</h2>
    <?php if ($user !== null): ?>
        <form class="fields" method="post" action="index.php">
            <input type="hidden" name="csrf" value="<?= form_token() ?>">
            <label for="theme">Тема</label>
            <input id="theme" name="theme" required maxlength="100" value="<?= e($theme) ?>">
            <label for="text">Сообщение</label>
            <textarea id="text" name="text" required maxlength="2000" rows="5"><?= e($text) ?></textarea>
            <button class="button" type="submit">Опубликовать</button>
        </form>
    <?php else: ?>
        <p>Чтобы оставить сообщение, <a href="registration.php">зарегистрируйтесь</a> или <a href="login.php">войдите</a>.</p>
    <?php endif; ?>
</section>

<section class="entries" aria-labelledby="entries">
    <h2 id="entries">Сообщения</h2>
    <?php if ($readError): ?>
        <p class="error" role="alert">Сейчас не удалось прочитать сообщения.</p>
    <?php elseif ($entries === []): ?>
        <p>Сообщений пока нет.</p>
    <?php else: ?>
        <table aria-labelledby="entries">
            <thead>
                <tr><th scope="col">Пользователь</th><th scope="col">Тема</th></tr>
            </thead>
            <?php foreach ($entries as $entry): ?>
                <tbody>
                    <tr class="entry-header">
                        <td><?= e($entry['username']) ?></td>
                        <td><?= e($entry['theme']) ?></td>
                    </tr>
                    <tr><td class="entry-text" colspan="2"><?= e($entry['text']) ?></td></tr>
                </tbody>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>
<?php end_page(); ?>
