<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ServicioRepository.php';
require_once __DIR__ . '/../src/PerfilRepository.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

$id_usuario = (int) $_SESSION['id_usuario'];

$db = Database::getInstance();
$perfilRepo = new PerfilRepository($db);
$servRepo = new ServicioRepository($db);

// Obtener id_proveedor del usuario
$perfil = $perfilRepo->getProveedorByUsuarioId($id_usuario);
if (empty($perfil)) {
    header('Location: perfil.php');
    exit;
}
$id_proveedor = (int) $perfil['id_proveedor'];

// Validar que se envió id_servicio
$id_servicio = isset($_GET['id_servicio']) ? (int)$_GET['id_servicio'] : 0;
if ($id_servicio <= 0) {
    header('Location: perfil_proveedor.php');
    exit;
}

// Verificar que el servicio pertenece al proveedor
$servicio = $servRepo->obtenerServicioPorId($id_servicio);
if (!$servicio || ((int)$servicio['id_proveedor'] !== $id_proveedor)) {
    header('Location: perfil_proveedor.php');
    exit;
}

// Eliminar servicio
$ok = $servRepo->eliminarServicio($id_servicio);

// Redirigir de vuelta al perfil con mensaje opcional
header('Location: perfil_proveedor.php');
exit;
