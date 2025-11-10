<?php
// public/usuario_foto.php
// Devuelve la foto (blob) asociada a un usuario.
// Uso: usuario_foto.php?id_usuario=12
require_once __DIR__ . '/../src/Database.php';

$id = isset($_GET['id_usuario']) ? (int)$_GET['id_usuario'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid id');
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("SELECT foto, foto_mime FROM usuario WHERE id_usuario = ? LIMIT 1");
    if (!$stmt) {
        http_response_code(500);
        exit;
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($row && $row['foto'] !== null) {
        $mime = $row['foto_mime'] ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        echo $row['foto'];
        exit;
    } else {
        $default = __DIR__ . '/imgs/avatar-default.png';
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
    error_log("usuario_foto.php error: " . $e->getMessage());
    http_response_code(500);
    exit;
}