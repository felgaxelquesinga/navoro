<?php
session_start();
require_once __DIR__ . '/../src/AdminController.php';
require_once __DIR__ . '/../src/Database.php';

$adminCtrl = new AdminController();
if (!isset($_SESSION['id_usuario']) || !$adminCtrl->esAdmin($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$db = Database::getInstance();
$conn = $db->getConnection();

// helper para chequear columnas de forma segura
function hasColumn(mysqli $conn, string $table, string $column): bool {
    $sql = "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $res = $stmt->get_result();
    $ok = $res && $res->num_rows > 0;
    $stmt->close();
    return $ok;
}

$has_id_proveedor = hasColumn($conn, 'resena', 'id_proveedor');
$has_id_servicio  = hasColumn($conn, 'resena', 'id_servicio');
$has_servicio_title_snapshot = hasColumn($conn, 'resena', 'servicio_titulo_snapshot');
$has_proveedor_nombre = hasColumn($conn, 'resena', 'proveedor_nombre');
$has_id_cliente = hasColumn($conn, 'resena', 'id_cliente');
$has_creado_en = hasColumn($conn, 'resena', 'creado_en') || hasColumn($conn, 'resena', 'fecha') || hasColumn($conn, 'resena', 'fecha_creacion');

// Procesar eliminación (GET para mantener comportamiento similar a otros paneles)
$mensaje = '';
if (isset($_GET['eliminar'])) {
    $toDelete = (int) $_GET['eliminar'];
    if ($toDelete > 0) {
        $stmt = $conn->prepare("DELETE FROM resena WHERE id_resena = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $toDelete);
            if ($stmt->execute()) {
                $mensaje = "✅ Reseña #{$toDelete} eliminada correctamente.";
            } else {
                $mensaje = "❌ Error al eliminar reseña: " . htmlspecialchars($stmt->error);
            }
            $stmt->close();
        } else {
            $mensaje = "❌ Error DB: " . htmlspecialchars($conn->error);
        }
    }
}

// Construir SELECT adaptable
$selectCols = "r.id_resena, r.calificacion, r.comentario";
if ($has_id_proveedor) $selectCols .= ", r.id_proveedor";
if ($has_id_servicio)  $selectCols .= ", r.id_servicio";
if ($has_servicio_title_snapshot) $selectCols .= ", r.servicio_titulo_snapshot";
if ($has_proveedor_nombre) $selectCols .= ", r.proveedor_nombre";
if ($has_id_cliente) $selectCols .= ", r.id_cliente";

// siempre intentar nombre de cliente (si existe cliente->usuario)
$joinCliente = "";
$clienteSelect = "'' AS cliente_nombre, '' AS cliente_apellido";
if ($has_id_cliente) {
    $clienteSelect = "COALESCE(ucli.nombre, '') AS cliente_nombre, COALESCE(ucli.apellido, '') AS cliente_apellido";
    $joinCliente = "LEFT JOIN cliente c ON r.id_cliente = c.id_cliente
                    LEFT JOIN usuario ucli ON c.id_usuario = ucli.id_usuario";
}

// provider joins (si existe id_proveedor)
$joinProveedor = "";
$provSelect = "'' AS proveedor_from_proveedor";
if ($has_id_proveedor) {
    $provSelect = "COALESCE(up.nombre, '') AS proveedor_from_proveedor";
    $joinProveedor = "LEFT JOIN proveedor p ON r.id_proveedor = p.id_proveedor
                     LEFT JOIN usuario up ON p.id_usuario = up.id_usuario";
}

// servicio->proveedor join (si existe id_servicio)
$joinServicio = "";
$provFromServicioSelect = "'' AS proveedor_from_servicio";
$servicioSelect = "'' AS servicio_title";
if ($has_id_servicio) {
    $servicioSelect = "COALESCE(s.titulo, '') AS servicio_title";
    $joinServicio = "LEFT JOIN servicio s ON r.id_servicio = s.id_servicio
                     LEFT JOIN proveedor p2 ON s.id_proveedor = p2.id_proveedor
                     LEFT JOIN usuario up2 ON p2.id_usuario = up2.id_usuario";
    $provFromServicioSelect = "COALESCE(up2.nombre, '') AS proveedor_from_servicio";
}

// montar query final
$sql = "SELECT {$selectCols}, {$clienteSelect}, {$provSelect}, {$provFromServicioSelect}, {$servicioSelect}
        FROM resena r
        {$joinCliente}
        {$joinProveedor}
        {$joinServicio}
        ORDER BY r.id_resena DESC
        LIMIT 1000"; // limitar para no sobrecargar

$result = $conn->query($sql);
$resenas = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

function displayProvider(array $row): string {
    // prioridad: proveedor_from_proveedor > proveedor_from_servicio > proveedor_nombre snapshot > '—'
    if (!empty($row['proveedor_from_proveedor'])) return trim($row['proveedor_from_proveedor']);
    if (!empty($row['proveedor_from_servicio'])) return trim($row['proveedor_from_servicio']);
    if (!empty($row['proveedor_nombre'])) return trim($row['proveedor_nombre']);
    return '—';
}

function displayServicioTitle(array $row): string {
    if (!empty($row['servicio_title'])) return trim($row['servicio_title']);
    if (!empty($row['servicio_titulo_snapshot'])) return trim($row['servicio_titulo_snapshot']);
    return '—';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Administración · Reseñas</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <style>
    .truncate { max-width:36ch; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:inline-block; vertical-align:middle; }
    table td { vertical-align: middle; }
  </style>
</head>
<body class="container py-4">
  <h1>Reseñas / Reseñas de clientes</h1>
  <p>
    <a href="admin_panel.php" class="btn btn-secondary btn-sm">Volver al panel</a>
    <a href="admin_servicios.php" class="btn btn-outline-secondary btn-sm">Servicios</a>
    <a href="admin_usuarios.php" class="btn btn-outline-secondary btn-sm">Usuarios</a>
  </p>

  <?php if ($mensaje): ?>
    <div class="alert alert-info"><?= htmlspecialchars($mensaje) ?></div>
  <?php endif; ?>

  <?php if (empty($resenas)): ?>
    <div class="alert alert-light">No se encontraron reseñas.</div>
  <?php else: ?>
    <table class="table table-striped table-hover">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Cliente</th>
          <th>Proveedor</th>
          <th>Servicio</th>
          <th>Calif.</th>
          <th>Comentario</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($resenas as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['id_resena']) ?></td>
            <td>
              <?php
                $cn = trim(($r['cliente_nombre'] ?? '') . ' ' . ($r['cliente_apellido'] ?? ''));
                echo $cn !== '' ? htmlspecialchars($cn) : '—';
              ?>
            </td>
            <td><?= htmlspecialchars(displayProvider($r)) ?></td>
            <td><?= htmlspecialchars(displayServicioTitle($r)) ?></td>
            <td><?= htmlspecialchars((string)($r['calificacion'] ?? '—')) ?></td>
            <td><span class="truncate" title="<?= htmlspecialchars($r['comentario'] ?? '') ?>"><?= htmlspecialchars($r['comentario'] ?? '') ?></span></td>
            <td>
              <a href="?eliminar=<?= (int)$r['id_resena'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Eliminar reseña #<?= (int)$r['id_resena'] ?>? Esta acción no se puede deshacer.');">Eliminar</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <p class="text-muted small">Si tu esquema tiene columnas adicionales, esta vista intentará mostrarlas cuando estén disponibles.</p>
</body>
</html>