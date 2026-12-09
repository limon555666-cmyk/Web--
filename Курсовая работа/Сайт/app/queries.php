<?php
declare(strict_types=1);

function catalog(array $filter = [], bool $featured = false): array
{
    $where = ['t.is_published=1', 't.is_archived=0'];
    $params = [];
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
    if (!empty($filter['date']) || !empty($filter['season'])) {
        $dates = 'x.tour_id=t.id AND x.is_open=1 AND x.starts_on>=?';
        $params[] = $filter['date'] ?: date('Y-m-d');
        if (isset(SEASONS[$filter['season'] ?? ''])) {
            $dates .= ' AND MONTH(x.starts_on) IN (?,?,?)';
            array_push($params, ...SEASONS[$filter['season']][1]);
        }
        $where[] = "EXISTS (SELECT 1 FROM departures x WHERE $dates
            AND x.capacity>(SELECT COALESCE(SUM(b.people),0) FROM bookings b WHERE b.departure_id=x.id AND b.status <> 'cancelled'))";
    }
    $order = match ($filter['sort'] ?? '') {
        'cheap' => 't.price, t.id',
        'expensive' => 't.price DESC, t.id',
        'short' => 't.days, t.id',
        default => 't.id',
    };
    return all('SELECT t.*,d.name AS destination,d.country,d.zone FROM tours t JOIN destinations d ON d.id=t.destination_id WHERE '
        . implode(' AND ', $where) . ' ORDER BY ' . $order . ($featured ? ' LIMIT 3' : ''), $params);
}

function booking_rows(?int $tourist, string $status = '', string $since = '', string $until = ''): array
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
    return all('SELECT b.*,x.starts_on,t.title,t.slug,t.is_published,d.name AS destination FROM bookings b
        JOIN departures x ON x.id=b.departure_id JOIN tours t ON t.id=x.tour_id JOIN destinations d ON d.id=t.destination_id'
        . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY b.created_at DESC,b.id DESC', $params);
}
