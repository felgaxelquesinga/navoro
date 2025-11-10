<?php
// src/Controlador_servicio_detalle.php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Controlador_servicio_detalle {
    private mysqli $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function obtenerDetalle(int $id_servicio): ?array {
        $sql = "
            SELECT 
                s.*,
                p.id_proveedor,
                u.id_usuario AS usuario_proveedor_id,
                u.nombre AS proveedor_nombre,
                u.apellido AS proveedor_apellido,
                u.email AS proveedor_email,
                u.telefono AS proveedor_telefono
            FROM servicio s
            LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor
            LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
            WHERE s.id_servicio = ?
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("Controlador_servicio_detalle: prepare failed: " . $this->conn->error);
            return null;
        }
        $stmt->bind_param('i', $id_servicio);
        if (!$stmt->execute()) {
            error_log("Controlador_servicio_detalle: execute failed: " . $stmt->error);
            $stmt->close();
            return null;
        }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) return null;

        // Normalizar algunos campos
        $row['zona'] = $row['zona'] ?? '';
        $row['departamento'] = $row['departamento'] ?? '';
        $row['titulo'] = $row['titulo'] ?? '';
        $row['descripcion'] = $row['descripcion'] ?? '';
        $row['precio'] = $row['precio'] === null ? null : (float)$row['precio'];

        return $row;
    }

    /**
     * Devuelve la ruta pública de la imagen/archivo asociado al servicio:
     * - Si servicio tiene imagen (BLOB) en BD -> servicio_imagen.php?id_servicio=...
     * - Si no, intenta aún resolver a uploads/default.png (por compatibilidad)
     */
    public function resolverRutaArchivo(array $servicio): string {
        $uploadsPublicPrefix = 'uploads/';
        $default = 'uploads/default.png';

        // Si existe imagen en BD (columna imagen_mime o imagen no nula) devolvemos endpoint
        if (isset($servicio['imagen_mime']) && $servicio['imagen_mime'] !== null) {
            return 'servicio_imagen.php?id_servicio=' . (int)($servicio['id_servicio'] ?? 0);
        }

        // Compatibilidad: si todavía existe campo 'archivo' (no migrado), intentar usarlo
        $archivo = $servicio['archivo'] ?? '';
        if ($archivo !== '' && strtolower($archivo) !== '0' && strtolower($archivo) !== 'null') {
            $basename = basename($archivo);
            $rutaFisica = __DIR__ . '/../public/uploads/' . $basename;
            if (file_exists($rutaFisica)) {
                return $uploadsPublicPrefix . $basename;
            }
            // fallback directo si archivo ya es ruta pública relativa
            $possible = ltrim($archivo, '/');
            if (file_exists(__DIR__ . '/../public/' . $possible)) {
                return $possible;
            }
        }

        return $default;
    }
}