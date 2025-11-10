<?php
class ReservaController {
    private $db;

    public function __construct(Database $db) {
        $this->db = $db;
    }

    /**
     * Obtener reservas públicas de un servicio.
     * Ahora excluye reservas que ya fueron marcadas como completadas (completado = 1).
     */
    public function obtenerReservas(int $id_servicio): array {
        $conn = $this->db->getConnection();
        $query = "SELECT r.*, u.nombre as cliente_nombre, u.apellido as cliente_apellido, 
                  u.email as cliente_email, c.id_cliente, u.id_usuario
                  FROM reserva r 
                  INNER JOIN cliente c ON r.id_cliente = c.id_cliente
                  INNER JOIN usuario u ON c.id_usuario = u.id_usuario 
                  WHERE r.id_servicio = ? AND COALESCE(r.completado,0) = 0
                  ORDER BY r.fecha_creacion DESC";

        $stmt = $conn->prepare($query);
        if (!$stmt) return [];
        $stmt->bind_param("i", $id_servicio);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows ?: [];
    }

    public function actualizarEstado(int $reserva_id, string $action): bool {
        $conn = $this->db->getConnection();
        $nuevo_estado = ($action === 'aceptar') ? 'aceptada' : 'rechazada';
        
        $stmt = $conn->prepare("UPDATE reserva SET estado = ? WHERE id_reserva = ?");
        if (!$stmt) return false;
        $stmt->bind_param("si", $nuevo_estado, $reserva_id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}