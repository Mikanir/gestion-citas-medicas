<?php
// Configuración de conexión a base de datos MySQL
// Sistema de Gestión de Citas Médicas

class Database {
    private $host = 'localhost';
    private $db_name = 'citas_medicas';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    public $conn;

    // Obtener conexión a la base de datos
    public function getConnection() {
        $this->conn = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $e) {
            throw new PDOException("Error de conexión a la base de datos: " . $e->getMessage());
        }

        return $this->conn;
    }
}
?>
