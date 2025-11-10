<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ServicioRepository.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

$db = Database::getInstance();
$servRepo = new ServicioRepository($db);

$id_servicio = (int)($_GET['id_servicio'] ?? 0);
$servicio = $servRepo->obtenerServicioPorId($id_servicio);

if (!$servicio) {
    exit('Servicio no encontrado');
}

// POST: actualizar servicio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = isset($_POST['precio']) && $_POST['precio'] !== '' ? floatval($_POST['precio']) : null;

    $imagenData = null;
    $imagenMime = null;

    // Si el servicio ya tiene imagen (imagen_mime o imagen no nulo), NO permitimos cambiarla.
    $tieneImagenExistente = !empty($servicio['imagen_mime']);

    if (!empty($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
        if ($tieneImagenExistente) {
            // Guardar aviso en sesión para mostrar en la UI
            $_SESSION['servicio_error'] = 'No puedes cambiar la imagen del servicio una vez subida.';
        } else {
            $file = $_FILES['archivo'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowed = ['image/jpeg','image/png','image/webp'];
            if (in_array($mime, $allowed, true)) {
                $imagenData = file_get_contents($file['tmp_name']);
                $imagenMime = $mime;
            } else {
                error_log("editar_servicio.php: tipo de archivo no permitido: " . $mime);
                $_SESSION['servicio_error'] = 'Tipo de archivo no permitido para la imagen.';
            }
        }
    }

    // actualizar en BD (imagenData/nulo se maneja internamente)
    $servRepo->actualizarServicio($id_servicio, $titulo, $descripcion, $precio, $imagenData, $imagenMime);

    // Refrescar variables de servicio para la vista y redirigir
    // Para evitar repost, redirigimos de vuelta.
    echo "<script>window.location.href='perfil_proveedor.php';</script>";
    exit;
}

// Renderizamos la vista
include __DIR__ . '/editar_servicio.html';