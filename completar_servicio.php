<?php
// completar_servicio.php - Endpoint para marcar un servicio como completado
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

session_start();

header('Content-Type: application/json');

// Verificar que haya un usuario logueado (preferimos id_proveedor en sesión)
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Acceso no autorizado (no autenticado)']);
    exit;
}

// Intentar resolver id_proveedor: priorizar sesión, si no existe intentar buscarlo desde id_usuario
$id_proveedor_sesion = isset($_SESSION['id_proveedor']) ? (int)$_SESSION['id_proveedor'] : null;
$id_usuario = (int)$_SESSION['id_usuario'];

$db = Database::getInstance();
$conn = $db->getConnection();

if (!$id_proveedor_sesion) {
    $stmtProv = $conn->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ? LIMIT 1");
    if ($stmtProv) {
        $stmtProv->bind_param('i', $id_usuario);
        $stmtProv->execute();
        $resProv = $stmtProv->get_result();
        if ($resProv && $row = $resProv->fetch_assoc()) {
            $id_proveedor_sesion = (int)$row['id_proveedor'];
            $_SESSION['id_proveedor'] = $id_proveedor_sesion;
        }
        $stmtProv->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

// Validar parámetros
$id_reserva = filter_input(INPUT_POST, 'id_reserva', FILTER_VALIDATE_INT);
if (!$id_reserva) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID de reserva inválido']);
    exit;
}

$horas = filter_input(INPUT_POST, 'horas', FILTER_VALIDATE_FLOAT);
$horas = $horas !== false && $horas !== null ? (float)$horas : null;

if ($horas === null || $horas <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Debe indicar las horas trabajadas válidas']);
    exit;
}

if (!$id_proveedor_sesion) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No autorizado: usuario no es proveedor o no tiene id_proveedor en sesión']);
    exit;
}

try {
    $repo = new ProveedorEstadisticasRepository($db);

    // Obtener datos de la reserva y del servicio para calcular precio por hora
    $stmt = $conn->prepare("SELECT r.id_servicio, r.id_proveedor, s.precio as precio_por_hora FROM reserva r JOIN servicio s ON r.id_servicio = s.id_servicio WHERE r.id_reserva = ? LIMIT 1");
    $stmt->bind_param('i', $id_reserva);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Reserva no encontrada']);
        exit;
    }

    $id_proveedor_reserva = (int)$row['id_proveedor'];
    if ($id_proveedor_reserva !== $id_proveedor_sesion) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'No autorizado para completar esta reserva']);
        exit;
    }

    // Precio por hora en BD (puede ser NULL)
    $precioHoraDB = isset($row['precio_por_hora']) && $row['precio_por_hora'] !== null ? (float)$row['precio_por_hora'] : null;

    // Precio por hora enviado por el proveedor (opcional). Puede venir cuando servicio.precio es null.
    $precioEnviadoRaw = $_POST['precio_por_hora'] ?? null;
    $precioEnviado = null;
    if ($precioEnviadoRaw !== null && $precioEnviadoRaw !== '') {
        // aceptar coma o punto
        $precioEnviadoRaw = str_replace(',', '.', trim($precioEnviadoRaw));
        if (is_numeric($precioEnviadoRaw)) {
            $precioEnviado = (float)$precioEnviadoRaw;
        }
    }

    // Si no hay precio en DB, exigir precio enviado
    if ($precioHoraDB === null) {
        if ($precioEnviado === null || $precioEnviado <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'El servicio no tiene precio definido. Debe enviar un precio por hora válido.']);
            exit;
        }
        $precioHora = $precioEnviado;
    } else {
        // preferimos el precio de la BD; si por alguna razón se envió precio por hora, lo ignoramos (no actualizamos servicio)
        $precioHora = $precioHoraDB;
    }

    // Calcular precio final
    $precioF = round($precioHora * $horas, 2);

    // Actualizamos la reserva con precio final (completado)
    $ok = $repo->completarReserva($id_reserva, $id_proveedor_sesion, $precioF);

    if ($ok) {
        echo json_encode(['success' => true, 'message' => 'Servicio marcado como completado', 'precioF' => $precioF]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'No se pudo completar el servicio. Verifica que la reserva exista y no esté ya completada.'
        ]);
    }
} catch (Exception $e) {
    error_log("Error al completar servicio: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno del servidor']);
}