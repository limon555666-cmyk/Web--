<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

date_default_timezone_set('Europe/Moscow');
ini_set('session.use_strict_mode', '1');
session_name('TUDASUDA');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => getenv('APP_HTTPS') === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
]);
session_start();
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

const CATEGORIES = ['nature' => 'Природа', 'city' => 'Города', 'coast' => 'У моря', 'active' => 'Активный отдых'];
const ZONES = ['ru' => 'По России', 'abroad' => 'За рубеж'];
const STATUSES = ['new' => 'Новая', 'confirmed' => 'Подтверждена', 'completed' => 'Завершена', 'cancelled' => 'Отменена'];
const ROLES = ['tourist' => 'Турист', 'manager' => 'Менеджер', 'admin' => 'Администратор'];
const TOUR_IMAGES = [
    'altai.webp'=>'Алтай', 'petersburg.webp'=>'Санкт-Петербург', 'kazan.webp'=>'Казань',
    'baikal.webp'=>'Байкал', 'karelia.webp'=>'Карелия', 'caucasus.webp'=>'Кавказ',
    'istanbul.webp'=>'Стамбул', 'georgia.webp'=>'Грузия', 'kotor.webp'=>'Котор',
    'moscow.webp'=>'Москва', 'suzdal.webp'=>'Суздаль', 'kaliningrad.webp'=>'Калининградская область',
    'sochi.webp'=>'Сочи', 'dagestan.webp'=>'Дагестан', 'murmansk.webp'=>'Мурманская область',
    'kamchatka.webp'=>'Камчатка', 'karachay.webp'=>'Карачаево-Черкесия', 'armenia.webp'=>'Ереван и Севан',
    'uzbekistan.webp'=>'Самарканд', 'thailand.webp'=>'Краби', 'uae.webp'=>'Дубай', 'belarus.webp'=>'Минск',
    'hero.webp'=>'Пейзаж — обложка без привязки к месту',
];
const SEASONS = [
    'winter'=>['Зима', [12, 1, 2]], 'spring'=>['Весна', [3, 4, 5]],
    'summer'=>['Лето', [6, 7, 8]], 'autumn'=>['Осень', [9, 10, 11]],
];
const MONTHS = [1=>'Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];

final class Validation extends RuntimeException {}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $name, bool $post = false): string
{
    $value = ($post ? $_POST : $_GET)[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function secret_input(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function url(string $page = 'home', array $params = []): string
{
    return 'index.php' . ($page === 'home' && !$params ? '' : '?' . http_build_query(['page' => $page] + $params));
}

function redirect(string $page, array $params = [], string $fragment = ''): never
{
    header('Location: ' . url($page, $params) . ($fragment === '' ? '' : '#' . rawurlencode($fragment)), true, 303);
    exit;
}

function booking_return_params(bool $post = false): array
{
    $tour = input('tour', $post);
    if (!preg_match('/\A[a-z0-9-]{1,80}\z/', $tour)) {
        return [];
    }

    $departure = input('departure', $post);
    return ['tour' => $tour] + (preg_match('/\A[1-9][0-9]{0,18}\z/', $departure) ? ['departure' => $departure] : []);
}

function redirect_after_auth(string $role, array $return): never
{
    if ($role !== 'tourist') {
        redirect('staff');
    }
    if (isset($return['tour']) && one('SELECT id FROM tours WHERE slug=? AND is_published=1 AND is_archived=0', [$return['tour']])) {
        $tour = $return['tour'];
        unset($return['tour']);
        redirect('tour', ['id' => $tour] + $return, 'booking-title');
    }
    redirect('account');
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['notice'] = [$message, $kind];
}

function take_flash(): ?array
{
    $notice = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);
    return $notice;
}

function token(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(token(), input('csrf', true))) {
        http_response_code(403);
        exit('Откройте страницу заново и повторите действие.');
    }
}

function user(): ?array
{
    static $result = false;
    if ($result === false) {
        $result = isset($_SESSION['uid'])
            ? one('SELECT id,name,email,role,auth_version,created_at FROM users WHERE id=? AND active=1', [$_SESSION['uid']])
            : null;
        if ($result && (int) $result['auth_version'] !== ($_SESSION['auth_version'] ?? 0)) {
            $result = null;
        }
    }
    return $result;
}

function require_role(string ...$roles): array
{
    $current = user();
    if ($current === null) {
        flash('Войдите, чтобы продолжить.', 'error');
        redirect('login');
    }
    if (!in_array($current['role'], $roles, true)) {
        http_response_code(403);
        exit('У вашей учётной записи нет доступа к этому разделу.');
    }
    return $current;
}

function sign_in(int $id, int $authVersion = 0): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $id, 'auth_version' => $authVersion];
}

function greeting(string $name = ''): string
{
    $hour = (int) date('G');
    $salutation = $hour < 6 ? 'Доброй ночи' : ($hour < 12 ? 'Доброе утро' : ($hour < 18 ? 'Добрый день' : 'Добрый вечер'));
    return $salutation . ($name === '' ? '!' : ', ' . $name . '!');
}

function season_for(string $date): string
{
    $month = (int) substr($date, 5, 2);
    foreach (SEASONS as $key => [, $months]) {
        if (in_array($month, $months, true)) return $key;
    }
    return '';
}

function photo_library(): array
{
    static $index;
    $file = __DIR__ . '/photos.json';
    $index ??= is_file($file) ? (json_decode((string) file_get_contents($file), true) ?? []) : [];
    return $index;
}

function tour_photos(string $image): array
{
    return photo_library()[$image] ?? [];
}

function cover_photo(string $image): string
{
    if ($photos = tour_photos($image)) return $photos[0]['file'];
    return isset(TOUR_IMAGES[$image]) && is_file(dirname(__DIR__) . '/public/assets/images/' . $image) ? $image : 'hero.webp';
}

function text_field(string $key, int $min, int $max, string $label): string
{
    $value = input($key, true);
    if (!preg_match('/\A.{' . $min . ',' . $max . '}\z/su', $value)) {
        throw new Validation($label . ' — допустимо от ' . $min . ' до ' . $max . ' символов.');
    }
    return $value;
}

function number_field(string $key, int $min, int $max, string $label): int
{
    $value = filter_var(input($key, true), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        throw new Validation($label . ' — укажите целое число от ' . $min . ' до ' . $max . '.');
    }
    return $value;
}

function choice(string $key, array $choices): string
{
    $value = input($key, true);
    if (!in_array($value, $choices, true)) {
        throw new Validation('Выберите значение из списка.');
    }
    return $value;
}

function valid_date(string $value): bool
{
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) return false;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function rub(mixed $price): string
{
    return number_format((int) $price, 0, ',', ' ') . ' ₽';
}

function date_label(string $value): string
{
    return (new DateTimeImmutable($value))->format('d.m.Y');
}

function remaining(int $departure): int
{
    $row = one("SELECT COALESCE(SUM(people),0) AS reserved FROM bookings WHERE departure_id=? AND status <> 'cancelled'",
        [$departure]);
    return (int) $row['reserved'];
}
