<?php
declare(strict_types=1);

// Load environment variables from .env file
function loadEnv(string $path): void {
    if (!file_exists($path)) {
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Load .env file from parent directory
loadEnv(__DIR__ . '/../.env');

class Database {
    private static ?mysqli $instance = null;
    
    public static function getInstance(): mysqli {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }
    
    private static function connect(): void {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';
        $name = $_ENV['DB_NAME'] ?? 'qr_attendance';
        
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        try {
            self::$instance = new mysqli($host, $user, $pass, $name);
            self::$instance->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            throw new Exception('Database connection failed. Please check your configuration.');
        }
    }
    
    public static function close(): void {
        if (self::$instance !== null) {
            self::$instance->close();
            self::$instance = null;
        }
    }
    
    public static function escape(string $value): string {
        return self::getInstance()->real_escape_string($value);
    }
    
    public static function prepare(string $sql): ?mysqli_stmt {
        return self::getInstance()->prepare($sql);
    }
}

function getDB(): mysqli {
    return Database::getInstance();
}

$conn = Database::getInstance();
