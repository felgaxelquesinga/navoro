<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class ServiceRepository {
    private $conn;

    public function __construct(private Database $db) {
        $this->conn = $this->db->getConnection();
    }

    public function create(
        int $id_proveedor,
        string $categoria,
        string $departamento,
        string $titulo,
        string $descripcion,
        ?float $precio,
        ?string $zona,
        string $horaInicio,
        string $horaFinal,
        ?string $archivo = null,
        ?string $archivoMime = null // nuevo: mime si se pasa
    ): int {
        // Nota: $archivo aquí se interpretará como contenido binario si se pasa
        $sql = "INSERT INTO servicio 
                (id_proveedor, categoria, departamento, titulo, descripcion, precio, zona, fecha_publicacion, Horainicio, Horafinal, imagen_mime)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Prepare failed: ' . $this->conn->error);
        }

        $precioParam  = $precio; // puede ser null
        $zonaParam    = $zona ?: null;
        $mimeParam    = $archivoMime ?: null;

        $stmt->bind_param(
            'isssssdsss',
            $id_proveedor,
            $categoria,
            $departamento,
            $titulo,
            $descripcion,
            $precioParam,
            $zonaParam,
            $horaInicio,
            $horaFinal,
            $mimeParam
        );

        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new \Exception('Error al publicar el servicio: ' . $error);
        }

        $idInsertado = (int)$this->conn->insert_id;
        $stmt->close();

        if ($archivo !== null && $archivo !== '') {
            // archivo es contenido binario
            $upd = $this->conn->prepare("UPDATE servicio SET imagen = ? WHERE id_servicio = ?");
            if ($upd) {
                $null = null;
                $upd->bind_param('bi', $null, $idInsertado);
                $upd->send_long_data(0, $archivo);
                $upd->execute();
                if ($upd->error) error_log("ServiceRepository::create send_long_data error: " . $upd->error);
                $upd->close();
            } else {
                error_log("ServiceRepository::create prepare update imagen failed: " . $this->conn->error);
            }
        }

        return $idInsertado;
    }

    public function findByTituloAndProveedor(string $titulo, int $id_proveedor): ?array {
        $sql = "SELECT * FROM servicio WHERE titulo = ? AND id_proveedor = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param('si', $titulo, $id_proveedor);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }
}