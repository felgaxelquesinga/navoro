<?php
require_once __DIR__ . '/Database.php';

class PerfilRepository {
    private $conn;

    public function __construct(Database $db) {
        $this->conn = $db->getConnection();
        if (!is_object($this->conn) || !method_exists($this->conn, 'prepare')) {
            throw new \RuntimeException('PerfilRepository: getConnection() debe devolver un mysqli válido.');
        }
    }

    private function hasColumn(string $table, string $column): bool {
        $safeColumn = $this->conn->real_escape_string($column);
        $safeTable = $this->conn->real_escape_string($table);
        $sql = "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'";
        $res = $this->conn->query($sql);
        if (!$res) {
            error_log("PerfilRepository::hasColumn failed: " . $this->conn->error);
            return false;
        }
        $exists = $res->num_rows > 0;
        $res->free();
        return $exists;
    }

    public function getClienteByUsuarioId(int $id_usuario): array {
        // incluir foto desde tabla usuario cuando exista columna 'foto'
        $includeFoto = $this->hasColumn('usuario', 'foto');
        $includeDescripcion = $this->hasColumn('cliente', 'descripcion');

        $cols = "u.id_usuario, u.nombre, u.apellido, u.email, u.telefono, c.id_cliente";
        if ($includeDescripcion) $cols .= ", c.descripcion";
        if ($includeFoto) {
            // devolver si tiene foto y el tipo mime (no volcamos blob completo)
            $cols .= ", (u.foto IS NOT NULL) AS has_foto, u.foto_mime";
        } else {
            $cols .= ", 0 AS has_foto";
        }

        $sql = "SELECT {$cols}
                FROM usuario u
                LEFT JOIN cliente c ON c.id_usuario = u.id_usuario
                WHERE u.id_usuario = ?";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("PerfilRepository::getClienteByUsuarioId prepare failed: " . $this->conn->error);
            return [];
        }
        $stmt->bind_param('i', $id_usuario);
        if (!$stmt->execute()) { $stmt->close(); return []; }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : [];
        $stmt->close();

