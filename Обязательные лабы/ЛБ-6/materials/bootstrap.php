<?php
declare(strict_types=1);

require_once __DIR__ . '/storage.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}

function valid_form_token(): bool
{
    $expected = $_SESSION['csrf'] ?? null;
    return is_string($expected) && hash_equals($expected, post_value('csrf'));
}

function form_token(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return e($_SESSION['csrf']);
}

function form_error(string $message, int $status = 422): string
{
    http_response_code($status);
    return $message;
}

function flash(string $message): void
{
    $_SESSION['notice'] = $message;
}

function take_flash(): ?string
{
    $message = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);
    return $message;
}

function current_user(): ?string
{
    return $_SESSION['username'] ?? null;
}

function start_page(string $title): void
{
    $user = current_user();
    ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Гостевая книга</title>
    <link rel="stylesheet" href="styles/guestbook.css">
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="index.php">Гостевая книга</a>
        <nav class="reg" aria-label="Учётная запись">
            <?php if ($user !== null): ?>
                <span>Привет, <?= e($user) ?></span>
                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf" value="<?= form_token() ?>">
                    <button class="button secondary" type="submit">Выйти</button>
                </form>
            <?php else: ?>
                <a href="registration.php">Регистрация</a>
                <a class="button secondary" href="login.php">Войти</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="wrap">
    <?php
}

function end_page(): void
{
    ?>
</main>
</body>
</html>
    <?php
}
