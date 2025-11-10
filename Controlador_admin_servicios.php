<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/ServicioRepository.php';

class Controlador_admin_servicios {
    private mysqli $db;
    private ServicioRepository $servRepo;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        // crear ServicioRepository usando la instancia Database
        $this->servRepo = new ServicioRepository(Database::getInstance());
    }

    public function obtenerServicios(): array {
        $sql = "SELECT 
            s.id_servicio,
            s.titulo,
            s.descripcion,
            s.categoria,
            s.precio,
            s.fecha_publicacion,
            CONCAT(u.nombre, ' ', u.apellido) AS proveedor
        FROM servicio s
        LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor
        LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
        ORDER BY s.fecha_publicacion DESC";

        $result = $this->db->query($sql);
        if (!$result) {
            return [];
        }
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Eliminar servicio de forma segura usando la lógica de ServicioRepository.
     * Eso garantiza que se borren conversaciones, mensajes, reservas y archivos asociados.
     */
    public function eliminarServicio(int $id): bool {
        try {
            return $this->servRepo->eliminarServicio($id);
        } catch (Throwable $e) {
            error_log("Controlador_admin_servicios::eliminarServicio error: " . $e->getMessage());
            return false;
        }
    }
}