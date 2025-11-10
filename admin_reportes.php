<?php
session_start();
require_once __DIR__ . '/../src/AdminController.php';
require_once __DIR__ . '/../src/ReporteController.php';

$adminCtrl = new AdminController();
if (!isset($_SESSION['id_usuario']) || !$adminCtrl->esAdmin($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$reporteCtrl = new ReporteController();

if (isset($_GET['resuelto'])) {
    $reporteCtrl->marcarResuelto((int)$_GET['resuelto']);
}

$reportes = $reporteCtrl->obtenerReportesConUsuarios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reportes del Sistema</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">
  <h1>Reportes de Usuarios</h1>
  <a href="admin_panel.php" class="btn btn-secondary mb-3">Volver</a>

  <table class="table table-striped">
    <thead class="table-dark">
      <tr>
        <th>ID</th>
        <th>Nombre</th>
        <th>Email</th>
        <th>Mensaje</th>
        <th>Fecha</th>
        <th>Estado</th>
        <th>Acción</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($reportes as $r): ?>
      <tr>
        <td><?= $r['id_reporte'] ?></td>
        <td><?= htmlspecialchars($r['nombre']) ?></td>
        <td><?= htmlspecialchars($r['email']) ?></td>
        <td><?= htmlspecialchars($r['mensaje']) ?></td>
        <td><?= $r['fecha'] ?></td>
        <td>
          <?php if ($r['estado'] === 'pendiente'): ?>
            <span class="badge bg-warning text-dark">Pendiente</span>
          <?php else: ?>
            <span class="badge bg-success">Resuelto</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($r['estado'] === 'pendiente'): ?>
            <a href="?resuelto=<?= $r['id_reporte'] ?>" class="btn btn-sm btn-success">Marcar resuelto</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
