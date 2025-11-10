<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';

// usar la instancia central del Database (sin parámetros aquí)
$db = Database::getInstance();
$userRepo = new UserRepository($db);

$email = strtolower(trim($_POST['email'] ?? ''));
$pass  = $_POST['contrasena'] ?? '';

$usuario = $userRepo->findByEmail($email);

// Si el email no existe
if (!$usuario) {
    header("Location: login.html?error=email");
    exit;
} elseif (!password_verify($pass, $usuario['contrasena'])) {
    header("Location: login.html?error=pass");
    exit;
} else {
    // Guardar sesión en servidor
    $_SESSION['id_usuario'] = $usuario['id_usuario'];
    $_SESSION['nombre'] = $usuario['nombre'];

    // Determinar rol (comprobamos admin primero)
    $conn = $db->getConnection();
    $id_usuario = $usuario['id_usuario'];
    $rol = null;

    $stmt = $conn->prepare("SELECT 1 FROM admin WHERE id_usuario = ?");
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $rol = "admin";
    }
    $stmt->close();

    if ($rol !== "admin") {
        $stmt = $conn->prepare("SELECT id_cliente FROM cliente WHERE id_usuario = ? LIMIT 1");
        $stmt->bind_param('i', $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $rol = $rol ?? "cliente";
            // guardar id_cliente en sesión
            $_SESSION['id_cliente'] = (int)$row['id_cliente'];
        }
        $stmt->close();

        $stmt = $conn->prepare("SELECT id_proveedor FROM proveedor WHERE id_usuario = ? LIMIT 1");
        $stmt->bind_param('i', $id_usuario);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $rol = $rol ?? "proveedor";
            // guardar id_proveedor en sesión
            $_SESSION['id_proveedor'] = (int)$row['id_proveedor'];
        }
        $stmt->close();
    }

    $_SESSION['rol'] = $rol;

    if ($rol === "admin") {
        header("Location: admin_panel.php");
        exit;
    } else {
        // Guardar nombre y rol en localStorage y redirigir
        echo "<script>
    localStorage.setItem('id_usuario', " . json_encode($usuario['id_usuario']) . ");
    localStorage.setItem('usuarioLogueado', " . json_encode($usuario['nombre']) . ");
    localStorage.setItem('rol', " . json_encode($rol ?? '') . ");
    window.location.href = 'index.html';
</script>";

        exit;
    }
}
?>