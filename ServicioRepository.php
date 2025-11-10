<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class ServicioRepository {
    private $conn;

    public function __construct(private Database $db) {
        $this->conn = $this->db->getConnection();
    }

    /**
     * Crear servicio. $imagenData es NULL o contenido binario, $imagenMime es string o null.
     */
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
        ?string $imagenData = null,
        ?string $imagenMime = null
    ): int {
        $sql = "INSERT INTO servicio 
                (id_proveedor, categoria, departamento, titulo, descripcion, precio, zona, fecha_publicacion, Horainicio, Horafinal, imagen_mime)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            throw new \Exception('Prepare failed: ' . $this->conn->error);
        }

        $precioParam  = $precio; // puede ser null
        $zonaParam    = $zona ?: null;
        $mimeParam    = $imagenMime ?: null;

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

        // Si vino imagen binaria, actualizar la columna imagen usando send_long_data
        if ($imagenData !== null && $imagenData !== '') {
            $upd = $this->conn->prepare("UPDATE servicio SET imagen = ? WHERE id_servicio = ?");
            if ($upd) {
                $null = null;
                $upd->bind_param('bi', $null, $idInsertado);
                $upd->send_long_data(0, $imagenData);
                $upd->execute();
                if ($upd->error) error_log("ServicioRepository::create send_long_data error: " . $upd->error);
                $upd->close();
            } else {
                error_log("ServicioRepository::create prepare update imagen failed: " . $this->conn->error);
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

    // ===================== ELIMINAR SERVICIO =====================
    public function eliminarServicio(int $id_servicio): bool {
        $this->conn->begin_transaction();
        try {
            // 1) Borrar mensajes que pertenezcan a conversaciones vinculadas a este servicio
            $stmtM = $this->conn->prepare("
                DELETE m FROM mensaje m
                JOIN conversacion c ON m.id_conversacion = c.id_conversacion
                WHERE c.id_servicio = ?
            ");
            if ($stmtM) {
                $stmtM->bind_param('i', $id_servicio);
                $stmtM->execute();
                $stmtM->close();
            }

            // 2) Borrar conversaciones vinculadas a este servicio
            $stmtC = $this->conn->prepare("DELETE FROM conversacion WHERE id_servicio = ?");
            if ($stmtC) {
                $stmtC->bind_param('i', $id_servicio);
                $stmtC->execute();
                $stmtC->close();
            }

            // 3) NO eliminar reservas: desasociarlas (id_servicio = NULL) para preservar histórico
            $stmtRupd = $this->conn->prepare("UPDATE reserva SET id_servicio = NULL WHERE id_servicio = ?");
            if ($stmtRupd) {
                $stmtRupd->bind_param('i', $id_servicio);
                $stmtRupd->execute();
                $stmtRupd->close();
            } else {
                error_log("ServicioRepository::eliminarServicio update reservas failed: " . $this->conn->error);
            }

            // 4) Desasociar reseñas que apunten a este servicio (mantener reseña pero quitar FK)
            //    Esto evita violaciones de FK. Si tu política fuera borrar reseñas, cambiar por DELETE.
            $stmtResUpd = $this->conn->prepare("UPDATE resena SET id_servicio = NULL WHERE id_servicio = ?");
            if ($stmtResUpd) {
                $stmtResUpd->bind_param('i', $id_servicio);
                $stmtResUpd->execute();
                $stmtResUpd->close();
            } else {
                // si la columna no existe o falla, se registra y seguimos (no crítico)
                error_log("ServicioRepository::eliminarServicio update resena failed (posible ausencia de columna): " . $this->conn->error);
            }

            // 5) Borrar el servicio
            $stmtS = $this->conn->prepare("DELETE FROM servicio WHERE id_servicio = ?");
            if (!$stmtS) {
                throw new RuntimeException("Prepare delete servicio failed: " . $this->conn->error);
            }
            $stmtS->bind_param('i', $id_servicio);
            if (!$stmtS->execute()) {
                $err = $stmtS->error;
                $stmtS->close();
                throw new RuntimeException("Delete servicio failed: " . $err);
            }
            $stmtS->close();

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log("ServicioRepository::eliminarServicio error: " . $e->getMessage());
            return false;
        }
    }

    public function obtenerServicios($por_pagina, $offset) {
        $sql = "SELECT * FROM servicio ORDER BY fecha_publicacion DESC LIMIT $por_pagina OFFSET $offset";
        return $this->conn->query($sql);
    }

    public function contarServicios() {
        $sql = "SELECT COUNT(*) AS total FROM servicio";
        $result = $this->conn->query($sql);
        return $result->fetch_assoc()['total'];
    }

    public function obtenerServiciosPorProveedor(int $id_proveedor, int $limit = 6, int $offset = 0) {
        $id = (int)$id_proveedor;
        $limit = max(0, (int)$limit);
        $offset = max(0, (int)$offset);

        $sql = "SELECT s.id_servicio, s.titulo, s.descripcion, s.precio, s.fecha_publicacion, s.id_proveedor
                FROM servicio s
                WHERE s.id_proveedor = {$id}
                ORDER BY s.fecha_publicacion DESC
                LIMIT {$limit} OFFSET {$offset}";

        return $this->conn->query($sql);
    }

    public function contarServiciosPorProveedor(int $id_proveedor): int {
        $id = (int)$id_proveedor;
        $sql = "SELECT COUNT(*) AS total FROM servicio WHERE id_proveedor = {$id}";
        $res = $this->conn->query($sql);
        if (!$res) return 0;
        $row = $res->fetch_assoc();
        return isset($row['total']) ? (int)$row['total'] : 0;
    }

    public function obtenerServicioPorId(int $id_servicio): ?array {
        $stmt = $this->conn->prepare("SELECT id_servicio, id_proveedor, categoria, titulo, descripcion, precio, zona, fecha_publicacion, Horainicio, Horafinal, imagen_mime FROM servicio WHERE id_servicio = ? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $id_servicio);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return $row ?: null;
    }

    public function actualizarServicio(int $id_servicio, string $titulo, string $descripcion, ?float $precio, ?string $imagenData = null, ?string $imagenMime = null): bool {
        // Actualizar campos no-blob (titulo, descripcion, precio, imagen_mime si fue enviada)
        if ($imagenMime !== null) {
            $stmt = $this->conn->prepare("UPDATE servicio SET titulo=?, descripcion=?, precio=?, imagen_mime=? WHERE id_servicio=?");
            $stmt->bind_param('ssdsi', $titulo, $descripcion, $precio, $imagenMime, $id_servicio);
        } else {
            $stmt = $this->conn->prepare("UPDATE servicio SET titulo=?, descripcion=?, precio=? WHERE id_servicio=?");
            $stmt->bind_param('ssdi', $titulo, $descripcion, $precio, $id_servicio);
        }
        $ok = $stmt->execute();
        if (!$ok) error_log("ServicioRepository::actualizarServicio execute failed: " . $stmt->error);
        $stmt->close();

        // Si llegó imagenData, actualizar blob con send_long_data
        if ($imagenData !== null && $imagenData !== '') {
            $upd = $this->conn->prepare("UPDATE servicio SET imagen = ? WHERE id_servicio = ?");
            if ($upd) {
                $null = null;
                $upd->bind_param('bi', $null, $id_servicio);
                $upd->send_long_data(0, $imagenData);
                $upd->execute();
                if ($upd->error) error_log("ServicioRepository::actualizarServicio send_long_data error: " . $upd->error);
                $upd->close();
            } else {
                error_log("ServicioRepository::actualizarServicio prepare blob failed: " . $this->conn->error);
            }
        }

        return (bool)$ok;
    }
}