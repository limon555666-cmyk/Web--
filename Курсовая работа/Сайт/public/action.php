<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/site.php';

csrf();
$action = input('action', true);
$back = 'home';
$parameters = [];
try {
    switch ($action) {
        case 'register':
        case 'login':
            $back = $action;
            $parameters = booking_return_params(true);
            $email = strtolower(text_field('email', 3, 190, 'Электронная почта'));
            $password = secret_input('password');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72
                || str_contains($password, "\0")) {
                throw new Validation('Проверьте почту и пароль. Длина пароля — от 8 до 72 байт.');
            }
            if ($action === 'register') {
                $name = text_field('name', 2, 80, 'Имя');
                if ($password !== secret_input('confirmation')) {
                    throw new Validation('Пароли не совпадают.');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    run("INSERT INTO users (name,email,password_hash) VALUES (?,?,?)",
                        [$name, $email, $hash]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        throw new Validation('Этот адрес уже использован для регистрации.');
                    }
                    throw $exception;
                }
                sign_in((int) db()->lastInsertId());
                flash('Аккаунт создан.');
                redirect_after_auth('tourist', $parameters);
            }
            $account = one('SELECT id,password_hash,role,active,auth_version FROM users WHERE email=?', [$email]);
            if (!$account || !$account['active'] || !password_verify($password, $account['password_hash'])) {
                throw new Validation('Проверьте адрес и пароль.');
            }
            sign_in((int) $account['id'], (int) $account['auth_version']);
            redirect_after_auth($account['role'], $parameters);

        case 'logout':
            $_SESSION = [];
            session_regenerate_id(true);
            redirect('home');

        case 'profile_save':
            $current = require_role('tourist');
            $back = 'account';
            $parameters = ['tab'=>'profile'];
            run('UPDATE users SET name=? WHERE id=?', [text_field('name',2,80,'Имя'), $current['id']]);
            flash('Имя сохранено.');
            redirect($back, $parameters);

        case 'password_change':
            $current = require_role('tourist');
            $back = 'account';
            $parameters = ['tab'=>'security'];
            $newPassword = secret_input('new_password');
            $oldPassword = secret_input('current_password');
            if (strlen($newPassword) < 10 || strlen($newPassword) > 72 || str_contains($newPassword, "\0")) {
                throw new Validation('Длина нового пароля — от 10 до 72 байт.');
            }
            if ($newPassword !== secret_input('confirmation')) throw new Validation('Новые пароли не совпадают.');
            $version = atomic(function () use ($current, $oldPassword, $newPassword): int {
                $row = one('SELECT password_hash,auth_version FROM users WHERE id=? AND active=1 FOR UPDATE', [$current['id']]);
                if (!$row || !password_verify($oldPassword, $row['password_hash'])) {
                    throw new Validation('Текущий пароль указан неверно.');
                }
                if (password_verify($newPassword, $row['password_hash'])) {
                    throw new Validation('Выберите новый пароль, который отличается от текущего.');
                }
                $version = (int) $row['auth_version'] + 1;
                run('UPDATE users SET password_hash=?,auth_version=? WHERE id=?', [password_hash($newPassword, PASSWORD_DEFAULT),$version,$current['id']]);
                return $version;
            });
            sign_in((int) $current['id'], $version);
            flash('Пароль изменён. Остальные сеансы завершены.');
            redirect($back, $parameters);

        case 'favorite':
            $current = require_role('tourist');
            $id = number_field('tour_id', 1, PHP_INT_MAX, 'Тур');
            $slug = input('slug', true);
            $back = $slug && preg_match('/\A[a-z0-9-]+\z/', $slug) ? 'tour' : 'account';
            $parameters = $back === 'tour' ? ['id' => $slug] : ['tab' => 'favorites'];
            if (input('remove', true) === '1') {
                run('DELETE FROM favorites WHERE user_id=? AND tour_id=?', [$current['id'], $id]);
                flash('Тур убран из избранного.');
            } else {
                run('INSERT INTO favorites (user_id,tour_id) SELECT ?,id FROM tours WHERE id=? AND is_published=1
                    ON DUPLICATE KEY UPDATE tour_id=favorites.tour_id', [$current['id'], $id]);
                flash('Тур добавлен в избранное.');
            }
            redirect($back, $parameters);

        case 'book':
            $current = require_role('tourist');
            $back = 'tour';
            $parameters = ['id' => input('slug', true)];
            $departure = number_field('departure', 1, PHP_INT_MAX, 'Дата выезда');
            $people = number_field('people', 1, 10, 'Количество туристов');
            $name = text_field('name', 2, 80, 'Имя');
            $email = text_field('email', 3, 190, 'Электронная почта');
            $note = text_field('note', 0, 500, 'Комментарий');
            $nonce = input('request_token', true);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/\A[a-f0-9]{32}\z/', $nonce)) {
                throw new Validation('Проверьте электронную почту и обновите форму.');
            }
            $created = atomic(function () use ($current, $departure, $people, $name, $email, $note, $nonce): bool {
                $date = one('SELECT x.capacity,x.starts_on,x.is_open,t.price,t.is_published FROM departures x
                    JOIN tours t ON t.id=x.tour_id WHERE x.id=? FOR UPDATE', [$departure]);
                if (one('SELECT id FROM bookings WHERE user_id=? AND request_token=?', [$current['id'], $nonce])) {
                    return false;
                }
                if (!$date || !$date['is_open'] || !$date['is_published'] || $date['starts_on'] < date('Y-m-d')) {
                    throw new Validation('Эта дата сейчас недоступна.');
                }
                if ($date['capacity'] - remaining($departure) < $people) {
                    throw new Validation('На выбранную дату осталось меньше мест. Выберите другую дату.');
                }
                run('INSERT INTO bookings (user_id,departure_id,people,price_per_person,contact_name,contact_email,note,request_token)
                    VALUES (?,?,?,?,?,?,?,?)', [$current['id'],$departure,$people,$date['price'],$name,$email,$note,$nonce]);
                return true;
            });
            flash($created ? 'Заявка отправлена. Ответ менеджера появится в кабинете.' : 'Эта заявка уже была отправлена.');
            redirect('account');

        case 'pay':
        case 'cancel':
            $current = require_role('tourist');
            $back = 'account';
            $id = number_field('id', 1, PHP_INT_MAX, 'Заявка');
            if ($action === 'pay') {
                $method = choice('method', ['card','sbp']);
                $changed = run("UPDATE bookings SET demo_method=?,demo_paid_at=NOW() WHERE id=? AND user_id=?
                    AND status='confirmed' AND demo_paid_at IS NULL", [$method,$id,$current['id']])->rowCount();
                if (!$changed) {
                    throw new Validation('Демонстрационная оплата для этой заявки недоступна.');
                }
                flash('Демонстрационная оплата отмечена. Списание не выполнялось.');
            } else {
                atomic(function () use ($id, $current): void {
                    $changed = run("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=?
                        AND status IN ('new','confirmed') AND demo_paid_at IS NULL", [$id,$current['id']])->rowCount();
                    if (!$changed) {
                        throw new Validation('Эту заявку может изменить только менеджер.');
                    }
                    run("INSERT INTO booking_status_history (booking_id,status) VALUES (?,'cancelled')", [$id]);
                });
                flash('Заявка отменена.');
            }
            redirect('account');

        case 'booking_status':
        case 'destination':
        case 'tour_save':
        case 'tour_delete':
        case 'tour_restore':
        case 'tour_duplicate':
        case 'departure':
        case 'staff_user':
            $current = require_role('manager', 'admin');
            $tab = match ($action) {
                'destination','tour_save','tour_delete','tour_restore','tour_duplicate' => 'catalog', 'departure' => 'departures',
                'staff_user' => 'users', default => 'bookings',
            };
            $back = 'staff';
            $parameters = ['tab' => $tab];
            if ($action === 'tour_restore') {
                $parameters['archive'] = 1;
            }
            if ($action === 'departure' && ctype_digit(input('tour_filter', true))) {
                $parameters['tour'] = input('tour_filter', true);
            }
            if ($action === 'booking_status') {
                $search = input('booking_q', true);
                $filterStatus = input('booking_filter_status', true);
                if ($search !== '' && preg_match('/\A.{1,190}\z/us', $search)) {
                    $parameters['q'] = $search;
                }
                if (isset(STATUSES[$filterStatus])) {
                    $parameters['status'] = $filterStatus;
                }
            }
            require_once dirname(__DIR__) . '/app/staff-actions.php';
            try {
                staff_change($action, $current);
            } catch (Validation $exception) {
                $retry = staff_remember_form($action, $current, $parameters, $exception->getMessage());
                if ($retry) {
                    redirect('staff', $retry[0], $retry[1]);
                }
                throw $exception;
            }
            flash(match ($action) {
                'tour_delete' => 'Тур перенесён в архив. История заявок сохранена.',
                'tour_restore' => 'Тур восстановлен. Он скрыт в каталоге.',
                default => 'Изменения сохранены.',
            });
            redirect('staff', $parameters);

        default:
            http_response_code(404);
            exit('Действие не найдено.');
    }
} catch (Validation $exception) {
    flash($exception->getMessage(), 'error');
    redirect($back, $parameters);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    flash('Действие временно недоступно. Попробуйте ещё раз.', 'error');
    redirect($back, $parameters);
}
