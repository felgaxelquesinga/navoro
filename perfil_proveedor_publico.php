<?php
// public/perfil_proveedor_publico.php
// Vista pública (solo lectura) del perfil de un proveedor.
// No permite editar nada; muestra información, lista de servicios y estadísticas.

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ServicioRepository.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

$id_proveedor = isset($_GET['id_proveedor']) ? (int)$_GET['id_proveedor'] : 0;
if ($id_proveedor <= 0) {
    header('Location: servicios.php');
    exit;
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Obtener datos del proveedor y usuario asociado
    $stmt = $conn->prepare("
        SELECT p.id_proveedor, p.descripcion_perfil, p.calificacion,
               u.id_usuario, u.nombre, u.apellido, u.email, u.telefono, (u.foto IS NOT NULL) AS has_foto
        FROM proveedor p
        LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
        WHERE p.id_proveedor = ? LIMIT 1
    ");
    $stmt->bind_param('i', $id_proveedor);
    $stmt->execute();
    $provRow = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();

    if (!$provRow) {
        // proveedor no encontrado
        header('Location: servicios.php');
        exit;
    }

    // Construir $perfil esperado por la plantilla
    $perfil = [
        'id_proveedor' => (int)$provRow['id_proveedor'],
        'id_usuario' => isset($provRow['id_usuario']) ? (int)$provRow['id_usuario'] : null,
        'nombre' => $provRow['nombre'] ?? '',
        'apellido' => $provRow['apellido'] ?? '',
        'email' => $provRow['email'] ?? '',
        'telefono' => $provRow['telefono'] ?? '',
        'descripcion_perfil' => $provRow['descripcion_perfil'] ?? '',
        'has_foto' => isset($provRow['has_foto']) && ((int)$provRow['has_foto'] === 1),
    ];

    // Foto pública (si el usuario tiene foto en DB, se sirve desde usuario_foto.php)
    if (!empty($perfil['id_usuario']) && $perfil['has_foto']) {
        $perfil['foto'] = 'usuario_foto.php?id_usuario=' . (int)$perfil['id_usuario'];
    } else {
        $perfil['foto'] = 'imgs/avatar-default.png';
    }

    // Obtener servicios publicados por el proveedor (uso ServicioRepository)
    $servRepo = new ServicioRepository($db);
    $servicios = [];
    if (method_exists($servRepo, 'obtenerServiciosPorProveedor')) {
        $res = $servRepo->obtenerServiciosPorProveedor($id_proveedor, 999, 0);
        if ($res && $res->num_rows > 0) {
            while ($r = $res->fetch_assoc()) {
                $r['imagen'] = 'servicio_imagen.php?id_servicio=' . (int)$r['id_servicio'];
                $servicios[] = $r;
            }
        }
    }

    // Estadísticas del proveedor
    $statsRepo = new ProveedorEstadisticasRepository($db);
    $estadisticas = $statsRepo->getEstadisticas($id_proveedor);

} catch (Throwable $e) {
    error_log("perfil_proveedor_publico error: " . $e->getMessage());
    // en caso de error redirigimos de vuelta
    header('Location: servicios.php');
    exit;
}

// incluir plantilla de solo lectura
include __DIR__ . '/perfil_proveedor_publico.html';