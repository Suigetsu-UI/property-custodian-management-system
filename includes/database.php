<?php

require_once __DIR__ . '/../config/config.php';

/*
|--------------------------------------------------------------------------
| Reusable PDO Connection
|--------------------------------------------------------------------------
| Provides a single reusable PDO connection to Supabase PostgreSQL.
| No schema, business queries, or module logic belongs in this file.
*/

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = getDatabaseConfig();

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        $config['DB_HOST'],
        $config['DB_PORT'],
        $config['DB_NAME'],
        $config['DB_SSLMODE']
    );

    try {
        $pdo = new PDO(
            $dsn,
            $config['DB_USER'],
            $config['DB_PASSWORD'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => ((string) ($config['DB_PORT'] ?? '') === '6543'),
            ]
        );
    } catch (PDOException $e) {
        $safeDetail = preg_replace('/password=[^\s;]+/i', 'password=***', $e->getMessage()) ?? 'PDOException';
        error_log(sprintf(
            '[PCMS DB] Connection failed (host=%s port=%s db=%s sslmode=%s): %s',
            $config['DB_HOST'],
            $config['DB_PORT'],
            $config['DB_NAME'],
            $config['DB_SSLMODE'],
            $safeDetail
        ));
        throw new RuntimeException(
            'Database connection failed. Check the database configuration.'
        );
    }

    return $pdo;
}
