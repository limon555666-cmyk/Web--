<?php
declare(strict_types=1);

function db(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3310';
    $name = getenv('DB_NAME') ?: 'tudasuda';
    $user = getenv('DB_USER') ?: 'tudasuda';
    $password = getenv('DB_PASSWORD');
    $connection = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user,
        $password === false ? '' : $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    return $connection;
}

function run(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function all(string $sql, array $parameters = []): array
{
    return run($sql, $parameters)->fetchAll();
}

function one(string $sql, array $parameters = []): ?array
{
    $row = run($sql, $parameters)->fetch();
    return $row === false ? null : $row;
}

function atomic(callable $work): mixed
{
    $connection = db();
    $connection->beginTransaction();
    try {
        $result = $work();
        $connection->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}
