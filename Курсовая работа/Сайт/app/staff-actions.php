<?php
declare(strict_types=1);

function staff_remember_form(string $action, array $current, array $parameters, string $message): ?array
{
    $form = match ($action) {
        'tour_save' => ['tour-editor', 'edit', ['title','destination','kind','days','price','first_date','first_capacity','image','summary','itinerary','includes','published']],
        'destination' => ['destination-editor', 'edit_destination', ['name','country','zone']],
        'departure' => ['departure-editor', 'edit', ['tour_id','date','capacity','open']],
        default => null,
    };
    if (!$form) {
        return null;
    }

    [$anchor, $editKey, $keys] = $form;
    $values = [];
    foreach ($keys as $key) {
        $values[$key] = substr(input($key, true), 0, $key === 'itinerary' ? 16000 : 1600);
    }
    $id = input('id', true);
    if (ctype_digit($id) && (int) $id > 0) {
        $parameters[$editKey] = (int) $id;
    }
    $token = bin2hex(random_bytes(12));
    $forms = array_slice($_SESSION['staff_forms'] ?? [], -4, null, true);
    $forms[$token] = ['user' => $current['id'], 'tab' => $parameters['tab'], 'action' => $action, 'values' => $values, 'message' => $message];
    $_SESSION['staff_forms'] = $forms;
    $parameters['form_state'] = $token;

    return [$parameters, $anchor];
}

function staff_take_form(array $current, string $tab): ?array
{
    $token = input('form_state');
    $form = $_SESSION['staff_forms'][$token] ?? null;
    if (!$form || $form['tab'] !== $tab || $form['user'] !== $current['id']) {
        return null;
    }
    unset($_SESSION['staff_forms'][$token]);
    return $form;
}

function staff_change(string $action, array $current): void
{
    switch ($action) {
        case 'booking_status':
            $id = number_field('id', 1, PHP_INT_MAX, 'Заявка');
            $next = choice('status', array_keys(STATUSES));
            atomic(function () use ($id, $next): void {
                $previous = one('SELECT status FROM bookings WHERE id=? FOR UPDATE', [$id])['status'] ?? '';
                $transitions = ['new' => ['confirmed','cancelled'], 'confirmed' => ['completed','cancelled']];
                if (!in_array($next, $transitions[$previous] ?? [], true)) {
                    throw new Validation('Этот переход между статусами недоступен.');
                }
                run('UPDATE bookings SET status=? WHERE id=?', [$next,$id]);
                run('INSERT INTO booking_status_history (booking_id,status) VALUES (?,?)', [$id,$next]);
            });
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
            $destinationId = number_field('destination',1,PHP_INT_MAX,'Направление');
            $destination = one('SELECT name FROM destinations WHERE id=?', [$destinationId]);
            if (!$destination) throw new Validation('Выберите существующее направление.');
            $image = input('image', true);
            if ($image === '') {
                $image = array_search($destination['name'], TOUR_IMAGES, true) ?: 'hero.webp';
            } elseif (!isset(TOUR_IMAGES[$image])) {
                throw new Validation('Выберите фотографию из списка.');
            }
            $fields = [
                $destinationId,
                text_field('title',3,120,'Название'),
                choice('kind',array_keys(CATEGORIES)),
                number_field('days',1,60,'Длительность'),
                number_field('price',1,20000000,'Цена'),
                $image,
                text_field('summary',0,300,'Описание'),
                text_field('itinerary',0,4000,'Программа'),
                text_field('includes',0,350,'Что включено'),
                (int) (input('published', true) === '1'),
            ];
            if ($id) {
                atomic(function () use ($id, $fields): void {
                    if (!one('SELECT id FROM tours WHERE id=? AND is_archived=0 FOR UPDATE', [$id])) {
                        throw new Validation('Этот тур уже удалён или не существует.');
                    }
                    run('UPDATE tours SET destination_id=?,title=?,category=?,days=?,price=?,image=?,summary=?,itinerary=?,
                        includes_text=?,is_published=? WHERE id=?', [...$fields,$id]);
                });
            } else {
                $firstDate = input('first_date', true);
                if ($firstDate !== '' && (!valid_date($firstDate) || $firstDate < date('Y-m-d'))) {
                    throw new Validation('Укажите будущую дату первого выезда.');
                }
                $capacity = $firstDate !== '' ? number_field('first_capacity',1,200,'Количество мест') : 0;
                atomic(function () use ($fields, $firstDate, $capacity): void {
                    run('INSERT INTO tours (destination_id,title,category,days,price,image,summary,itinerary,includes_text,is_published,slug)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...$fields,'tour-' . bin2hex(random_bytes(5))]);
                    if ($firstDate !== '') {
                        run('INSERT INTO departures (tour_id,starts_on,capacity) VALUES (?,?,?)',
                            [(int) db()->lastInsertId(),$firstDate,$capacity]);
                    }
                });
            }
            break;

        case 'tour_duplicate':
            if ($current['role'] !== 'admin') {
                http_response_code(403);
                exit('Дублирование туров доступно только администратору.');
            }
            $id = number_field('tour_id',1,PHP_INT_MAX,'Тур');
            $slug = 'tour-' . bin2hex(random_bytes(5));
            $copied = run("INSERT INTO tours
                (destination_id,slug,title,category,days,price,image,summary,itinerary,includes_text,is_published,is_archived)
                SELECT destination_id,?,CONCAT(RTRIM(LEFT(title,112)), ' (копия)'),category,days,price,image,
                    summary,itinerary,includes_text,0,0 FROM tours WHERE id=? AND is_archived=0", [$slug,$id])->rowCount();
            if (!$copied) {
                throw new Validation('Тур в архиве или не существует.');
            }
            $newId = (int) db()->lastInsertId();
            flash('Создана копия тура. Она скрыта в каталоге.');
            redirect('staff', ['tab'=>'catalog','edit'=>$newId], 'tour-editor');

        case 'tour_delete':
            if ($current['role'] !== 'admin') {
                http_response_code(403);
                exit('Удаление туров доступно только администратору.');
            }
            $id = number_field('id',1,PHP_INT_MAX,'Тур');
            if (!run('UPDATE tours SET is_archived=1,is_published=0 WHERE id=? AND is_archived=0', [$id])->rowCount()) {
                throw new Validation('Тур уже удалён или не существует.');
            }
            break;

        case 'tour_restore':
            if ($current['role'] !== 'admin') {
                http_response_code(403);
                exit('Восстановление туров доступно только администратору.');
            }
            $id = number_field('id',1,PHP_INT_MAX,'Тур');
            if (!run('UPDATE tours SET is_archived=0,is_published=0 WHERE id=? AND is_archived=1', [$id])->rowCount()) {
                throw new Validation('Тур уже восстановлен или не существует.');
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
                        if (!one('SELECT id FROM tours WHERE id=? AND is_archived=0 FOR UPDATE', [$tour])) {
                            throw new Validation('Для удалённого тура нельзя добавить выезд.');
                        }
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
