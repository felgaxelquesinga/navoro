<?php
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';

try {
    $db = Database::getInstance();
    $userRepo = new UserRepository($db);

    // Capturar datos
    $nombre     = trim($_POST['nombre'] ?? '');
    $apellido   = trim($_POST['apellido'] ?? '');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $contrasena = $_POST['contrasena'] ?? '';
    $telefono   = $_POST['telefono'] ?? '';
    $rol        = strtolower(trim($_POST['rol'] ?? ''));

    if (!$nombre || !$apellido || !$email || !$contrasena || !$telefono) {
        exit("ERROR: Todos los campos son obligatorios.");
    }

    // Validación: contraseña mínima 8 caracteres (servidor)
    if (mb_strlen($contrasena, 'UTF-8') < 8) {
        exit("ERROR: La contraseña debe tener al menos 8 caracteres.");
    }

    // Validar formato de email SOLO @gmail.com
    if (!preg_match('/^[a-z0-9._%+-]+@gmail\.com$/i', $email)) {
        exit("ERROR: El email debe ser una cuenta @gmail.com (ejemplo: usuario@gmail.com).");
    }

    // Verificar si el email ya existe
    if ($userRepo->findByEmail($email)) {
        exit("ERROR: El email ya está registrado.");
    }

    // Crear usuario
    $hash = password_hash($contrasena, PASSWORD_BCRYPT);
    $userRepo->create($nombre, $apellido, $email, $hash, $telefono, $rol);

    exit("OK: Registro exitoso. Redirigiendo al inicio de sesión...");
} catch (Throwable $e) {
    exit("ERROR: Ocurrió un problema al registrar el usuario.");
}
?>