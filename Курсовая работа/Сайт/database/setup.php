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
    if (!one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='tours' AND COLUMN_NAME='is_archived'")) {
        db()->exec('ALTER TABLE tours ADD COLUMN is_archived BOOLEAN NOT NULL DEFAULT FALSE');
    }
    if (!one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='users' AND COLUMN_NAME='auth_version'")) {
        db()->exec('ALTER TABLE users ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 0');
    }
    atomic(function (): void {
        foreach (array_merge(require __DIR__ . '/tours.php', require __DIR__ . '/seasonal-tours.php') as $row) {
            [$destination, $country, $zone, $slug, $title, $category, $days, $price, $image, $summary, $itinerary, $includes] = $row;
            run('INSERT INTO destinations (name,country,zone) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=id',
                [$destination, $country, $zone]);
            $destinationId = one('SELECT id FROM destinations WHERE name=?', [$destination])['id'];
            run('INSERT INTO tours (destination_id,slug,title,category,days,price,image,summary,itinerary,includes_text)
                VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id',
                [$destinationId,$slug,$title,$category,$days,$price,$image,$summary,$itinerary,$includes]);
            $tour = one('SELECT id FROM tours WHERE slug=?', [$slug]);
            if (one('SELECT id FROM departures WHERE tour_id=? LIMIT 1', [$tour['id']]) === null) {
                $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'));
                $dates = [];
                if (isset($row[12])) {
                    foreach ($row[12] as $monthDay) {
                        $date = new DateTimeImmutable($today->format('Y') . '-' . $monthDay, $today->getTimezone());
                        $dates[] = ($date < $today ? $date->modify('+1 year') : $date)->format('Y-m-d');
                    }
                } else {
                    foreach ([18, 35, 57] as $offset) {
                        $dates[] = $today->modify('+' . ($offset + (int) $tour['id']) . ' days')->format('Y-m-d');
                    }
                }
                foreach ($dates as $date) {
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
