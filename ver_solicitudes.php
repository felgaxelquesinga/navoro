<?php
require_once __DIR__ . '/../src/Database.php';

header('Content-Type: application/json');

$db = Database::getInstance();
$conn = $db->getConnection();

// Evitar mostrar JSON crudo si se abre directamente sin id_servicio
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['id_servicio'])) {
    echo json_encode(['error' => 'Llamar con id_servicio, ejemplo: ver_solicitudes.php?id_servicio=12']);
    exit;
}

// Helper: determina la ruta pública de la foto en filesystem (fallback)
function fotoDesdeUploads(int $id_usuario): string {
    $uploadsDir = __DIR__ . '/uploads/';
    $publicPrefix = 'uploads/';
    $exts = ['jpg','jpeg','png','webp'];
    // buscar user_{id}
    foreach ($exts as $e) {
        $f = $uploadsDir . 'user_' . $id_usuario . '.' . $e;
        if (file_exists($f)) {
            return $publicPrefix . 'user_' . $id_usuario . '.' . $e;
        }
    }
    // buscar provider_{id}
    foreach ($exts as $e) {
        $f = $uploadsDir . 'provider_' . $id_usuario . '.' . $e;
        if (file_exists($f)) {
            return $publicPrefix . 'provider_' . $id_usuario . '.' . $e;
        }
    }
    // fallback público
    return 'imgs/default-user.jpg';
}

// Manejar GET - Obtener solicitudes
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id_servicio = isset($_GET['id_servicio']) ? (int)$_GET['id_servicio'] : 0;

    // Nota: excluimos reservas completadas (completado = 1) para que no aparezcan en la lista.
    $query = "SELECT r.*, u.nombre as cliente_nombre, u.apellido as cliente_apellido, 
              u.email as cliente_email, u.id_usuario, (u.foto IS NOT NULL) AS has_foto
              FROM reserva r 
              INNER JOIN cliente c ON r.id_cliente = c.id_cliente
              INNER JOIN usuario u ON c.id_usuario = u.id_usuario 
              WHERE r.id_servicio = ? AND COALESCE(r.completado,0) = 0
              ORDER BY r.fecha_creacion DESC";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        echo json_encode(['error' => 'Error DB: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param("i", $id_servicio);
    $stmt->execute();

    $result = $stmt->get_result();
    $reservas = $result->fetch_all(MYSQLI_ASSOC);

    // Para cada reserva, priorizar foto desde BD (usuario_foto.php) si existe, si no fallback a uploads
    foreach ($reservas as &$reserva) {
        $userId = isset($reserva['id_usuario']) ? (int)$reserva['id_usuario'] : 0;
        $hasFoto = isset($reserva['has_foto']) && ((int)$reserva['has_foto'] === 1);
        if ($userId && $hasFoto) {
            $reserva['foto'] = 'usuario_foto.php?id_usuario=' . $userId;
        } elseif ($userId) {
            $reserva['foto'] = fotoDesdeUploads($userId);
        } else {
            $reserva['foto'] = 'imgs/default-user.jpg';
        }
        if (isset($reserva['precioF'])) unset($reserva['precioF']);
        // limpiar campo auxiliar
        if (isset($reserva['has_foto'])) unset($reserva['has_foto']);
    }
    unset($reserva);

    echo json_encode($reservas);
    exit;
}

// Manejar POST - Actualizar estado (aceptar/rechazar) y, si se acepta, crear una conversación y devolver redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reserva_id = isset($_POST['reserva_id']) ? (int)$_POST['reserva_id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($reserva_id && $action) {
        $estado = ($action === 'aceptar') ? 'aceptada' : 'rechazada';

        $stmt = $conn->prepare("UPDATE reserva SET estado = ? WHERE id_reserva = ?");
        $stmt->bind_param("si", $estado, $reserva_id);

        $success = $stmt->execute();
        if (!$success) {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
            exit;
        }

        // Si se aceptó, creamos (si no existe) una conversación vinculada y devolvemos redirect
        if ($action === 'aceptar') {
            $q = "SELECT id_cliente, id_proveedor, id_servicio FROM reserva WHERE id_reserva = ? LIMIT 1";
            $s = $conn->prepare($q);
            $s->bind_param("i", $reserva_id);
            $s->execute();
            $r = $s->get_result()->fetch_assoc() ?: null;
            $s->close();

            if ($r) {
                $id_cliente = (int)$r['id_cliente'];
                $id_proveedor = (int)$r['id_proveedor'];
                $id_servicio = (int)$r['id_servicio'];

                $s2 = $conn->prepare("SELECT id_conversacion FROM conversacion WHERE id_reserva = ? LIMIT 1");
                $s2->bind_param("i", $reserva_id);
                $s2->execute();
                $res2 = $s2->get_result();
                $existConv = $res2 && $res2->num_rows > 0 ? (int)$res2->fetch_assoc()['id_conversacion'] : null;
                $s2->close();

                if (!$existConv) {
                    $ins = $conn->prepare("INSERT INTO conversacion (id_cliente, id_proveedor, id_servicio, id_reserva, estado, fecha_creacion) VALUES (?, ?, ?, ?, 'activa', NOW())");
                    $ins->bind_param("iiii", $id_cliente, $id_proveedor, $id_servicio, $reserva_id);
                    if ($ins->execute()) {
                        $convId = (int)$conn->insert_id;
                        $ins->close();
                        echo json_encode(['success' => true, 'redirect' => "mensajes.html?conversacion_id={$convId}"]);
                        exit;
                    } else {
                        $ins->close();
                        echo json_encode(['success' => true, 'redirect' => null, 'warning' => 'No se pudo crear conversación automáticamente.']);
                        exit;
                    }
                } else {
                    echo json_encode(['success' => true, 'redirect' => "mensajes.html?conversacion_id={$existConv}"]);
                    exit;
                }
            } else {
                echo json_encode(['success' => true, 'redirect' => null, 'warning' => 'Reserva no encontrada después de aceptar.']);
                exit;
            }
        }

        echo json_encode(['success' => (bool)$success]);
        exit;
    }
}

echo json_encode(['error' => 'Solicitud inválida']);