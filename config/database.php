<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $databaseUrl = getenv('DATABASE_URL');
    if ($databaseUrl !== false && $databaseUrl !== '') {
        $parts = parse_url($databaseUrl);
        if (
            $parts === false
            || !in_array($parts['scheme'] ?? '', ['postgres', 'postgresql'], true)
            || empty($parts['host'])
            || empty($parts['path'])
            || empty($parts['user'])
        ) {
            throw new RuntimeException('DATABASE_URL must be a PostgreSQL connection URL with a host, database, and user.');
        }

        parse_str($parts['query'] ?? '', $options);
        $sslMode = $options['sslmode'] ?? 'require';
        if (!in_array($sslMode, ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'], true)) {
            throw new RuntimeException('DATABASE_URL contains an unsupported sslmode.');
        }

        $database = rawurldecode(substr($parts['path'], 1));
        if ($database === '') {
            throw new RuntimeException('DATABASE_URL must include a database name.');
        }
        $dsn = 'pgsql:host=' . $parts['host']
            . ';port=' . ($parts['port'] ?? 5432)
            . ';dbname=' . $database
            . ';sslmode=' . $sslMode;
        $username = rawurldecode($parts['user']);
        $password = rawurldecode($parts['pass'] ?? '');
    } else {
        $host = getenv('PGHOST') ?: '127.0.0.1';
        $port = getenv('PGPORT') ?: '5432';
        $database = getenv('PGDATABASE') ?: 'campus_scheduling_db';
        $username = getenv('PGUSER') ?: 'postgres';
        $password = getenv('PGPASSWORD') ?: '';
        $sslMode = getenv('PGSSLMODE') ?: 'prefer';
        $dsn = 'pgsql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';sslmode=' . $sslMode;
    }

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}