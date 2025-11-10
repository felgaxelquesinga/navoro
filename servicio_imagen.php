<?php
// public/servicio_imagen.php
// Devuelve la imagen (blob) asociada a un servicio.
// Uso: servicio_imagen.php?id_servicio=12
require_once __DIR__ . '/../src/Database.php';

$id = isset($_GET['id_servicio']) ? (int)$_GET['id_servicio'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid id');
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("SELECT imagen, imagen_mime FROM servicio WHERE id_servicio = ? LIMIT 1");
    if (!$stmt) {
        http_response_code(500);
        exit;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($row && $row['imagen'] !== null) {
        $mime = $row['imagen_mime'] ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        echo $row['imagen'];
        exit;
    } else {
        $default = __DIR__ . '/imgs/default-item.png';
        if (file_exists($default)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $default);
            finfo_close($finfo);
            header('Content-Type: ' . $mime);
            readfile($default);
            exit;
        } else {
            http_response_code(404);
            exit;
        }
    }
} catch (Throwable $e) {
    error_log("servicio_imagen.php error: " . $e->getMessage());
    http_response_code(500);
    exit;
}