<?php
/**
 * NOXARA - Database Connection (MySQLi Singleton)
 */

if (!defined('NOXARA_ACCESS')) {
    die('Direct access not allowed');
}

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        try {
            $this->connection = new mysqli(
                DB_HOST,
                DB_USER,
                DB_PASS,
                DB_NAME,
                DB_PORT
            );
            
            $this->connection->set_charset(DB_CHARSET);
            $this->connection->query("SET time_zone = '+07:00'");
            
        } catch (mysqli_sql_exception $e) {
            if (APP_DEBUG) {
                die("Database connection failed: " . $e->getMessage());
            }
            die("Database connection failed. Please try again later.");
        }
    }
    
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection(): mysqli {
        return $this->connection;
    }
    
    public function query(string $sql): mysqli_result|bool {
        return $this->connection->query($sql);
    }
    
    public function prepare(string $sql): mysqli_stmt|false {
        return $this->connection->prepare($sql);
    }

    
    public function escape(string $string): string {
        return $this->connection->real_escape_string($string);
    }
    
    public function lastInsertId(): int|string {
        return $this->connection->insert_id;
    }
    
    public function affectedRows(): int|string {
        return $this->connection->affected_rows;
    }
    
    public function beginTransaction(): bool {
        return $this->connection->begin_transaction();
    }
    
    public function commit(): bool {
        return $this->connection->commit();
    }
    
    public function rollback(): bool {
        return $this->connection->rollback();
    }
    
    public function error(): string {
        return $this->connection->error;
    }
    
    public function errno(): int {
        return $this->connection->errno;
    }
    
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Helper function
function db(): mysqli {
    return Database::getInstance()->getConnection();
}

function dbInstance(): Database {
    return Database::getInstance();
}
