<?php
declare(strict_types=1);
require_once __DIR__ . '/Database.php';

class MensajeRepository {
    private mysqli $conn;

    public function __construct(private Database $db) {
        $this->conn = $db->getConnection();
    }

    /**
     * Crea un mensaje.
     * $leido: 1 si el mensaje debe considerarse leído por su remitente (para que el
     * remitente no lo vea como no-leído), 0 en caso contrario.
     */
    public function create(int $id_conversacion, int $id_usuario, string $contenido, int $leido = 1): int {
        $stmt = $this->conn->prepare("INSERT INTO mensaje (id_conversacion, id_usuario, contenido, fecha_envio, leido) VALUES (?, ?, ?, NOW(), ?)");
        if (!$stmt) throw new RuntimeException("Prepare failed: " . $this->conn->error);
        $stmt->bind_param('iisi', $id_conversacion, $id_usuario, $contenido, $leido);
        $stmt->execute();
        $id = (int)$this->conn->insert_id;
        $stmt->close();
        return $id;
    }

    /**
     * Obtiene todos los mensajes de una conversación, incluyendo el flag 'leido'.
     */
    public function getByConversacion(int $id_conversacion): array {
        $stmt = $this->conn->prepare("
            SELECT m.id_mensaje, m.id_conversacion, m.id_usuario, m.contenido, m.fecha_envio, m.leido, u.nombre, u.apellido
            FROM mensaje m
            LEFT JOIN usuario u ON m.id_usuario = u.id_usuario
            WHERE m.id_conversacion = ?
            ORDER BY m.fecha_envio ASC
        ");
        if (!$stmt) return [];
        $stmt->bind_param('i', $id_conversacion);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows ?: [];
    }

    /**
     * Marca como leídos todos los mensajes de una conversación que NO fueron enviados
     * por $id_usuario (es decir, marca los mensajes del otro lado como leídos).
     */
    public function markConversationReadByUser(int $id_conversacion, int $id_usuario): bool {
        $stmt = $this->conn->prepare("UPDATE mensaje SET leido = 1 WHERE id_conversacion = ? AND id_usuario <> ? AND leido = 0");
        if (!$stmt) return false;
        $stmt->bind_param('ii', $id_conversacion, $id_usuario);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool)$ok;
    }

    /**
     * Cuenta mensajes no leídos de una conversación para un usuario (mensajes enviados por otros).
     */
    public function countUnreadByConversacionForUser(int $id_conversacion, int $id_usuario): int {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS unread FROM mensaje WHERE id_conversacion = ? AND id_usuario <> ? AND leido = 0");
        if (!$stmt) return 0;
        $stmt->bind_param('ii', $id_conversacion, $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row && isset($row['unread']) ? (int)$row['unread'] : 0;
    }
}