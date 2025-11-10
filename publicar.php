<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ServiceRepository.php';

$db = Database::getInstance();
$serviceRepo = new ServiceRepository($db);

// Verificar sesión y rol
$id_usuario = $_SESSION['id_usuario'] ?? null;
$rol = $_SESSION['rol'] ?? null;

if (!$id_usuario || $rol !== 'proveedor') {
    echo "ERROR: Solo los proveedores pueden publicar un servicio.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $zona = !empty($_POST['zona']) ? trim($_POST['zona']) : null;
    $precio = isset($_POST['precio']) && $_POST['precio'] !== '' ? floatval($_POST['precio']) : null;
    $descripcion = trim($_POST['descripcion'] ?? '');
    $horaInicio = $_POST['horainicio'] ?? '08:00';
    $horaFinal = $_POST['horafinal'] ?? '18:00';
    $departamento = trim($_POST['departamento'] ?? '');

    // Obtener id_proveedor real
    $stmt = $db->getConnection()->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ?");
    if (!$stmt) { echo "ERROR DB"; exit; }
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $id_proveedor_real = $row['id_proveedor'] ?? null;
    $stmt->close();

    if (!$id_proveedor_real) {
        die("ERROR: Este usuario no está registrado como proveedor.");
    }

    // Leer archivo como binario (si existe)
    $fileData = null;
    $fileMime = null;
    if (!empty($_FILES['archivo']) && is_uploaded_file($_FILES['archivo']['tmp_name'])) {
        $file = $_FILES['archivo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            error_log("publicar.php: upload error code " . $file['error']);
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $map = ['image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
            if (!isset($map[$mime])) {
                echo "ERROR: Solo se permiten JPG, PNG, WEBP o PDF.";
                exit;
            }
            $fileData = file_get_contents($file['tmp_name']);
            $fileMime = $mime;
        }
    }

    // Verificar duplicado
    if ($serviceRepo->findByTituloAndProveedor($titulo, $id_proveedor_real)) {
        echo "ERROR: Ya publicaste un servicio con este título.";
        exit;
    }

    // Crear servicio (imagen como blob)
    try {
        $idServicio = $serviceRepo->create(
            (int)$id_proveedor_real,
            $categoria,
            $departamento,
            $titulo,
            $descripcion,
            $precio,
            $zona,
            $horaInicio,
            $horaFinal,
            $fileData,   // contenido binario o null
            $fileMime    // mime o null
        );

        header('Content-Type: text/plain; charset=utf-8');
        echo "OK: Servicio registrado correctamente";
        exit;
    } catch (\Exception $e) {
        error_log("publicar.php create failed: " . $e->getMessage());
        header('Content-Type: text/plain; charset=utf-8', true, 500);
        echo "ERROR: Error al publicar el servicio.";
        exit;
    }
}
?>