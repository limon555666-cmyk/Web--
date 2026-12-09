<?php
declare(strict_types=1);

function staff_change(string $action, array $current): void
{
    switch ($action) {
        case 'booking_status':
            $id = number_field('id', 1, PHP_INT_MAX, 'Заявка');
            $next = choice('status', array_keys(STATUSES));
            $previous = one('SELECT status FROM bookings WHERE id=?', [$id])['status'] ?? '';
            $transitions = ['new' => ['confirmed','cancelled'], 'confirmed' => ['completed','cancelled']];
            if (!in_array($next, $transitions[$previous] ?? [], true)
                || !run('UPDATE bookings SET status=? WHERE id=? AND status=?', [$next,$id,$previous])->rowCount()) {
                throw new Validation('Этот переход между статусами недоступен.');
            }
            break;

        case 'destination':
            $id = number_field('id', 0, PHP_INT_MAX, 'Направление');
            $fields = [text_field('name',2,80,'Название'),text_field('country',2,80,'Страна'),choice('zone',array_keys(ZONES))];
            try {
                if ($id) {
                    run('UPDATE destinations SET name=?,country=?,zone=? WHERE id=?', [...$fields,$id]);
                } else {
                    run('INSERT INTO destinations (name,country,zone) VALUES (?,?,?)', $fields);
                }
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') throw new Validation('Такое направление уже есть.');
                throw $exception;
            }
            break;

        case 'tour_save':
            $id = number_field('id',0,PHP_INT_MAX,'Тур');
            $fields = [
                number_field('destination',1,PHP_INT_MAX,'Направление'),
                text_field('title',3,120,'Название'),
                choice('kind',array_keys(CATEGORIES)),
                number_field('days',1,60,'Длительность'),
                number_field('price',1,20000000,'Цена'),
                choice('image',TOUR_IMAGES),
                text_field('summary',12,300,'Описание'),
                text_field('itinerary',12,4000,'Программа'),
                text_field('includes',5,350,'Что включено'),
                (int) (input('published', true) === '1'),
            ];
            if ($id) {
                run('UPDATE tours SET destination_id=?,title=?,category=?,days=?,price=?,image=?,summary=?,itinerary=?,
                    includes_text=?,is_published=? WHERE id=?', [...$fields,$id]);
            } else {
                run('INSERT INTO tours (destination_id,title,category,days,price,image,summary,itinerary,includes_text,is_published,slug)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...$fields,'tour-' . bin2hex(random_bytes(5))]);
            }
            break;

        case 'departure':
            $id = number_field('id',0,PHP_INT_MAX,'Выезд');
            $tour = number_field('tour_id',1,PHP_INT_MAX,'Тур');
            $capacity = number_field('capacity',1,200,'Количество мест');
            $date = input('date',true);
            $open = (int) (input('open',true) === '1');
            if (!valid_date($date) || (!$id && $date < date('Y-m-d'))) {
                throw new Validation('Выберите корректную дату выезда.');
            }
            try {
                atomic(function () use ($id,$tour,$capacity,$date,$open): void {
                    if (!$id) {
                        run('INSERT INTO departures (tour_id,starts_on,capacity,is_open) VALUES (?,?,?,?)', [$tour,$date,$capacity,$open]);
                        return;
                    }
                    $current = one('SELECT tour_id,starts_on FROM departures WHERE id=? FOR UPDATE', [$id]);
                    if (!$current || (int) $current['tour_id'] !== $tour) {
                        throw new Validation('Выезд не найден или относится к другому туру.');
                    }
                    $reserved = remaining($id);
                    if ($capacity < $reserved || ($reserved > 0 && $date !== $current['starts_on'])) {
                        throw new Validation('Нельзя перенести выезд с действующими заявками или уменьшить места ниже числа занятых.');
                    }
                    run('UPDATE departures SET starts_on=?,capacity=?,is_open=? WHERE id=?', [$date,$capacity,$open,$id]);
                });
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') throw new Validation('Для этого тура уже есть выезд на эту дату.');
                throw $exception;
            }
            break;

        case 'staff_user':
            if ($current['role'] !== 'admin') {
                throw new Validation('Изменять учётные записи может администратор.');
            }
            $id = number_field('id',1,PHP_INT_MAX,'Пользователь');
            $role = choice('role', ['tourist','manager']);
            $active = (int) (input('active',true) === '1');
            $changed = run("UPDATE users SET role=?,active=? WHERE id=? AND role <> 'admin'", [$role,$active,$id])->rowCount();
            if (!$changed) {
                throw new Validation('Аккаунт не найден, защищён или уже имеет эти настройки.');
            }
            break;
    }
}
