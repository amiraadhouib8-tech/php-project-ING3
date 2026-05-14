<?php
/**
 * Fichier de configuration et de connexion à la base de données MySQLi
 * Compatible XAMPP / MySQL.
 */

// Paramètres de connexion
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'art_tunisien');
define('DB_USER', 'root');
define('DB_PASSWORD', '');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

class MysqliPDOStatement {
    private ?mysqli_stmt $stmt;
    private ?mysqli_result $result;

    public function __construct(?mysqli_stmt $stmt = null, ?mysqli_result $result = null)
    {
        $this->stmt = $stmt;
        $this->result = $result;
    }

    private function bindParams(array $params): void
    {
        if (empty($params) || $this->stmt === null) {
            return;
        }

        $types = '';
        $refs = [];
        foreach ($params as $value) {
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_float($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
            $refs[] = $value;
        }

        $this->stmt->bind_param($types, ...$refs);
    }

    public function execute(array $params = []): bool
    {
        if ($this->stmt === null) {
            return false;
        }
        if (!empty($params)) {
            $this->bindParams($params);
        }
        $this->stmt->execute();
        $result = $this->stmt->get_result();
        $this->result = ($result instanceof mysqli_result) ? $result : null;
        return true;
    }

    public function fetch(): mixed
    {
        return $this->result ? $this->result->fetch_assoc() : null;
    }

    public function fetchAll(): array
    {
        return $this->result ? $this->result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (!$this->result) {
            return null;
        }
        $row = $this->result->fetch_row();
        return $row[$column] ?? null;
    }
}

class MysqliPDO {
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function prepare(string $sql): MysqliPDOStatement
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Erreur de préparation : ' . $this->conn->error);
        }
        return new MysqliPDOStatement($stmt);
    }

    public function query(string $sql): MysqliPDOStatement
    {
        $result = $this->conn->query($sql);
        if ($result === false) {
            throw new Exception('Erreur de requête : ' . $this->conn->error);
        }
        return new MysqliPDOStatement(null, $result);
    }

    public function beginTransaction(): bool
    {
        return $this->conn->begin_transaction();
    }

    public function commit(): bool
    {
        return $this->conn->commit();
    }

    public function rollBack(): bool
    {
        return $this->conn->rollback();
    }
}

try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
    $mysqli->set_charset('utf8mb4');
    $pdo = new MysqliPDO($mysqli);
} catch (Exception $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

// La variable $pdo est maintenant disponible pour être utilisée dans tous les fichiers qui incluent celui-ci
?>