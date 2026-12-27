<?php
/**
 * MySQL Database Connection Configuration (PDO)
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'lms_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Database connection failed. Ensure MySQL is running and setup.php or database.sql has been imported.'
            ]);
        } else {
            echo '<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:8px;color:#991b1b;">'
               . '<h2>Database Connection Error</h2>'
               . '<p>Could not connect to MySQL database <strong>' . htmlspecialchars(DB_NAME) . '</strong>.</p>'
               . '<p>Please start MySQL in XAMPP and run <a href="setup.php">setup.php</a> or import <code>database.sql</code>.</p>'
               . '</div>';
        }
        exit;
    }
}
