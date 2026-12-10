<?php
declare(strict_types=1);

function catalog(array $filter = [], bool $featured = false): array
{
    $where = ['t.is_published=1', 't.is_archived=0'];
    $params = [];
    $search = $filter['q'] ?? '';
    if ($search !== '') {
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(t.title LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR d.country LIKE ? ESCAPE '!')";
        array_push($params, $pattern, $pattern, $pattern);
    }
    foreach (['zone' => 'd.zone', 'kind' => 't.category', 'country' => 'd.country'] as $name => $column) {
        if (!empty($filter[$name])) {
            $where[] = "$column=?";
            $params[] = $filter[$name];
        }
    }
    if (!empty($filter['place'])) {
        $where[] = 'd.id=?';
        $params[] = $filter['place'];
    }
    if (!empty($filter['max'])) {
        $where[] = 't.price<=?';
        $params[] = $filter['max'];
    }
    $season = SEASONS[$filter['season'] ?? ''][1] ?? [];
    $departureParams = [($filter['date'] ?? '') ?: date('Y-m-d')];
    $dates = 'x.tour_id=t.id AND x.is_open=1 AND x.starts_on>=?';
    if ($season) {
        $dates .= ' AND MONTH(x.starts_on) IN (?,?,?)';
        array_push($departureParams, ...$season);
    }
    if (!empty($filter['date']) || $season) {
        $where[] = 'next_trip.id IS NOT NULL';
    }
    $order = match ($filter['sort'] ?? '') {
        'cheap' => 't.price, t.id',
        'expensive' => 't.price DESC, t.id',
        'short' => 't.days, t.id',
        default => 't.id',
    };
    $reserved = reserved_seats_sql('x');
    $nextReserved = reserved_seats_sql('next_trip');
    return all("SELECT t.*,d.name AS destination,d.country,d.zone,
        next_trip.starts_on AS next_starts_on,next_trip.capacity-$nextReserved AS next_available
        FROM tours t JOIN destinations d ON d.id=t.destination_id
        LEFT JOIN departures next_trip ON next_trip.id=(
            SELECT x.id FROM departures x WHERE $dates AND x.capacity>$reserved
            ORDER BY x.starts_on LIMIT 1
        ) WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $order . ($featured ? ' LIMIT 3' : ''),
        array_merge($departureParams, $params));
}

function reserved_seats_sql(string $departureAlias): string
{
    return "(SELECT COALESCE(SUM(b.people),0) FROM bookings b
        WHERE b.departure_id=$departureAlias.id AND b.status <> 'cancelled')";
}

function favorite_tours(int $tourist): array
{
    return all('SELECT t.*,d.name AS destination,d.country,d.zone FROM favorites f JOIN tours t ON t.id=f.tour_id
        JOIN destinations d ON d.id=t.destination_id WHERE f.user_id=? AND t.is_published=1 AND t.is_archived=0 ORDER BY t.id',
        [$tourist]);
}

function compare_departures(array $tourIds): array
{
    $placeholders = implode(',', array_fill(0, count($tourIds), '?'));
    $reserved = reserved_seats_sql('x');
    return all("SELECT x.id,x.tour_id,x.starts_on FROM departures x
        WHERE x.tour_id IN ($placeholders) AND x.is_open=1 AND x.starts_on>=? AND x.capacity>$reserved
        ORDER BY x.starts_on,x.tour_id", [...$tourIds, date('Y-m-d')]);
}

function booking_rows(?int $tourist, string $status = '', string $since = '', string $until = '', string $search = ''): array
{
    $conditions = [];
    $params = [];
    if ($tourist !== null) {
        $conditions[] = 'b.user_id=?';
        $params[] = $tourist;
    }
    if ($status !== '') {
        $conditions[] = 'b.status=?';
        $params[] = $status;
    }
    if ($since !== '') {
        $conditions[] = 'b.created_at>=?';
        $params[] = $since;
    }
    if ($until !== '') {
        $conditions[] = 'b.created_at<DATE_ADD(?, INTERVAL 1 DAY)';
        $params[] = $until;
    }
    if ($search !== '') {
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $match = "b.contact_name LIKE ? ESCAPE '!' OR b.contact_email LIKE ? ESCAPE '!'";
        array_push($params, $pattern, $pattern);
        if (preg_match('/\A(?:[№#]\s*)?([0-9]+)\z/u', $search, $number)) {
            $match .= ' OR b.id=?';
            $params[] = $number[1];
        }
        $conditions[] = '(' . $match . ')';
    }
    return all('SELECT b.*,x.starts_on,t.title,t.slug,t.is_published,d.name AS destination FROM bookings b
        JOIN departures x ON x.id=b.departure_id JOIN tours t ON t.id=x.tour_id JOIN destinations d ON d.id=t.destination_id'
        . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY b.created_at DESC,b.id DESC', $params);
}
