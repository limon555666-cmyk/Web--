<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server' && !in_array(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ['/', '/index.php'], true)) {
    http_response_code(404);
    exit('Страница не найдена.');
}
require dirname(__DIR__) . '/app/site.php';
require dirname(__DIR__) . '/app/queries.php';
require dirname(__DIR__) . '/app/views.php';

$page = input('page') ?: 'home';
$titles = ['home'=>'Туры из Воронежа','catalog'=>'Каталог туров','tour'=>'Маршрут','login'=>'Вход','register'=>'Регистрация',
    'account'=>'Личный кабинет','staff'=>'Панель управления','help'=>'Как забронировать','calendar'=>'Календарь выездов',
    'photos'=>'Источники фотографий','compare'=>'Сравнение туров'];
try {
    $current = user();
    if (in_array($page, ['account','compare'], true)) $current = require_role('tourist');
    if ($page === 'staff') $current = require_role('manager','admin');
    if (in_array($page, ['login','register'], true)) {
        $return = booking_return_params();
        if ($current) {
            redirect_after_auth($current['role'], $return);
        }
    }
    if ($page === 'tour') {
        $tour = one('SELECT t.*,d.name AS destination,d.country FROM tours t JOIN destinations d ON d.id=t.destination_id
            WHERE t.slug=? AND t.is_published=1', [input('id')]);
        if ($tour) {
            $titles['tour'] = $tour['title'];
        } else {
            $page = 'missing';
        }
    }
    if (!isset($titles[$page])) {
        http_response_code(404);
        $page = 'missing';
    }
    ob_start();
    open_page($titles[$page] ?? 'Страница не найдена', $page, $current);
    require dirname(__DIR__) . '/app/pages/' . $page . '.php';
    close_page();
    ob_end_flush();
} catch (Throwable $exception) {
    if (ob_get_level()) ob_end_clean();
    error_log($exception->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Туда Сюда</title><p>Сайт временно недоступен. Попробуйте открыть страницу позже.</p></html>';
}
