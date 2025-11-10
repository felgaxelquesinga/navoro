<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

class ConversacionRepository {
    private mysqli $conn;

    public function __construct(private Database $db) {
        $this->conn = $db->getConnection();
    }

    public function findById(int $id): ?array {
        $sql = "
            SELECT 
                conv.*,
                r.estado as estado_reserva,
                r.completado,
                r.precioF AS precioF,
                c.id_usuario as cliente_id_usuario,
                p.id_usuario as proveedor_id_usuario,
                s.id_servicio,
                s.titulo as servicio_titulo,
                s.precio AS precio_por_hora
            FROM conversacion conv
            LEFT JOIN reserva r ON conv.id_reserva = r.id_reserva
            LEFT JOIN cliente c ON conv.id_cliente = c.id_cliente
            LEFT JOIN proveedor p ON conv.id_proveedor = p.id_proveedor
            LEFT JOIN servicio s ON conv.id_servicio = s.id_servicio
            WHERE conv.id_conversacion = ?
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    public function findByReservaId(int $id_reserva): ?array {
        $stmt = $this->conn->prepare("SELECT * FROM conversacion WHERE id_reserva = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $id_reserva);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    // Crear nueva conversacion (devuelve id)
    public function create(int $id_cliente, int $id_proveedor, int $id_servicio, ?int $id_reserva = null): int {
        $stmt = $this->conn->prepare("INSERT INTO conversacion (id_cliente, id_proveedor, id_servicio, id_reserva, estado, fecha_creacion) VALUES (?, ?, ?, ?, 'activa', NOW())");
        if (!$stmt) throw new RuntimeException("Prepare failed: " . $this->conn->error);
        $stmt->bind_param('iiii', $id_cliente, $id_proveedor, $id_servicio, $id_reserva);
        $stmt->execute();
        $id = (int)$this->conn->insert_id;
        $stmt->close();
        return $id;
    }

    /**
     * Lista las conversaciones en las que participa el usuario (tanto si es cliente como proveedor).
     * Devuelve filas con datos básicos y el último mensaje.
     */
    public function listByUsuario(int $id_usuario): array {
        // Subconsultas para identificar id_cliente/id_proveedor del usuario
        $sql = "
            SELECT
                conv.id_conversacion,
                conv.id_servicio,
                conv.id_reserva,
                conv.estado,
                conv.fecha_creacion,
                uc.id_usuario AS cliente_id_usuario,
                CONCAT(uc.nombre, ' ', uc.apellido) AS cliente_nombre,
                up.id_usuario AS proveedor_id_usuario,
                CONCAT(up.nombre, ' ', up.apellido) AS proveedor_nombre,
                s.titulo AS servicio_titulo,
                m.contenido AS ultimo_mensaje,
                m.fecha_envio AS ultimo_fecha
            FROM conversacion conv
            LEFT JOIN servicio s ON s.id_servicio = conv.id_servicio
            LEFT JOIN cliente c ON conv.id_cliente = c.id_cliente
            LEFT JOIN usuario uc ON c.id_usuario = uc.id_usuario
            LEFT JOIN proveedor p ON conv.id_proveedor = p.id_proveedor
            LEFT JOIN usuario up ON p.id_usuario = up.id_usuario
            LEFT JOIN (
                SELECT id_conversacion, contenido, fecha_envio
                FROM mensaje
                ORDER BY fecha_envio DESC
            ) m ON m.id_conversacion = conv.id_conversacion
            WHERE
                conv.id_cliente = (SELECT id_cliente FROM cliente WHERE id_usuario = ?)
                OR conv.id_proveedor = (SELECT id_proveedor FROM proveedor WHERE id_usuario = ?)
            GROUP BY conv.id_conversacion
            ORDER BY COALESCE(m.fecha_envio, conv.fecha_creacion) DESC
        ";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param('ii', $id_usuario, $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows ?: [];
    }

    // Verifica que el id_usuario (usuario logueado) sea participante de la conversación
    public function userIsParticipant(int $id_conversacion, int $id_usuario): bool {
        $stmt = $this->conn->prepare("
            SELECT 1
            FROM conversacion conv
            LEFT JOIN cliente c ON conv.id_cliente = c.id_cliente
            LEFT JOIN proveedor p ON conv.id_proveedor = p.id_proveedor
            WHERE conv.id_conversacion = ? AND (c.id_usuario = ? OR p.id_usuario = ?)
            LIMIT 1
        ");
        if (!$stmt) return false;
        $stmt->bind_param('iii', $id_conversacion, $id_usuario, $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $ok = ($res && $res->num_rows > 0);
        $stmt->close();
        return $ok;
    }
}