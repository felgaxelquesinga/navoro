<?php
session_start();
require_once __DIR__ . '/../src/AdminController.php';
require_once __DIR__ . '/../src/Controlador_admin_servicios.php';

$adminCtrl = new AdminController();
if (!isset($_SESSION['id_usuario']) || !$adminCtrl->esAdmin($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$servicioCtrl = new Controlador_admin_servicios();

$mensaje = "";
// Si se pidió eliminar un servicio
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($servicioCtrl->eliminarServicio($id)) {
        $mensaje = "✅ Servicio eliminado correctamente.";
    } else {
        $mensaje = "❌ Error al eliminar el servicio.";
    }
}

$servicios = $servicioCtrl->obtenerServicios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Moderación de Servicios</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">
    <h1>🧰 Moderación de Servicios</h1>
    <a href="admin_panel.php" class="btn btn-secondary mb-3">Volver</a>

    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-info"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <table class="table table-striped table-hover">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Título</th>
                <th>Categoría</th>
                <th>Descripción</th>
                <th>Proveedor</th>
                <th>Precio</th>
                <th>Fecha publicación</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($servicios)): ?>
            <?php foreach ($servicios as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['id_servicio']) ?></td>
                    <td><?= htmlspecialchars($s['titulo']) ?></td>
                    <td><?= htmlspecialchars($s['categoria']) ?></td>
                    <td><?= htmlspecialchars(substr($s['descripcion'], 0, 50)) ?>...</td>
                    <td><?= htmlspecialchars($s['proveedor'] ?? '—') ?></td>
                    <td>$<?= htmlspecialchars($s['precio']) ?></td>
                    <td><?= htmlspecialchars($s['fecha_publicacion']) ?></td>
                    <td>
                        <a href="?eliminar=<?= $s['id_servicio'] ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('¿Está seguro que desea eliminar este servicio?')">
                            Eliminar
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8" class="text-center text-muted">No hay servicios registrados.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
