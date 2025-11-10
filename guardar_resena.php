<?php
// public/guardar_resena.php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$id_servicio = filter_input(INPUT_POST, 'id_servicio', FILTER_VALIDATE_INT);
$calificacion = filter_input(INPUT_POST, 'calificacion', FILTER_VALIDATE_INT);
$comentario = trim($_POST['comentario'] ?? '');

if (!$id_servicio || !$calificacion || $calificacion < 1 || $calificacion > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parámetros inválidos']);
    exit;
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Obtener id_cliente a partir del id_usuario de sesión
    $stmt2 = $conn->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ? LIMIT 1");
    $stmt2->bind_param('i', $_SESSION['id_usuario']);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    $row2 = $res2 ? $res2->fetch_assoc() : null;
    $stmt2->close();
    if (!$row2) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cliente no encontrado']);
        exit;
    }
    $id_cliente = (int)$row2['id_cliente'];

    // Resolver id_proveedor y snapshots a partir del servicio
    $stmtP = $conn->prepare("SELECT s.id_proveedor, s.titulo AS servicio_titulo, CONCAT_WS(' ', u.nombre, u.apellido) AS proveedor_nombre FROM servicio s LEFT JOIN proveedor p ON s.id_proveedor = p.id_proveedor LEFT JOIN usuario u ON p.id_usuario = u.id_usuario WHERE s.id_servicio = ? LIMIT 1");
    $stmtP->bind_param('i', $id_servicio);
    $stmtP->execute();
    $rprov = $stmtP->get_result()->fetch_assoc() ?: null;
    $stmtP->close();

    $id_proveedor = $rprov['id_proveedor'] ?? null;
    $proveedor_nombre_snapshot = $rprov['proveedor_nombre'] ?? null;
    $servicio_titulo_snapshot = $rprov['servicio_titulo'] ?? null;

    // Detectar esquema: ¿la tabla resena tiene columna id_proveedor?
    $has_id_proveedor = false;
    $has_servicio_titulo_snapshot = false;
    $has_id_servicio = false;
    $colStmt = $conn->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resena' AND COLUMN_NAME IN ('id_proveedor','servicio_titulo_snapshot','id_servicio')");
    if ($colStmt) {
        $colStmt->execute();
        $resCols = $colStmt->get_result();
        while ($col = $resCols->fetch_assoc()) {
            if ($col['COLUMN_NAME'] === 'id_proveedor') $has_id_proveedor = true;
            if ($col['COLUMN_NAME'] === 'servicio_titulo_snapshot') $has_servicio_titulo_snapshot = true;
            if ($col['COLUMN_NAME'] === 'id_servicio') $has_id_servicio = true;
        }
        $colStmt->close();
    }

    // Verificar duplicado según esquema:
    if ($has_id_proveedor && $id_proveedor) {
        $check = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND id_proveedor = ? LIMIT 1");
        $check->bind_param('ii', $id_cliente, $id_proveedor);
    } elseif ($has_id_servicio) {
        $check = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND id_servicio = ? LIMIT 1");
        $check->bind_param('ii', $id_cliente, $id_servicio);
    } elseif ($has_servicio_titulo_snapshot && $servicio_titulo_snapshot) {
        $check = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND servicio_titulo_snapshot = ? LIMIT 1");
        $check->bind_param('is', $id_cliente, $servicio_titulo_snapshot);
    } else {
        $check = null;
    }

    if ($check) {
        $check->execute();
        $cres = $check->get_result();
        if ($cres && $cres->num_rows > 0) {
            $check->close();
            http_response_code(409);
            echo json_encode(['success' => false, 'error' => 'Ya enviaste una reseña para este proveedor/servicio']);
            exit;
        }
        $check->close();
    }

    // Preparar inserción flexible según esquema
    if ($has_id_proveedor) {
        // Insert con id_proveedor y snapshots
        $sql = "INSERT INTO resena (id_cliente, id_proveedor, calificacion, comentario";
        if ($has_servicio_titulo_snapshot) $sql .= ", servicio_titulo_snapshot";
        $sql .= ", proveedor_nombre, creado_en) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Prepare failed: ' . $conn->error);
        $servicioTituloVal = $has_servicio_titulo_snapshot ? $servicio_titulo_snapshot : null;
        // bind types: id_cliente (i), id_proveedor (i), calificacion (i), comentario (s), servicio_titulo_snapshot (s), proveedor_nombre (s)
        if ($has_servicio_titulo_snapshot) {
            $stmt->bind_param('iiiss', $id_cliente, $id_proveedor, $calificacion, $comentario, $servicioTituloVal);
            // we inserted proveedor_nombre as the 5th positional above: to keep ordering consistent, we'll updateProveedorNombre later if needed
        } else {
            // query as built: last placeholder corresponds to proveedor_nombre
            // but since we didn't include servicio_titulo_snapshot, we need to bind 5 params: i i i s s
            $stmt = $conn->prepare("INSERT INTO resena (id_cliente, id_proveedor, calificacion, comentario, proveedor_nombre, creado_en) VALUES (?, ?, ?, ?, ?, NOW())");
            if (!$stmt) throw new RuntimeException('Prepare failed: ' . $conn->error);
            $stmt->bind_param('iiiss', $id_cliente, $id_proveedor, $calificacion, $comentario, $proveedor_nombre_snapshot);
        }
        // Execute safe insert
        $ok = $stmt->execute();
        $stmt->close();
    } elseif ($has_id_servicio) {
        // esquema antiguo: insertar id_servicio
        $stmt = $conn->prepare("INSERT INTO resena (id_cliente, id_servicio, calificacion, comentario) VALUES (?, ?, ?, ?)");
        if (!$stmt) throw new RuntimeException('Error preparing statement: ' . $conn->error);
        $stmt->bind_param('iiis', $id_cliente, $id_servicio, $calificacion, $comentario);
        $ok = $stmt->execute();
        $stmt->close();
    } else {
        // fallback: tabla no tiene id_proveedor ni id_servicio -> intentar insertar con snapshots si existe columna proveedor_nombre/servicio_titulo_snapshot
        $cols = "id_cliente, calificacion, comentario";
        $vals = "?, ?, ?";
        $types = "iis";
        $params = [$id_cliente, $calificacion, $comentario];
        if ($has_servicio_titulo_snapshot) {
            $cols .= ", servicio_titulo_snapshot";
            $vals .= ", ?";
            $types .= "s";
            $params[] = $servicio_titulo_snapshot;
        }
        // proveedor_nombre column may or may not exist; we try to add if exists
        $has_proveedor_nombre = false;
        $stmtCheck = $conn->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='resena' AND COLUMN_NAME='proveedor_nombre'");
        if ($stmtCheck) {
            $stmtCheck->execute();
            $resC = $stmtCheck->get_result();
            if ($resC && $resC->num_rows > 0) $has_proveedor_nombre = true;
            $stmtCheck->close();
        }
        if ($has_proveedor_nombre) {
            $cols .= ", proveedor_nombre";
            $vals .= ", ?";
            $types .= "s";
            $params[] = $proveedor_nombre_snapshot;
        }
        $sql = "INSERT INTO resena ({$cols}) VALUES ({$vals})";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new RuntimeException('Prepare failed: ' . $conn->error);
        // bind dynamically
        $refs = [];
        $refs[] = &$types;
        foreach ($params as $i => $v) {
            $refs[] = &$params[$i];
        }
        // But mysqli::bind_param requires types string and variables directly; use call_user_func_array
        array_shift($refs); // we'll prepare bind using a different approach
        // Build call
        $bind_names = [];
        $bind_names[] = $types;
        foreach ($params as $i => $v) {
            $bind_names[] = &$params[$i];
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
        $ok = $stmt->execute();
        $stmt->close();
    }

    if (empty($ok)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'No se pudo guardar la reseña']);
        exit;
    }

    // Recalcular promedio y actualizar proveedor.calificacion si procede
    $provRepo = new ProveedorEstadisticasRepository($db);
    $prom = null;
    if ($id_proveedor) {
        $prom = $provRepo->calcularCalificacionPromedio((int)$id_proveedor);
        if ($prom !== null) {
            $upd = $conn->prepare("UPDATE proveedor SET calificacion = ? WHERE id_proveedor = ?");
            if ($upd) {
                $upd->bind_param('di', $prom, $id_proveedor);
                $upd->execute();
                $upd->close();
            } else {
                error_log("guardar_resena.php: fallo al preparar update proveedor: " . $conn->error);
            }
        }
    }

    echo json_encode(['success' => true, 'promedio' => $prom]);
} catch (Throwable $e) {
    error_log('guardar_resena error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error interno']);
}