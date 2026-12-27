<?php

/** Encapsulates the application's MySQL connection. */
final class Database
{
    private mysqli $connection;

    public function __construct(string $host, string $username, string $password, string $database)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $username, $password, $database);
        $this->connection->set_charset('utf8mb4');
    }

    public function getConnection(): mysqli
    {
        return $this->connection;
    }
}
