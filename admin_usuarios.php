<?php
session_start();
require_once __DIR__ . '/../src/AdminController.php';
require_once __DIR__ . '/../src/Controlador_admin_usuarios.php';

$admin = new AdminController();
if (!$admin->esAdmin($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$usuarioCtrl = new Controlador_admin_usuarios();

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    if ($usuarioCtrl->eliminarUsuario($id)) {
        $mensaje = "Usuario eliminado correctamente.";
    } else {
        $mensaje = "Error al eliminar el usuario.";
    }
}

$usuarios = $usuarioCtrl->obtenerUsuarios();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">
    <h1>Gestión de Usuarios</h1>
    <a href="admin_panel.php" class="btn btn-secondary mb-3">Volver</a>

    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-info"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <table class="table table-striped">
        <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Acción</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= $u['id_usuario'] ?></td>
                <td><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                    <a href="?eliminar=<?= $u['id_usuario'] ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('¿Está seguro que desea eliminar este usuario?')">
                        Eliminar
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
