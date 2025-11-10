<?php
declare(strict_types=1);

/**
 * Database - singleton mysqli wrapper.
 * Lee primero src/db_config.php (única fuente de truth), si no existe usa variables de entorno DB_*,
 * si tampoco existen usa valores por defecto (solo para desarrollo).
 *
 * Mantiene la API esperada por el resto del proyecto:
 *   Database::getInstance()->getConnection()  => mysqli
 *   Database::getInstance()->prepare($sql)   => mysqli_stmt (lanza RuntimeException si falla)
 *   Database::getInstance()->query($sql)     => mysqli_result|bool
 *   Database::getInstance()->getInsertId()  => int
 *   Database::getInstance()->close()
 *
 * EDITA SOLO src/db_config.php para cambiar credenciales.
 */

final class Database {
    private mysqli $conn;
    private static ?self $instance = null;

    private function __construct(string $host, string $user, string $pass, string $name, int $port) {
        $this->conn = new mysqli($host, $user, $pass, $name, $port);
        if ($this->conn->connect_error) {
            throw new \RuntimeException('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
        $this->conn->set_charset('utf8mb4');
    }

    /**
     * Obtener instancia singleton.
     * Prioridad de configuración:
     *  1) src/db_config.php (RECOMENDADO)
     *  2) Variables de entorno DB_HOST/DB_USER/DB_PASS/DB_NAME/DB_PORT
     *  3) Valores por defecto (solo para dev)
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            // 1) intento leer src/db_config.php
            $cfgPath = __DIR__ . '/db_config.php';
            if (file_exists($cfgPath)) {
                $cfg = require $cfgPath;
                if (!is_array($cfg)) $cfg = [];
            } else {
                // 2) fallback a env vars
                $cfg = [
                    'host' => getenv('DB_HOST') ?: null,
                    'user' => getenv('DB_USER') ?: null,
                    'pass' => getenv('DB_PASS') ?: null,
                    'name' => getenv('DB_NAME') ?: null,
                    'port' => getenv('DB_PORT') !== false ? (int)getenv('DB_PORT') : null,
                ];
            }

            $host = $cfg['host'] ?? 'localhost';
            $user = $cfg['user'] ?? 'root';
            $pass = $cfg['pass'] ?? '';
            $name = $cfg['name'] ?? 'proyecto';
            $port = isset($cfg['port']) && $cfg['port'] !== null ? (int)$cfg['port'] : 3306;

            self::$instance = new self($host, $user, $pass, $name, $port);
        }
        return self::$instance;
    }

    public function getConnection(): mysqli {
        return $this->conn;
    }

    public function query(string $sql): mysqli_result|bool {
        return $this->conn->query($sql);
    }

    public function prepare(string $sql): mysqli_stmt {
        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            throw new \RuntimeException('Error al preparar la consulta: ' . $this->conn->error);
        }
        return $stmt;
    }

    public function getInsertId(): int {
        return (int)$this->conn->insert_id;
    }

    public function close(): void {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    // útil para tests/mocks
    public static function setInstance(self $db): void {
        self::$instance = $db;
    }
    
}