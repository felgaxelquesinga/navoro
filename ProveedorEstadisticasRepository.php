<?php
// src/ProveedorEstadisticasRepository.php
declare(strict_types=1);

class ProveedorEstadisticasRepository {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getEstadisticas($id_proveedor) {
        $stats = [
            'totalServicios' => 0,
            'totalReservas' => 0,
            'serviciosCompletados' => 0,
            'tasaAceptacion' => 0,
            'totalMensajes' => 0,
            'ultimoServicio' => null,
            'calificacionPromedio' => null
        ];

        // Total de servicios publicados
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM servicio WHERE id_proveedor = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id_proveedor);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $stats['totalServicios'] = (int)$row['total'];
            }
            $stmt->close();
        }

        // Total de reservas y completadas
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_reservas,
                SUM(CASE WHEN estado = 'aceptada' THEN 1 ELSE 0 END) as aceptadas,
                SUM(CASE WHEN completado = 1 THEN 1 ELSE 0 END) as completadas
            FROM reserva 
            WHERE id_proveedor = ?
        ");
        if ($stmt) {
            $stmt->bind_param("i", $id_proveedor);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $stats['totalReservas'] = (int)$row['total_reservas'];
                $stats['serviciosCompletados'] = (int)$row['completadas'];
                $stats['tasaAceptacion'] = $row['total_reservas'] > 0
                    ? round(($row['aceptadas'] / $row['total_reservas']) * 100, 2)
                    : 0;
            }
            $stmt->close();
        }

        // Total de mensajes
        $stmt = $this->db->prepare("
            SELECT COUNT(m.id_mensaje) as total
            FROM mensaje m
            JOIN conversacion c ON m.id_conversacion = c.id_conversacion
            WHERE c.id_proveedor = ?
        ");
        if ($stmt) {
            $stmt->bind_param("i", $id_proveedor);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $stats['totalMensajes'] = (int)$row['total'];
            }
            $stmt->close();
        }

        // Último servicio publicado
        $stmt = $this->db->prepare("
            SELECT fecha_publicacion 
            FROM servicio 
            WHERE id_proveedor = ? 
            ORDER BY fecha_publicacion DESC 
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $id_proveedor);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $stats['ultimoServicio'] = $row['fecha_publicacion'];
            }
            $stmt->close();
        }

        // Calificación promedio (adaptativo según esquema de resena)
        $stats['calificacionPromedio'] = $this->calcularCalificacionPromedio((int)$id_proveedor);

        return $stats;
    }

    /**
     * Completa una reserva indicando el precio final.
     * Solo puede hacerlo el proveedor dueño de la reserva.
     * Retorna true si se actualizó una fila.
     */
    public function completarReserva(int $id_reserva, int $id_proveedor, float $precioF): bool {
        $stmt = $this->db->prepare("UPDATE reserva SET completado = 1, precioF = ?, estado = 'completada' WHERE id_reserva = ? AND id_proveedor = ? AND completado = 0");
        if (!$stmt) return false;
        $stmt->bind_param('dii', $precioF, $id_reserva, $id_proveedor);
        $stmt->execute();
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }

    /**
     * Marca una reserva como completada (versión por cliente).
     */
    public function marcarReservaCompletada($id_reserva, $id_cliente): bool {
        $stmt = $this->db->prepare("
            UPDATE reserva 
            SET completado = 1 
            WHERE id_reserva = ? AND id_cliente = ? AND completado = 0
        ");
        if (!$stmt) return false;
        $stmt->bind_param("ii", $id_reserva, $id_cliente);
        $stmt->execute();
        $ok = $stmt->affected_rows > 0;
        $stmt->close();
        return $ok;
    }

    /**
     * Calcula la calificación promedio del proveedor.
     * Soporta:
     *  - esquema nuevo: resena.id_proveedor
     *  - esquema antiguo: resena.id_servicio JOIN servicio
     */
    public function calcularCalificacionPromedio(int $id_proveedor): ?float {
        // Detectar si resena tiene id_proveedor
        $has_id_proveedor = false;
        $stmtChk = $this->db->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resena' AND COLUMN_NAME = 'id_proveedor'");
        if ($stmtChk) {
            $stmtChk->execute();
            $resChk = $stmtChk->get_result();
            if ($resChk && $resChk->num_rows > 0) $has_id_proveedor = true;
            $stmtChk->close();
        }

        if ($has_id_proveedor) {
            $stmt = $this->db->prepare("SELECT AVG(calificacion) as promedio FROM resena WHERE id_proveedor = ?");
            if (!$stmt) return null;
            $stmt->bind_param('i', $id_proveedor);
        } else {
            // fallback al esquema anterior (resena.id_servicio -> servicio.id_proveedor)
            $stmt = $this->db->prepare("SELECT AVG(r.calificacion) as promedio FROM resena r JOIN servicio s ON r.id_servicio = s.id_servicio WHERE s.id_proveedor = ?");
            if (!$stmt) return null;
            $stmt->bind_param('i', $id_proveedor);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if ($row && $row['promedio'] !== null) {
            return round((float)$row['promedio'], 2);
        }
        return null;
    }
}