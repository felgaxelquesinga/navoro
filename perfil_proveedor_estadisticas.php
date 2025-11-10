<?php
// Panel de estadísticas para perfil de proveedor (include orientado a public/perfil_proveedor.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PerfilRepository.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
} catch (Throwable $e) {
    echo '<div class="stat-panel" style="padding:12px;color:#a00;background:#fff4f4;border:1px solid #f5c6c6;border-radius:8px;">';
    echo 'No se pudo conectar a la base de datos para cargar estadísticas.';
    echo '</div>';
    error_log('perfil_proveedor_estadisticas.php DB error: ' . $e->getMessage());
    return;
}

// Intentar obtener id_proveedor desde la sesión o desde la variable previa
$id_proveedor = isset($_SESSION['id_proveedor']) && is_numeric($_SESSION['id_proveedor'])
    ? (int) $_SESSION['id_proveedor']
    : null;

if (!$id_proveedor && isset($prov) && isset($prov['id_proveedor'])) {
    $id_proveedor = (int)$prov['id_proveedor'];
}

// Si la página que incluyó este archivo ya calculó $estadisticas, úsalo.
$estadisticas_from_parent = null;
if (isset($estadisticas) && is_array($estadisticas)) {
    $estadisticas_from_parent = $estadisticas;
}

// Si no tenemos $estadisticas, calculamos con el repo
if ($estadisticas_from_parent) {
    $stats = $estadisticas_from_parent;
} else {
    $statsRepo = new ProveedorEstadisticasRepository($db);
    if ($id_proveedor) {
        $stats = $statsRepo->getEstadisticas($id_proveedor);
    } else {
        $stats = [
            'totalServicios' => 0,
            'totalReservas' => 0,
            'serviciosCompletados' => 0,
            'tasaAceptacion' => 0,
            'totalMensajes' => 0,
            'ultimoServicio' => null,
            'calificacionPromedio' => null
        ];
    }
}

// Asegurar tipos/valores
$servicios_published = (int)($stats['totalServicios'] ?? 0);
$total_reservas = (int)($stats['totalReservas'] ?? 0);
$total_completadas = (int)($stats['serviciosCompletados'] ?? 0);
$porcentaje_aceptacion = is_numeric($stats['tasaAceptacion']) ? $stats['tasaAceptacion'] : 0;
$calificacion_promedio = ($stats['calificacionPromedio'] !== null && $stats['calificacionPromedio'] !== '') ? $stats['calificacionPromedio'] : null;
$ultimoServicio = $stats['ultimoServicio'] ?? null;
?>
<style>
/* estilos mínimos locales (puedes remover si usás estilos globales) */
.estadisticas-wrap { display:flex; gap:12px; flex-wrap:wrap; margin:12px 0; }
.stat-card { background:#fff; border-radius:10px; padding:12px 14px; box-shadow:0 6px 18px rgba(6,30,63,0.04); min-width:170px; flex:1; }
.stat-title { font-size:0.85rem; color:#6b7280; margin-bottom:8px; }
.stat-value { font-size:1.6rem; font-weight:800; color:#033a6b; }
.stat-sub { font-size:0.85rem; color:#556; margin-top:6px; }
.small-muted { color:#6b7280; font-size:0.85rem; }
</style>

<div class="estadisticas-wrap" role="region" aria-label="Estadísticas del proveedor">
    <div class="stat-card" title="Servicios publicados">
        <div class="stat-title">Servicios publicados</div>
        <div class="stat-value"><?= htmlspecialchars((string)$servicios_published) ?></div>
        <div class="stat-sub">Total de servicios publicados</div>
    </div>

    <div class="stat-card" title="Solicitudes recibidas">
        <div class="stat-title">Solicitudes recibidas</div>
        <div class="stat-value"><?= htmlspecialchars((string)$total_reservas) ?></div>
        <div class="stat-sub">Solicitudes / reservas recibidas</div>
    </div>

    <div class="stat-card" title="Contrataciones completadas">
        <div class="stat-title">Contrataciones completadas</div>
        <div class="stat-value"><?= htmlspecialchars((string)$total_completadas) ?></div>
        <div class="stat-sub">Reservas marcadas como completadas</div>
    </div>

    <div class="stat-card" title="Porcentaje de aceptación">
        <div class="stat-title">Porcentaje de aceptación</div>
        <div class="stat-value"><?= htmlspecialchars((string)$porcentaje_aceptacion) ?>%</div>
        <div class="stat-sub">Aceptación promedio</div>
    </div>

    <div class="stat-card" title="Calificación promedio">
        <div class="stat-title">Calificación promedio</div>
        <div class="stat-value"><?= $calificacion_promedio === null ? '—' : htmlspecialchars((string)$calificacion_promedio) ?></div>
        <div class="stat-sub small-muted"><?= $calificacion_promedio === null ? 'Aún no hay reseñas' : 'Basado en reseñas de clientes' ?></div>
    </div>
</div>

<?php if ($ultimoServicio): ?>
    <div class="small-muted" style="margin-top:8px;">
        Último servicio publicado: <?= date('d/m/Y', strtotime($ultimoServicio)) ?>
    </div>
<?php endif; ?>