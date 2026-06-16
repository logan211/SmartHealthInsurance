<?php
// ============================================================
// includes/db.php – PDO Database Connection (Singleton)
// ============================================================
require_once __DIR__ . '/config.php';

class DB {
    private static ?PDO $instance = null;

    public static function connect(): PDO {
        if (self::$instance === null) {
            $dsn     = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                die('<div style="font-family:sans-serif;padding:2rem;color:#c00">
                    <h2>Database Connection Error</h2>
                    <p>' . htmlspecialchars($e->getMessage()) . '</p>
                    <p>Please check your database credentials in <code>includes/config.php</code> and ensure MySQL is running.</p>
                </div>');
            }
        }
        return self::$instance;
    }
}

function db(): PDO {
    return DB::connect();
}
