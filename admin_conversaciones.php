<?php
// admin_conversaciones.php
// Permite al admin listar conversaciones, ver mensajes y eliminar mensajes individualmente.

session_start();
// Los archivos de src están fuera de la carpeta public, subir un nivel
require_once __DIR__ . '/../src/AdminController.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ConversacionRepository.php';
require_once __DIR__ . '/../src/MensajeRepository.php';

$adminCtrl = new AdminController();
if (!isset($_SESSION['id_usuario']) || !$adminCtrl->esAdmin((int)$_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$db = Database::getInstance();
$conn = $db->getConnection();
$convRepo = new ConversacionRepository($db);
$msgRepo  = new MensajeRepository($db);

$action = $_GET['action'] ?? 'list';
$flash = '';

// Eliminar mensaje (solo admins)
if ($action === 'delete_message' && isset($_POST['id_mensaje'])) {
    $id_mensaje = (int)$_POST['id_mensaje'];
    if ($id_mensaje <= 0) {
        $flash = "ID inválido";
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM mensaje WHERE id_mensaje = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $id_mensaje);
                $ok = $stmt->execute();
                $stmt->close();
                $flash = $ok ? "Mensaje eliminado correctamente." : "No se pudo eliminar el mensaje.";
            } else {
                $flash = "Error en la base de datos: " . $conn->error;
            }
        } catch (Throwable $e) {
            error_log("admin_conversaciones delete_message error: " . $e->getMessage());
            $flash = "Error al eliminar el mensaje.";
        }
    }
    // después de eliminar volver a la vista de la conversación si viene el id_conversacion
    $backConv = isset($_POST['id_conversacion']) ? (int)$_POST['id_conversacion'] : null;
    if ($backConv) {
        header("Location: admin_conversaciones.php?action=view&conversacion_id={$backConv}&flash=" . urlencode($flash));
        exit;
    } else {
        header("Location: admin_conversaciones.php?flash=" . urlencode($flash));
        exit;
    }
}

// Mensaje flash por GET param
if (isset($_GET['flash']) && $_GET['flash'] !== '') {
    $flash = $_GET['flash'];
}

