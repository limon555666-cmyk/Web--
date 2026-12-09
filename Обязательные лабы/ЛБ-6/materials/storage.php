<?php
declare(strict_types=1);

function data_file(string $name): string
{
    $directory = getenv('LAB6_DATA_DIR') ?: dirname(__DIR__) . '/data';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать папку данных.');
    }

    return $directory . DIRECTORY_SEPARATOR . $name;
}

function with_data_file(string $name, int $lock, callable $work): mixed
{
    $file = @fopen(data_file($name), 'a+b');
    if ($file === false) {
        throw new RuntimeException('Не удалось открыть файл данных.');
    }

    try {
        if (!flock($file, $lock) || !rewind($file)) {
            throw new RuntimeException('Не удалось прочитать файл данных.');
        }
        return $work($file);
    } finally {
        fclose($file);
    }
}

function file_records($file): Generator
{
    while (($line = fgets($file)) !== false) {
        parse_str(rtrim($line, "\r\n"), $record);
        if ($record !== []) {
            yield $record;
        }
    }

    if (!feof($file)) {
        throw new RuntimeException('Чтение файла завершилось ошибкой.');
    }
}

function append_record($file, array $record): void
{
    $line = http_build_query($record, '', '&', PHP_QUERY_RFC3986) . "\n";
    if (fseek($file, 0, SEEK_END) !== 0 || ($end = ftell($file)) === false) {
        throw new RuntimeException('Не удалось получить размер файла.');
    }
    if (fwrite($file, $line) !== strlen($line) || !fflush($file)) {
        ftruncate($file, $end);
        throw new RuntimeException('Не удалось сохранить запись.');
    }
}

function add_user(string $username, string $email, string $hash): bool
{
    return with_data_file('users.txt', LOCK_EX, function ($file) use ($username, $email, $hash): bool {
        foreach (file_records($file) as $record) {
            if (($record['username'] ?? null) === $username) {
                return false;
            }
        }
        append_record($file, ['username' => $username, 'email' => $email, 'password_hash' => $hash]);
        return true;
    });
}

function user_password_hash(string $username): ?string
{
    return with_data_file('users.txt', LOCK_SH, function ($file) use ($username): ?string {
        foreach (file_records($file) as $record) {
            if (($record['username'] ?? null) === $username && is_string($record['password_hash'] ?? null)) {
                return $record['password_hash'];
            }
        }
        return null;
    });
}

function add_message(string $username, string $theme, string $text): void
{
    with_data_file('guestbook.txt', LOCK_EX, function ($file) use ($username, $theme, $text): void {
        append_record($file, ['username' => $username, 'theme' => $theme, 'text' => $text]);
    });
}

function messages(): array
{
    return with_data_file('guestbook.txt', LOCK_SH, function ($file): array {
        $messages = [];
        foreach (file_records($file) as $record) {
            if (is_string($record['username'] ?? null) && is_string($record['theme'] ?? null)
                && is_string($record['text'] ?? null)) {
                $messages[] = $record;
            }
        }
        return array_reverse($messages);
    });
}
