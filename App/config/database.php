<?php

declare(strict_types=1);

function db(): PDO
{static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    // phpdotenv mengisi $_SERVER lebih dulu (atau getenv di CLI); $_ENV bisa
    // kosong. Nilai juga di-trim karena .env berakhir baris CRLF menyisakan "\r".
    $env = static function (string $key): ?string {
        $value = $_SERVER[$key] ?? getenv($key);

        if (!is_string($value) || trim($value) === '') {
            $value = $_ENV[$key] ?? null;
        }

        return is_string($value) ? trim($value) : null;
    };

    $requiredVariables = [
        'DB_HOST',
        'DB_PORT',
        'DB_NAME',
        'DB_USER',
        'DB_PASSWORD',
    ];

    foreach ($requiredVariables as $variable) {
        if ($env($variable) === null) {
            throw new RuntimeException(
                "Konfigurasi {$variable} belum tersedia di .env"
            );
        }
    }

    $host = $env('DB_HOST');
    $port = $env('DB_PORT');
    $database = $env('DB_NAME');
    $username = $env('DB_USER');
    $password = $env('DB_PASSWORD');
    $sslMode = $env('DB_SSLMODE') ?? 'require';

    // Menyusun DSN untuk koneksi PostgreSQL.
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $host,
        $port,
        $database,
        $sslMode
    );

    try {
        $connection = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

                PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC,

                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        return $connection;
    } catch (PDOException $error) {

        error_log(
            'Database connection error: '
                . $error->getMessage()
        );

        throw new RuntimeException(
            'Koneksi database gagal. Periksa konfigurasi .env.',
            0,
            $error
        );
    }
}
