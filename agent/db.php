<?php

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host = getenv("DB_HOST") ?: "localhost";
        $name = getenv("DB_NAME") ?: "ai_agent";
        $user = getenv("DB_USER") ?: "root";
        // XAMPP's default MySQL "root" account has no password.
        // Override via DB_PASS environment variable if you set one.
        $pass = getenv("DB_PASS") ?: "";

        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                "Database connection failed. Check your DB_HOST / DB_NAME / DB_USER / DB_PASS environment variables. " .
                "XAMPP default is user 'root' with no password. Underlying error: " . $e->getMessage()
            );
        }
    }

    return $pdo;
}
