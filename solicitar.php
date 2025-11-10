<?php
// public/solicitar.php (modificado para requerir id_proveedor y permitir id_servicio opcional)
session_start();
require_once __DIR__ . '/../src/Database.php';

// Verificar sesión y rol
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? '') !== 'cliente') {
    http_response_code(403);
    echo "Acceso denegado. Solo clientes pueden solicitar servicios.";
    exit;
}

$db = Database::getInstance();
$conn = $db->getConnection();

$id_usuario = (int) $_SESSION['id_usuario'];

// Obtener id_cliente correspondiente al usuario
$stmt = $conn->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ?");
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $id_cliente = (int) $row['id_cliente'];
} else {
    http_response_code(400);
    echo "No se encontró cliente asociado al usuario.";
    exit;
}

// Obtener datos del formulario (id_proveedor obligatorio, id_servicio opcional)
$id_proveedor = isset($_POST['id_proveedor']) ? (int)$_POST['id_proveedor'] : 0;
$id_servicio  = isset($_POST['id_servicio']) && $_POST['id_servicio'] !== '' ? (int)$_POST['id_servicio'] : null;
$comentario   = trim($_POST['comentario'] ?? '');
$precioF      = 0.0;

if ($id_proveedor <= 0) {
    http_response_code(400);
    echo "Datos inválidos: id_proveedor requerido.";
    exit;
}

// Validar que el proveedor exista (opcional pero recomendado)
$chk = $conn->prepare("SELECT 1 FROM proveedor WHERE id_proveedor = ? LIMIT 1");
$chk->bind_param('i', $id_proveedor);
$chk->execute();
$cres = $chk->get_result();
$existsProv = $cres && $cres->num_rows > 0;
$chk->close();

if (!$existsProv) {
    http_response_code(400);
    echo "Proveedor no encontrado.";
    exit;
}

// Insertar la reserva: id_servicio puede ser NULL
if ($id_servicio === null) {
    $stmtIns = $conn->prepare("
        INSERT INTO reserva (id_cliente, id_servicio, id_proveedor, comentario, precioF, fecha_creacion)
        VALUES (?, NULL, ?, ?, ?, NOW())
    ");
    if (!$stmtIns) {
        http_response_code(500);
        echo "Error DB: " . $conn->error;
        exit;
    }
    $stmtIns->bind_param("iisd", $id_cliente, $id_proveedor, $comentario, $precioF);
} else {
    $stmtIns = $conn->prepare("
        INSERT INTO reserva (id_cliente, id_servicio, id_proveedor, comentario, precioF, fecha_creacion)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    if (!$stmtIns) {
        http_response_code(500);
        echo "Error DB: " . $conn->error;
        exit;
    }
    $stmtIns->bind_param("iiisd", $id_cliente, $id_servicio, $id_proveedor, $comentario, $precioF);
}

if ($stmtIns->execute()) {
    // Respuesta simple (la UI puede depender de texto o JSON; actualmente el frontend espera texto)
    echo "Solicitud enviada correctamente";
} else {
    http_response_code(500);
    echo "Error al enviar la solicitud: " . $stmtIns->error;
}

$stmtIns->close();
$conn->close();
?>