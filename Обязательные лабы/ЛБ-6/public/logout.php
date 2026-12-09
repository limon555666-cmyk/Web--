<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/materials/bootstrap.php';

if (!is_post()) {
    header('Allow: POST');
    http_response_code(405);
    exit('Для выхода используйте кнопку «Выйти».');
}

if (!valid_form_token()) {
    http_response_code(403);
    exit('Срок действия формы истёк. Обновите страницу и попробуйте снова.');
}

$_SESSION = [];
session_regenerate_id(true);
flash('Вы вышли из аккаунта.');
redirect('index.php');
