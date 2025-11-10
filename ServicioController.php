<?php
require_once __DIR__ . '/Database.php';

class ServicioController {
    private mysqli $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    // Obtener todos los servicios del sistema
    public function obtenerServicios(): array {
        $sql = "SELECT s.id_servicio, s.titulo, s.categoria, s.descripcion, 
                       s.precio, s.fecha_publicacion, u.nombre AS proveedor
                FROM servicio s
                LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor
                LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
                ORDER BY s.fecha_publicacion DESC";
        $result = $this->db->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Eliminar un servicio por ID
    public function eliminarServicio(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM servicio WHERE id_servicio = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
