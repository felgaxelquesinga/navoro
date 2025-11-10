<?php
// public/perfil_cliente.php (simplificado: no busca snapshots, usa LEFT JOIN y evita referencias a columnas inexistentes)
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PerfilRepository.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

$db = Database::getInstance();
$repo = new PerfilRepository($db);
$id_usuario = (int) $_SESSION['id_usuario'];

// POST: editar nombre/apellido/descripcion and upload photo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    $currentPerfil = $repo->getClienteByUsuarioId($id_usuario);
    $alreadyHasFoto = !empty($currentPerfil['has_foto']);

    if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        if ($alreadyHasFoto) {
            $_SESSION['perfil_error'] = 'No puedes cambiar la foto una vez subida.';
        } else {
            $file = $_FILES['foto'];
            $tmp = $file['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);
            $allowed = ['image/jpeg','image/png','image/webp'];
            if (!in_array($mime, $allowed, true)) {
                $_SESSION['perfil_error'] = 'Tipo de archivo no permitido.';
            } else {
                $data = file_get_contents($tmp);
                try {
                    $ok = $repo->updateUsuarioFoto($id_usuario, $data, $mime);
                    if (!$ok) $_SESSION['perfil_error'] = 'No se pudo guardar la foto.';
                } catch (Throwable $e) {
                    error_log("perfil_cliente.php updateUsuarioFoto error: " . $e->getMessage());
                    $_SESSION['perfil_error'] = 'Error al guardar la foto.';
                }
            }
        }
    }

    if ($nombre !== '' || $apellido !== '') {
        $currentNombre = $_SESSION['nombre'] ?? '';
        $newNombre = $nombre !== '' ? $nombre : $currentNombre;
        $newApellido = $apellido !== '' ? $apellido : '';
        $repo->updateUsuarioNombreApellido($id_usuario, $newNombre, $newApellido);
        $_SESSION['nombre'] = $newNombre;
    }

    if ($descripcion !== '') {
        $repo->updateClienteDescripcion($id_usuario, $descripcion);
    }

    echo "<script>window.location.href='perfil_cliente.php';</script>";
    exit;
}

// GET: obtener datos del perfil
$perfil = $repo->getClienteByUsuarioId($id_usuario);
$perfil['foto'] = 'usuario_foto.php?id_usuario=' . $id_usuario;

// Cargar reseñas: versión simple y robusta (NO usa snapshots)
$resenas = [];
$id_cliente = $perfil['id_cliente'] ?? null;
if ($id_cliente) {
    $conn = $db->getConnection();

    // Consulta: LEFT JOIN con servicio -> proveedor -> usuario.
    // Si id_servicio es NULL, la fila de resena seguirá apareciendo y los campos de servicio/proveedor serán NULL.
    $sql = "
        SELECT
            r.id_resena,
            r.calificacion,
            r.comentario,
            r.id_servicio,
            s.titulo AS servicio_titulo,
            p.id_proveedor,
            u.nombre AS proveedor_nombre,
            u.apellido AS proveedor_apellido,
            r.id_cliente
        FROM resena r
        LEFT JOIN servicio s ON r.id_servicio = s.id_servicio
        LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor
        LEFT JOIN usuario u ON p.id_usuario = u.id_usuario
        WHERE r.id_cliente = ?
        ORDER BY r.id_resena DESC
    ";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('i', $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // Determinar título del servicio: si no existe, marcar como "Servicio eliminado" o '—'
            if (!empty($row['servicio_titulo'])) {
                $servicioTitulo = $row['servicio_titulo'];
            } elseif ($row['id_servicio'] === null) {
                // si id_servicio es NULL (servicio eliminado o la reseña no referenciaba uno)
                $servicioTitulo = 'Servicio eliminado';
            } else {
                $servicioTitulo = '—';
            }

            // Determinar nombre del proveedor: preferir usuario, si no disponible mostrar 'Proveedor eliminado' o '—'
            if (!empty($row['proveedor_nombre']) || !empty($row['proveedor_apellido'])) {
                $provNombre = trim(($row['proveedor_nombre'] ?? '') . ' ' . ($row['proveedor_apellido'] ?? ''));
            } elseif ($row['id_proveedor'] === null) {
                $provNombre = 'Proveedor eliminado';
            } else {
                $provNombre = '—';
            }

            $resenas[] = [
                'id_resena' => (int)$row['id_resena'],
                'calificacion' => (int)($row['calificacion'] ?? 0),
                'comentario' => $row['comentario'] ?? '',
                'id_servicio' => isset($row['id_servicio']) ? $row['id_servicio'] : null,
                'servicio_titulo' => $servicioTitulo,
                'id_proveedor' => isset($row['id_proveedor']) ? (int)$row['id_proveedor'] : null,
                'proveedor_nombre' => $provNombre,
            ];
        }
        $stmt->close();
    } else {
        error_log("perfil_cliente.php: fallo prepare reseñas: " . $conn->error);
    }
}

// Incluir la plantilla que muestra $perfil y $resenas
include __DIR__ . '/perfil_cliente.html';