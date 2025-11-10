<?php
session_start();
require_once __DIR__ . '/../src/ReporteController.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    echo "<script>alert('Debes iniciar sesión para enviar un reporte.'); window.location.href='login.html';</script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($mensaje) {
        // Sanitizar mensaje
        $mensaje = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');

        $reporteCtrl = new ReporteController();
        if ($reporteCtrl->crearReporte($_SESSION['id_usuario'], $mensaje)) {
            echo "<script>alert('Tu reporte fue enviado correctamente.'); window.location.href='contacto.html';</script>";
        } else {
            echo "<script>alert('Hubo un error al enviar el reporte. Por favor intenta nuevamente.'); window.location.href='contacto.html';</script>";
        }
    } else {
        echo "<script>alert('Por favor escribe tu mensaje.'); window.location.href='contacto.html';</script>";
    }
}
?>
