<?php
// public/perfil_cliente_publico.php
// Vista pública (solo lectura) del perfil de un cliente (incluye valoraciones enviadas por ese cliente).

require_once __DIR__ . '/../src/Database.php';

$id_cliente = isset($_GET['id_cliente']) ? (int)$_GET['id_cliente'] : 0;
if ($id_cliente <= 0) {
    header('Location: servicios.php');
    exit;
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Obtener cliente + usuario asociado
    $stmt = $conn->prepare("
        SELECT c.id_cliente, c.descripcion AS descripcion_cliente, u.id_usuario, u.nombre, u.apellido, u.email, u.telefono, (u.foto IS NOT NULL) AS has_foto
        FROM cliente c
        JOIN usuario u ON c.id_usuario = u.id_usuario
        WHERE c.id_cliente = ? LIMIT 1
    ");
    if (!$stmt) {
        header('Location: servicios.php');
        exit;
    }
    $stmt->bind_param('i', $id_cliente);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if (!$row) {
        header('Location: servicios.php');
        exit;
    }

    $perfil = [
        'id_cliente' => (int)$row['id_cliente'],
        'id_usuario' => isset($row['id_usuario']) ? (int)$row['id_usuario'] : null,
        'nombre' => $row['nombre'] ?? '',
        'apellido' => $row['apellido'] ?? '',
        'email' => $row['email'] ?? '',
        'telefono' => $row['telefono'] ?? '',
        'descripcion' => $row['descripcion_cliente'] ?? '',
        'has_foto' => isset($row['has_foto']) && ((int)$row['has_foto'] === 1),
    ];

    // Foto pública (si existe)
    if (!empty($perfil['id_usuario']) && $perfil['has_foto']) {
        $perfil['foto'] = 'usuario_foto.php?id_usuario=' . (int)$perfil['id_usuario'];
    } else {
        $perfil['foto'] = 'imgs/avatar-default.png';
    }

    // Cargar valoraciones (reseñas) que este cliente envió a proveedores
    $resenas = [];
    $sql = "
        SELECT
            r.id_resena,
            r.calificacion,
            r.comentario,
            r.id_servicio,
            s.titulo AS servicio_titulo,
            p.id_proveedor,
            CONCAT_WS(' ', up.nombre, up.apellido) AS proveedor_nombre
        FROM resena r
        LEFT JOIN servicio s ON r.id_servicio = s.id_servicio
        LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor
        LEFT JOIN usuario up ON p.id_usuario = up.id_usuario
        WHERE r.id_cliente = ?
        ORDER BY r.id_resena DESC
    ";
    $stmt2 = $conn->prepare($sql);
    if ($stmt2) {
        $stmt2->bind_param('i', $id_cliente);
        $stmt2->execute();
        $result = $stmt2->get_result();
        while ($r = $result->fetch_assoc()) {
            // Normalizar título/ proveedor display
            if (!empty($r['servicio_titulo'])) {
                $titulo = $r['servicio_titulo'];
            } elseif ($r['id_servicio'] === null) {
                $titulo = 'Servicio eliminado';
            } else {
                $titulo = '—';
            }

            if (!empty($r['proveedor_nombre'])) {
                $provNombre = $r['proveedor_nombre'];
            } elseif ($r['id_proveedor'] === null) {
                $provNombre = 'Proveedor eliminado';
            } else {
                $provNombre = '—';
            }

            $resenas[] = [
                'id_resena' => (int)$r['id_resena'],
                'calificacion' => (int)($r['calificacion'] ?? 0),
                'comentario' => $r['comentario'] ?? '',
                'id_servicio' => isset($r['id_servicio']) ? $r['id_servicio'] : null,
                'servicio_titulo' => $titulo,
                'id_proveedor' => isset($r['id_proveedor']) ? (int)$r['id_proveedor'] : null,
                'proveedor_nombre' => $provNombre,
            ];
        }
        $stmt2->close();
    }

} catch (Throwable $e) {
    error_log("perfil_cliente_publico error: " . $e->getMessage());
    header('Location: servicios.php');
    exit;
}

// Incluir plantilla pública (solo lectura)
include __DIR__ . '/perfil_cliente_publico.html';