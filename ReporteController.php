<?php
require_once __DIR__ . '/Database.php';

class ReporteController {
    private mysqli $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function crearReporte(int $id_usuario, string $mensaje): bool {
        $stmt = $this->db->prepare("INSERT INTO reporte (id_usuario, descripcion, fecha) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $id_usuario, $mensaje);
        return $stmt->execute();
    }

    public function obtenerReportesConUsuarios(): array {
        $sql = "SELECT r.id_reporte, r.id_usuario, r.descripcion as mensaje, r.estado, r.fecha, 
                       u.email, u.nombre 
                FROM reporte r 
                INNER JOIN usuario u ON r.id_usuario = u.id_usuario 
                ORDER BY r.fecha DESC";
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function obtenerReportes(): array {
        $result = $this->db->query("SELECT * FROM reporte ORDER BY fecha DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function marcarResuelto(int $id): bool {
        $stmt = $this->db->prepare("UPDATE reporte SET estado='resuelto' WHERE id_reporte = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
