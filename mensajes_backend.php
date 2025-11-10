<?php
// public/mensajes_backend.php
// Endpoint JSON compacto y robusto para mensajería:
// - op=list_conversations
// - op=get_messages (incluye meta.cliente_ha_reseñado)
// - op=mark_read
// - op=send_message
//
// Mantener simple y evitar duplicación. Usa ConversacionRepository y MensajeRepository.

session_start();
@ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

set_error_handler(function($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function($e){
    if (ob_get_length()) ob_end_clean();
    error_log("mensajes_backend uncaught: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Error interno del servidor']);
    exit;
});
register_shutdown_function(function(){
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (ob_get_length()) ob_end_clean();
        error_log("mensajes_backend fatal: " . json_encode($err));
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Error interno (fatal)']);
        exit;
    }
});

try {
    require_once __DIR__ . '/../src/Database.php';
    require_once __DIR__ . '/../src/ConversacionRepository.php';
    require_once __DIR__ . '/../src/MensajeRepository.php';

    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['id_usuario'])) {
        http_response_code(401);
        if (ob_get_length()) ob_end_clean();
        echo json_encode(['error' => 'No autenticado']);
        exit;
    }

    $db = Database::getInstance();
    $conn = $db->getConnection();
    $convRepo = new ConversacionRepository($db);
    $msgRepo  = new MensajeRepository($db);
    $usuarioId = (int) $_SESSION['id_usuario'];
    $op = $_REQUEST['op'] ?? '';

    // Helper: comprobar si una columna existe en la tabla 'resena'
    $resenaCols = [];
    $colStmt = $conn->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'resena' AND COLUMN_NAME IN ('id_proveedor','id_servicio','servicio_titulo_snapshot','proveedor_nombre')");
    if ($colStmt) {
        $colStmt->execute();
        $cres = $colStmt->get_result();
        while ($r = $cres->fetch_assoc()) $resenaCols[$r['COLUMN_NAME']] = true;
        $colStmt->close();
    }

    // Helper: determina si el cliente ya dejó reseña (intentar checks sencillos, con short-circuit)
    function clienteHaResenado(mysqli $conn, array $resenaCols, int $id_cliente, array $meta): bool {
        if (!$id_cliente) return false;
        // 1) por id_proveedor
        if (!empty($resenaCols['id_proveedor']) && !empty($meta['id_proveedor'])) {
            $s = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND id_proveedor = ? LIMIT 1");
            if ($s) { $s->bind_param('ii', $id_cliente, $meta['id_proveedor']); $s->execute(); $r = $s->get_result(); $found = ($r && $r->num_rows>0); $s->close(); if ($found) return true; }
        }
        // 2) por id_servicio
        if (!empty($resenaCols['id_servicio']) && !empty($meta['id_servicio'])) {
            $s = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND id_servicio = ? LIMIT 1");
            if ($s) { $s->bind_param('ii', $id_cliente, $meta['id_servicio']); $s->execute(); $r = $s->get_result(); $found = ($r && $r->num_rows>0); $s->close(); if ($found) return true; }
        }
        // 3) por servicio_titulo_snapshot (si existe columna y tenemos id_servicio -> get title)
        if (!empty($resenaCols['servicio_titulo_snapshot']) && !empty($meta['id_servicio'])) {
            $s1 = $conn->prepare("SELECT titulo FROM servicio WHERE id_servicio = ? LIMIT 1");
            if ($s1) {
                $s1->bind_param('i', $meta['id_servicio']);
                $s1->execute();
                $r1 = $s1->get_result();
                $row1 = $r1 ? $r1->fetch_assoc() : null;
                $s1->close();
                if ($row1 && !empty($row1['titulo'])) {
                    $title = $row1['titulo'];
                    $s2 = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND servicio_titulo_snapshot = ? LIMIT 1");
                    if ($s2) { $s2->bind_param('is', $id_cliente, $title); $s2->execute(); $r2 = $s2->get_result(); $found = ($r2 && $r2->num_rows>0); $s2->close(); if ($found) return true; }
                }
            }
        }
        // 4) por proveedor_nombre snapshot (best-effort)
        if (!empty($resenaCols['proveedor_nombre']) && !empty($meta['id_proveedor'])) {
            $s1 = $conn->prepare("SELECT CONCAT_WS(' ', u.nombre, u.apellido) AS proveedor_nombre FROM proveedor p JOIN usuario u ON p.id_usuario = u.id_usuario WHERE p.id_proveedor = ? LIMIT 1");
            if ($s1) {
                $s1->bind_param('i', $meta['id_proveedor']);
                $s1->execute();
                $r1 = $s1->get_result();
                $row1 = $r1 ? $r1->fetch_assoc() : null;
                $s1->close();
                if ($row1 && !empty($row1['proveedor_nombre'])) {
                    $pname = $row1['proveedor_nombre'];
                    $s2 = $conn->prepare("SELECT 1 FROM resena WHERE id_cliente = ? AND proveedor_nombre = ? LIMIT 1");
                    if ($s2) { $s2->bind_param('is', $id_cliente, $pname); $s2->execute(); $r2 = $s2->get_result(); $found = ($r2 && $r2->num_rows>0); $s2->close(); if ($found) return true; }
                }
            }
        }
        return false;
    }

    // -----------------------
    // list_conversations
    // -----------------------
    if ($op === 'list_conversations') {
        $lista = $convRepo->listByUsuario($usuarioId);
        $out = [];
        foreach ($lista as $c) {
            $convId = (int)($c['id_conversacion'] ?? 0);
            $isCliente = isset($c['cliente_id_usuario']) && ((int)$c['cliente_id_usuario'] === $usuarioId);
            $counterparty = $isCliente ? trim($c['proveedor_nombre'] ?? '') : trim($c['cliente_nombre'] ?? '');
            $unread = 0;
            try {
                $unread = $msgRepo->countUnreadByConversacionForUser($convId, $usuarioId);
            } catch (Throwable $e) {
                error_log("countUnread error conv {$convId}: " . $e->getMessage());
            }
            $out[] = [
                'id_conversacion' => $convId,
                'id_servicio' => isset($c['id_servicio']) ? (int)$c['id_servicio'] : null,
                'id_reserva' => isset($c['id_reserva']) ? (int)$c['id_reserva'] : null,
                'servicio_titulo' => $c['servicio_titulo'] ?? '',
                'counterparty' => $counterparty ?: 'Usuario',
                'ultimo_mensaje' => $c['ultimo_mensaje'] ?? '',
                'ultimo_fecha' => $c['ultimo_fecha'] ?? $c['fecha_creacion'],
                'cliente_id_usuario' => isset($c['cliente_id_usuario']) ? (int)$c['cliente_id_usuario'] : null,
                'proveedor_id_usuario' => isset($c['proveedor_id_usuario']) ? (int)$c['proveedor_id_usuario'] : null,
                'estado' => $c['estado'] ?? 'activa',
                'unread_count' => (int)$unread
            ];
        }
        if (ob_get_length()) ob_end_clean();
        echo json_encode($out);
        exit;
    }

    // -----------------------
    // mark_read
    // -----------------------
    if ($op === 'mark_read') {
        $convId = isset($_REQUEST['conversacion_id']) ? (int)$_REQUEST['conversacion_id'] : 0;
        if (!$convId) { http_response_code(400); if (ob_get_length()) ob_end_clean(); echo json_encode(['success'=>false,'error'=>'conversacion_id requerido']); exit; }
        if (!$convRepo->userIsParticipant($convId, $usuarioId)) { http_response_code(403); if (ob_get_length()) ob_end_clean(); echo json_encode(['success'=>false,'error'=>'No participas de esta conversación']); exit; }
        $ok = $msgRepo->markConversationReadByUser($convId, $usuarioId);
        if (ob_get_length()) ob_end_clean();
        echo json_encode(['success' => (bool)$ok]);
        exit;
    }

    // -----------------------
    // get_messages
    // -----------------------
    if ($op === 'get_messages') {
        $convId = isset($_GET['conversacion_id']) ? (int)$_GET['conversacion_id'] : 0;
        if (!$convId) { http_response_code(400); if (ob_get_length()) ob_end_clean(); echo json_encode(['error'=>'conversacion_id requerido']); exit; }
        if (!$convRepo->userIsParticipant($convId, $usuarioId)) { http_response_code(403); if (ob_get_length()) ob_end_clean(); echo json_encode(['error'=>'No tienes acceso']); exit; }

        $mensajes = $msgRepo->getByConversacion($convId);
        $out = array_map(function($m){
            return [
                'id_mensaje' => (int)$m['id_mensaje'],
                'id_conversacion' => (int)$m['id_conversacion'],
                'id_usuario' => (int)$m['id_usuario'],
                'contenido' => $m['contenido'],
                'fecha_envio' => $m['fecha_envio'],
                'leido' => isset($m['leido']) ? ((int)$m['leido'] === 1) : false,
                'remitente_nombre' => trim(($m['nombre'] ?? '') . ' ' . ($m['apellido'] ?? ''))
            ];
        }, $mensajes);

        // metadata de la conversación
        $convMeta = $convRepo->findById($convId);
        if ($convMeta) {
            $meta = [
                'id_reserva' => isset($convMeta['id_reserva']) ? (int)$convMeta['id_reserva'] : null,
                'id_proveedor' => isset($convMeta['id_proveedor']) ? (int)$convMeta['id_proveedor'] : null,
                'estado_reserva' => $convMeta['estado_reserva'] ?? ($convMeta['estado'] ?? null),
                'completado' => isset($convMeta['completado']) ? ((int)$convMeta['completado'] === 1) : false,
                'id_servicio' => isset($convMeta['id_servicio']) ? (int)$convMeta['id_servicio'] : null,
                'cliente_id_usuario' => isset($convMeta['cliente_id_usuario']) ? (int)$convMeta['cliente_id_usuario'] : null,
                'proveedor_id_usuario' => isset($convMeta['proveedor_id_usuario']) ? (int)$convMeta['proveedor_id_usuario'] : null,
                // incluir título del servicio y precio final para mostrar banner tras completado
                'servicio_titulo' => isset($convMeta['servicio_titulo']) ? $convMeta['servicio_titulo'] : null,
                'precioF' => isset($convMeta['precioF']) && $convMeta['precioF'] !== null ? (float)$convMeta['precioF'] : null,
                // cliente_ha_reseñado se calculará si el usuario en sesión es cliente
                'cliente_ha_reseñado' => false,
                // incluir precio por hora del servicio (si está disponible)
                'precio_por_hora' => isset($convMeta['precio_por_hora']) && $convMeta['precio_por_hora'] !== null ? (float)$convMeta['precio_por_hora'] : null,
            ];

            // si el usuario es cliente de la conversación intentamos determinar si ya reseñó
            if (!empty($meta['cliente_id_usuario']) && (int)$meta['cliente_id_usuario'] === $usuarioId) {
                // obtener id_cliente desde tabla cliente
                $stmtC = $conn->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ? LIMIT 1");
                if ($stmtC) {
                    $stmtC->bind_param('i', $usuarioId);
                    $stmtC->execute();
                    $resC = $stmtC->get_result();
                    $crow = $resC ? $resC->fetch_assoc() : null;
                    $stmtC->close();
                    if ($crow && !empty($crow['id_cliente'])) {
                        $id_cliente = (int)$crow['id_cliente'];
                        try {
                            $meta['cliente_ha_reseñado'] = clienteHaResenado($conn, $resenaCols, $id_cliente, $meta);
                        } catch (Throwable $e) {
                            error_log("clienteHaResenado error conv {$convId}: " . $e->getMessage());
                            $meta['cliente_ha_reseñado'] = false;
                        }
                    }
                }
            }

            if (count($out) > 0) $out[0] = array_merge($out[0], $meta);
            else $out[] = $meta;
        }

        if (ob_get_length()) ob_end_clean();
        echo json_encode($out);
        exit;
    }

    // -----------------------
    // send_message
    // -----------------------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($op === 'send_message' || (isset($_POST['op']) && $_POST['op'] === 'send_message'))) {
        $convId = isset($_POST['conversacion_id']) ? (int)$_POST['conversacion_id'] : 0;
        $contenido = trim($_POST['contenido'] ?? '');
        if (!$convId || $contenido === '') { http_response_code(400); if (ob_get_length()) ob_end_clean(); echo json_encode(['error'=>'Parámetros incompletos']); exit; }
        if (!$convRepo->userIsParticipant($convId, $usuarioId)) { http_response_code(403); if (ob_get_length()) ob_end_clean(); echo json_encode(['error'=>'No tienes permiso']); exit; }

        $safe = mb_substr($contenido, 0, 5000);

        try {
            // Insertar como NO-LEÍDO (leido = 0) para que el destinatario vea la notificación
            $idMensaje = $msgRepo->create($convId, $usuarioId, $safe, 0);

            // Opcionalmente marcar mensajes previos del remitente como leídos (no necesario)

            // Recuperar ultimo mensaje para devolver info al frontend
            $mensajes = $msgRepo->getByConversacion($convId);
            $ultimo = end($mensajes);

            if (ob_get_length()) ob_end_clean();
            echo json_encode([
                'success' => true,
                'mensaje' => [
                    'id_mensaje' => (int)($ultimo['id_mensaje'] ?? $idMensaje),
                    'contenido' => $ultimo['contenido'] ?? $safe,
                    'id_usuario' => (int)($ultimo['id_usuario'] ?? $usuarioId),
                    'fecha_envio' => $ultimo['fecha_envio'] ?? date('Y-m-d H:i:s'),
                    'leido' => isset($ultimo['leido']) ? ((int)$ultimo['leido'] === 1) : false,
                    'remitente_nombre' => trim(($ultimo['nombre'] ?? '') . ' ' . ($ultimo['apellido'] ?? ''))
                ]
            ]);
            exit;
        } catch (Throwable $e) {
            if (ob_get_length()) ob_end_clean();
            error_log("send_message error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al enviar el mensaje']);
            exit;
        }
    }

    // operación no reconocida
    if (ob_get_length()) ob_end_clean();
    http_response_code(400);
    echo json_encode(['error' => 'Operación no reconocida']);
    exit;

} catch (Throwable $e) {
    if (ob_get_length()) ob_end_clean();
    error_log("mensajes_backend outer catch: " . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Error interno del servidor']);
    exit;
}