        $row = $row ?? [];
        $row['descripcion'] = $row['descripcion'] ?? '';
        // asegurar que has_foto sea boolean
        $row['has_foto'] = isset($row['has_foto']) ? ((int)$row['has_foto'] === 1) : false;
        // la ruta pública se resuelve en el controlador/perfil: usamos usuario_foto.php
        return $row;
    }

    public function getProveedorByUsuarioId(int $id_usuario): array {
        $includeFoto = $this->hasColumn('usuario', 'foto');
        $includeDescripcion = $this->hasColumn('proveedor', 'descripcion_perfil');

        $cols = "p.id_proveedor, u.id_usuario, u.nombre, u.apellido, u.email, u.telefono";
        if ($includeDescripcion) $cols .= ", p.descripcion_perfil";
        if ($includeFoto) $cols .= ", (u.foto IS NOT NULL) AS has_foto, u.foto_mime";
        else $cols .= ", 0 AS has_foto";

        $sql = "SELECT {$cols}
                FROM proveedor p
                JOIN usuario u ON p.id_usuario = u.id_usuario
                WHERE u.id_usuario = ? LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("PerfilRepository::getProveedorByUsuarioId prepare failed: " . $this->conn->error);
            return [];
        }
        $stmt->bind_param('i', $id_usuario);
        if (!$stmt->execute()) {
            error_log("PerfilRepository::getProveedorByUsuarioId execute failed: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : [];
        $stmt->close();

        $row = $row ?? [];
        $row['has_foto'] = isset($row['has_foto']) ? ((int)$row['has_foto'] === 1) : false;
        // asegurar key descripcion_perfil exista aunque sea vacía
        if ($includeDescripcion) $row['descripcion_perfil'] = $row['descripcion_perfil'] ?? '';
        else $row['descripcion_perfil'] = '';
        return $row;
    }

    public function updateUsuarioNombreApellido(int $id_usuario, string $nombre, string $apellido): bool {
        $sql = "UPDATE usuario SET nombre = ?, apellido = ? WHERE id_usuario = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) { error_log("updateUsuarioNombreApellido prepare failed: " . $this->conn->error); return false; }
        $stmt->bind_param('ssi', $nombre, $apellido, $id_usuario);
        $ok = $stmt->execute();
        if (!$ok) error_log("updateUsuarioNombreApellido execute failed: " . $stmt->error);
        $stmt->close();
        return (bool)$ok;
    }

    // Nuevo: actualizar la foto del usuario almacenándola en usuario.foto (BLOB) y foto_mime
    // Modificado: si el usuario ya tiene una foto, NO permitimos reemplazarla (sólo la primera subida).
    public function updateUsuarioFoto(int $id_usuario, ?string $fotoData, ?string $fotoMime): bool {
        // Asegurar que las columnas existen (debieron crearse por migración)
        if (!$this->hasColumn('usuario', 'foto')) {
            if (!$this->conn->query("ALTER TABLE usuario ADD COLUMN foto LONGBLOB NULL")) {
                error_log("updateUsuarioFoto: no se pudo crear columna foto: " . $this->conn->error);
                return false;
            }
        }
        if (!$this->hasColumn('usuario', 'foto_mime')) {
            if (!$this->conn->query("ALTER TABLE usuario ADD COLUMN foto_mime VARCHAR(100) NULL")) {
                error_log("updateUsuarioFoto: no se pudo crear columna foto_mime: " . $this->conn->error);
                return false;
            }
        }

        // Comprobar si ya existe foto para este usuario
        $chk = $this->conn->prepare("SELECT foto IS NOT NULL AS has_foto FROM usuario WHERE id_usuario = ? LIMIT 1");
        if (!$chk) {
            error_log("updateUsuarioFoto: fallo prepare check existing foto: " . $this->conn->error);
            return false;
        }
        $chk->bind_param('i', $id_usuario);
        if (!$chk->execute()) {
            error_log("updateUsuarioFoto: fallo execute check existing foto: " . $chk->error);
            $chk->close();
            return false;
        }
        $cres = $chk->get_result();
        $crow = $cres ? $cres->fetch_assoc() : null;
        $chk->close();
        $alreadyHas = isset($crow['has_foto']) && ((int)$crow['has_foto'] === 1);

        // Si ya tiene foto, no permitimos actualizar/reescribir (según requisito del cliente)
        if ($alreadyHas && $fotoData !== null && $fotoData !== '') {
            // No permitimos reemplazar la imagen ya subida
            error_log("updateUsuarioFoto: intento de reemplazar foto del usuario {$id_usuario} bloqueado");
            return false;
        }

        // Actualizar foto_mime primero (puede ser NULL para borrar)
        $mimeParam = $fotoMime ?: null;
        $stmt = $this->conn->prepare("UPDATE usuario SET foto_mime = ? WHERE id_usuario = ?");
        if (!$stmt) { error_log("updateUsuarioFoto prepare mime failed: " . $this->conn->error); return false; }
        $stmt->bind_param('si', $mimeParam, $id_usuario);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) { error_log("updateUsuarioFoto execute mime failed"); return false; }

        // Si no hay datos binarios, dejamos la columna foto como NULL (o la mantenemos)
        if ($fotoData === null || $fotoData === '') {
            // si no hay datos y no existía previamente, simplemente devuelve true (no hay cambio)
            return true;
        }

        // Guardar el blob con send_long_data en chunks (solo si no existía foto)
        if ($alreadyHas) {
            // doble chequeo: si ya tenía foto, no hacemos nada
            return false;
        }

        $upd = $this->conn->prepare("UPDATE usuario SET foto = ? WHERE id_usuario = ?");
        if (!$upd) {
            error_log("updateUsuarioFoto prepare blob failed: " . $this->conn->error);
            return false;
        }

        $null = null;
        if (!$upd->bind_param('bi', $null, $id_usuario)) {
            error_log("updateUsuarioFoto bind_param failed: " . $upd->error);
            $upd->close();
            return false;
        }

        $length = strlen($fotoData);
        $pos = 0;
        $chunkSize = 8192;
        try {
            while ($pos < $length) {
                $chunk = substr($fotoData, $pos, $chunkSize);
                $upd->send_long_data(0, $chunk);
                $pos += $chunkSize;
            }
            $resExec = $upd->execute();
            if (!$resExec) {
                error_log("updateUsuarioFoto execute blob failed: " . $upd->error);
            }
            $upd->close();
            return (bool)$resExec;
        } catch (\Throwable $e) {
            error_log("updateUsuarioFoto exception: " . $e->getMessage());
            try { $upd->close(); } catch (\Throwable $_) {}
            return false;
        }
    }

    // Nuevo: actualizar la descripción del proveedor (descripcion_perfil en tabla proveedor)
    public function updateProveedorDescripcionByUsuarioId(int $id_usuario, string $descripcion): bool {
        // Asegurar columna
        if (!$this->hasColumn('proveedor', 'descripcion_perfil')) {
            if (!$this->conn->query("ALTER TABLE proveedor ADD COLUMN descripcion_perfil TEXT NULL")) {
                error_log("updateProveedorDescripcionByUsuarioId: no se pudo crear columna descripcion_perfil: " . $this->conn->error);
                return false;
            }
        }

        // Obtener id_proveedor para el usuario
        $stmt = $this->conn->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ? LIMIT 1");
        if (!$stmt) { error_log("updateProveedorDescripcionByUsuarioId select prepare failed: " . $this->conn->error); return false; }
        $stmt->bind_param('i', $id_usuario);
        if (!$stmt->execute()) { error_log("updateProveedorDescripcionByUsuarioId select execute failed: " . $stmt->error); $stmt->close(); return false; }
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if (!$row || empty($row['id_proveedor'])) {
            error_log("updateProveedorDescripcionByUsuarioId: proveedor no encontrado para usuario {$id_usuario}");
            return false;
        }
        $id_proveedor = (int)$row['id_proveedor'];

        // Actualizar descripción
        $upd = $this->conn->prepare("UPDATE proveedor SET descripcion_perfil = ? WHERE id_proveedor = ?");
        if (!$upd) { error_log("updateProveedorDescripcionByUsuarioId update prepare failed: " . $this->conn->error); return false; }
        $upd->bind_param('si', $descripcion, $id_proveedor);
        $ok = $upd->execute();
        if (!$ok) error_log("updateProveedorDescripcionByUsuarioId execute failed: " . $upd->error);
        $upd->close();
        return (bool)$ok;
    }

    // Resto de métodos existentes (updateClienteDescripcion etc.) sin cambios...
    public function updateClienteDescripcion(int $id_usuario, string $descripcion): bool {
        if (!$this->hasColumn('cliente', 'descripcion')) {
            $this->conn->query("ALTER TABLE cliente ADD COLUMN descripcion TEXT NULL");
        }

        $check = $this->conn->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ?");
        if (!$check) { error_log("check select prepare failed: " . $this->conn->error); return false; }
        $check->bind_param('i', $id_usuario);
        $check->execute();
        $res = $check->get_result();
        $exists = $res && $res->num_rows > 0;
        $check->close();

        if ($exists) {
            $stmt = $this->conn->prepare("UPDATE cliente SET descripcion = ? WHERE id_usuario = ?");
            if (!$stmt) { error_log("update descripcion prepare failed: " . $this->conn->error); return false; }
            $stmt->bind_param('si', $descripcion, $id_usuario);
        } else {
            $stmt = $this->conn->prepare("INSERT INTO cliente (id_usuario, descripcion) VALUES (?, ?)");
            if (!$stmt) { error_log("insert descripcion prepare failed: " . $this->conn->error); return false; }
            $stmt->bind_param('is', $id_usuario, $descripcion);
        }
        $ok = $stmt->execute();
        if (!$ok) error_log("update/insert descripcion execute failed: " . $stmt->error);
        $stmt->close();
        return (bool)$ok;
    }
}