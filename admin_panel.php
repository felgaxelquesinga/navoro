<?php
session_start();
require_once __DIR__ . '/../src/AdminController.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

$admin = new AdminController();
if (!$admin->esAdmin($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel del Administrador</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container py-5">
    <h1 class="mb-4">👑 Panel de Administración</h1>
    <p>Bienvenido, <b><?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></b></p>

    <div class="list-group w-50">
        <a href="admin_usuarios.php" class="list-group-item list-group-item-action">Gestión de Usuarios</a>
        <a href="admin_servicios.php" class="list-group-item list-group-item-action">Moderación de Servicios</a>
        <a href="admin_reportes.php" class="list-group-item list-group-item-action">Reportes del Sistema</a>
        <a href="admin_resenas.php" class="list-group-item list-group-item-action">Reseñas</a>
        <a href="admin_conversaciones.php" class="list-group-item list group-item-action">Conversaciones</a>
        <a href="logout.php" class="list-group-item list-group-item-action text-danger">Cerrar sesión</a>
    </div>
</body>
</html>