<?php
// Endpoint para que el proveedor marque un servicio como completado
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

session_start();

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado (no autenticado)']);
    exit;
}

$db = Database::getInstance();
$conn = $db->getConnection();

$id_usuario = (int)$_SESSION['id_usuario'];

// Intentar resolver id_proveedor desde sesión o desde id_usuario
$id_proveedor = isset($_SESSION['id_proveedor']) ? (int)$_SESSION['id_proveedor'] : null;
if (!$id_proveedor) {
    $stmt = $conn->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $id_proveedor = (int)$row['id_proveedor'];
            $_SESSION['id_proveedor'] = $id_proveedor;
        }
        $stmt->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Verificar parámetros
if (!isset($_POST['id_reserva']) || !is_numeric($_POST['id_reserva'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de reserva inválido']);
    exit;
}

$id_reserva = (int)$_POST['id_reserva'];

try {
    if (!$id_proveedor) {
        http_response_code(403);
        echo json_encode(['error' => 'No autorizado: usuario no es proveedor']);
        exit;
    }

    $statsRepo = new ProveedorEstadisticasRepository($db);

    $resultado = $statsRepo->marcarReservaCompletada($id_reserva, $id_proveedor);

    if ($resultado) {
        echo json_encode(['success' => true, 'message' => 'Servicio marcado como completado']);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'No se pudo marcar el servicio como completado']);
    }

} catch (Exception $e) {
    error_log("Error al marcar servicio como completado: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}