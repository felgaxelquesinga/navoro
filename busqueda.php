<?php
// busqueda.php
// Redirige la búsqueda a servicios.php pasando el parámetro 'buscar'.
// La lógica de resolución (mapeo a departamento/categoría/fuzzy) se hace en servicios.php.

$buscar = trim((string)($_GET['buscar'] ?? ''));
if ($buscar === '') {
    header('Location: servicios.php');
    exit;
}

// Evitar header injection y redirect seguro
$qs = http_build_query(['buscar' => $buscar]);
header('Location: servicios.php?' . $qs, true, 302);
exit;