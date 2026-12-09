<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../app/db.php';

try {
    foreach (explode(';', file_get_contents(__DIR__ . '/schema.sql')) as $statement) {
        if (trim($statement) !== '') {
            db()->exec($statement);
        }
    }
    atomic(function (): void {
        foreach (require __DIR__ . '/tours.php' as $row) {
            [$destination, $country, $zone, $slug, $title, $category, $days, $price, $image, $summary, $itinerary, $includes] = $row;
            run('INSERT INTO destinations (name,country,zone) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=id',
                [$destination, $country, $zone]);
            $destinationId = one('SELECT id FROM destinations WHERE name=?', [$destination])['id'];
            run('INSERT INTO tours (destination_id,slug,title,category,days,price,image,summary,itinerary,includes_text)
                VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',
                [$destinationId,$slug,$title,$category,$days,$price,$image,$summary,$itinerary,$includes]);
            $tour = one('SELECT id FROM tours WHERE slug=?', [$slug]);
            if (one('SELECT id FROM departures WHERE tour_id=? LIMIT 1', [$tour['id']]) === null) {
                foreach ([18, 35, 57] as $offset) {
                    $date = (new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow')))
                        ->modify('+' . ($offset + (int) $tour['id']) . ' days')->format('Y-m-d');
                    run('INSERT INTO departures (tour_id,starts_on,capacity) VALUES (?,?,?)', [$tour['id'], $date, 12]);
                }
            }
        }
        foreach (['admin' => 'Администратор', 'manager' => 'Менеджер'] as $role => $name) {
            $email = getenv(strtoupper($role) . '_EMAIL');
            $password = getenv(strtoupper($role) . '_PASSWORD');
            if (!$email || !$password) {
                continue;
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || strlen($password) > 72) {
                throw new RuntimeException('Проверьте почту и пароль сотрудника в настройках.');
            }
            run('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE id=id',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        }
    });
    fwrite(STDOUT, "Схема базы данных и учебный каталог готовы.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Не удалось подготовить базу. ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