// Listar conversaciones
if ($action === 'list') {
    $convs = $convRepo->listByUsuario((int)$_SESSION['id_usuario']); // listByUsuario espera id_usuario; para admin no es ideal pero la query filtra por cliente/proveedor subselects.
// Para mostrar todas las conversaciones en el sitio (sin filtrar por el admin como participante) hacemos una consulta directa:
    $convs = [];
    $res = $conn->query("
        SELECT conv.id_conversacion, conv.id_servicio, conv.id_reserva, conv.estado, conv.fecha_creacion,
               c.id_cliente, p.id_proveedor,
               CONCAT_WS(' ', ucli.nombre, ucli.apellido) as cliente_nombre,
               CONCAT_WS(' ', up.nombre, up.apellido) as proveedor_nombre,
               s.titulo as servicio_titulo,
               (SELECT COUNT(*) FROM mensaje m WHERE m.id_conversacion = conv.id_conversacion AND m.leido = 0) as unread_count,
               (SELECT m2.fecha_envio FROM mensaje m2 WHERE m2.id_conversacion = conv.id_conversacion ORDER BY m2.fecha_envio DESC LIMIT 1) as ultimo_fecha,
               (SELECT m3.contenido FROM mensaje m3 WHERE m3.id_conversacion = conv.id_conversacion ORDER BY m3.fecha_envio DESC LIMIT 1) as ultimo_mensaje
        FROM conversacion conv
        LEFT JOIN cliente c ON conv.id_cliente = c.id_cliente
        LEFT JOIN proveedor p ON conv.id_proveedor = p.id_proveedor
        LEFT JOIN usuario ucli ON c.id_usuario = ucli.id_usuario
        LEFT JOIN usuario up ON p.id_usuario = up.id_usuario
        LEFT JOIN servicio s ON conv.id_servicio = s.id_servicio
        ORDER BY COALESCE(ultimo_fecha, conv.fecha_creacion) DESC
        LIMIT 1000
    ");
    if ($res) {
        while ($r = $res->fetch_assoc()) $convs[] = $r;
    }
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="utf-8"/>
      <title>Admin · Conversaciones</title>
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"/>
    </head>
    <body class="container py-4">
      <h1>Conversaciones (panel admin)</h1>
      <p><a href="admin_panel.php" class="btn btn-secondary btn-sm">Volver al panel</a></p>
      <?php if ($flash): ?>
        <div class="alert alert-info"><?= htmlspecialchars($flash) ?></div>
      <?php endif; ?>
      <?php if (empty($convs)): ?>
        <div class="alert alert-light">No se encontraron conversaciones.</div>
      <?php else: ?>
        <table class="table table-hover table-striped">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Servicio</th>
              <th>Cliente</th>
              <th>Proveedor</th>
              <th>Reserva</th>
              <th>Último mensaje</th>
              <th>Última fecha</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($convs as $c): ?>
              <tr>
                <td><?= (int)$c['id_conversacion'] ?></td>
                <td><?= htmlspecialchars($c['servicio_titulo'] ?? '—') ?></td>
                <td><?= htmlspecialchars($c['cliente_nombre'] ?: '—') ?></td>
                <td><?= htmlspecialchars($c['proveedor_nombre'] ?: '—') ?></td>
                <td><?= isset($c['id_reserva']) ? (int)$c['id_reserva'] : '—' ?></td>
                <td style="max-width:240px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($c['ultimo_mensaje'] ?? '') ?></td>
                <td><?= htmlspecialchars($c['ultimo_fecha'] ?? $c['fecha_creacion']) ?></td>
                <td><?= htmlspecialchars($c['estado'] ?? '') ?></td>
                <td>
                  <a href="admin_conversaciones.php?action=view&conversacion_id=<?= (int)$c['id_conversacion'] ?>" class="btn btn-sm btn-primary">Ver mensajes</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}

// Ver mensajes de una conversación
if ($action === 'view') {
    $convId = isset($_GET['conversacion_id']) ? (int)$_GET['conversacion_id'] : 0;
    if ($convId <= 0) {
        header("Location: admin_conversaciones.php");
        exit;
    }

    // Obtener metadata de la conversación
    $convMeta = $convRepo->findById($convId);
    if (!$convMeta) {
        $flash = "Conversación no encontrada.";
        header("Location: admin_conversaciones.php?flash=" . urlencode($flash));
        exit;
    }

    // Obtener mensajes
    $mensajes = $msgRepo->getByConversacion($convId);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
      <meta charset="utf-8"/>
      <title>Admin · Conversación #<?= $convId ?></title>
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"/>
      <style>
        .msg-sent { background:#e6f4ff; }
        .msg-recv { background:#f8f9fa; }
        .msg-box { border-radius:8px; padding:10px; margin-bottom:8px; }
        .msg-meta { font-size:0.85rem; color:#666; margin-top:6px; }
        pre { white-space:pre-wrap; word-break:break-word; margin:0; }
      </style>
    </head>
    <body class="container py-4">
      <h1>Conversación #<?= $convId ?></h1>
      <p><a href="admin_conversaciones.php" class="btn btn-secondary btn-sm">Volver a conversaciones</a></p>

      <div class="card mb-3">
        <div class="card-body">
          <strong>Servicio:</strong> <?= htmlspecialchars($convMeta['servicio_titulo'] ?? '—') ?> <br>
          <strong>Reserva:</strong> <?= htmlspecialchars($convMeta['id_reserva'] ?? '—') ?> <br>
          <strong>Cliente (usuario):</strong> <?= htmlspecialchars($convMeta['cliente_id_usuario'] ?? '—') ?> <br>
          <strong>Proveedor (usuario):</strong> <?= htmlspecialchars($convMeta['proveedor_id_usuario'] ?? '—') ?> <br>
          <strong>Estado reserva:</strong> <?= htmlspecialchars($convMeta['estado_reserva'] ?? $convMeta['estado'] ?? '—') ?> <br>
        </div>
      </div>

      <?php if (empty($mensajes)): ?>
        <div class="alert alert-light">No hay mensajes en esta conversación.</div>
      <?php else: ?>
        <div class="mb-4">
          <?php foreach ($mensajes as $m): 
              $isSender = isset($m['id_usuario']) && ((int)$m['id_usuario'] === (int)($m['id_usuario'] ?? 0));
              // no sabemos si es cliente/proveedor desde aquí, mostramos remitente_nombre si existe
              $sideClass = ($m['id_usuario'] && (int)$m['id_usuario'] === (int)($convMeta['proveedor_id_usuario'] ?? -1)) ? 'msg-sent' : 'msg-recv';
              ?>
              <div class="msg-box <?= $sideClass ?>">
                <div><strong><?= htmlspecialchars($m['remitente_nombre'] ?? '') ?></strong></div>
                <div class="mt-1"><pre><?= htmlspecialchars($m['contenido'] ?? '') ?></pre></div>
                <div class="msg-meta">ID mensaje: <?= (int)$m['id_mensaje'] ?> · Enviado: <?= htmlspecialchars($m['fecha_envio'] ?? '') ?> · Leído: <?= isset($m['leido']) && ((int)$m['leido'] === 1) ? 'sí' : 'no' ?></div>

                <form method="post" action="admin_conversaciones.php?action=delete_message" style="margin-top:8px;">
                  <input type="hidden" name="id_mensaje" value="<?= (int)$m['id_mensaje'] ?>">
                  <input type="hidden" name="id_conversacion" value="<?= (int)$convId ?>">
                  <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Eliminar este mensaje (ID <?= (int)$m['id_mensaje'] ?>)?')">Eliminar mensaje</button>
                </form>
              </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </body>
    </html>
    <?php
    exit;
}

// Acción desconocida -> redirigir al listado
header("Location: admin_conversaciones.php");
exit;