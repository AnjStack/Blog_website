<?php
/**
 * BlogSphere CMS - PDO Database Singleton Wrapper
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ];

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die('<div style="font-family: sans-serif; padding: 2rem; background: #fee2e2; color: #991b1b; border-radius: 8px; margin: 2rem;">' .
                    '<h2>Database Connection Error</h2>' .
                    '<p>Could not establish database connection. Please ensure XAMPP MySQL is running and the database script has been executed.</p>' .
                    '<p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>' .
                    '</div>');
            }
        }
        return self::$instance;
    }
}
