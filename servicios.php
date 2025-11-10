<?php
session_start();

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ServicioRepository.php';

$db = Database::getInstance();
$repo = new ServicioRepository($db);
$conn = $db->getConnection();

// --- Recuperar listas disponibles de categoría y departamento (para filtros y para "Otros") ---
$categorias_list = [];
$departamentos_list = [];

$qc = $conn->query("SELECT DISTINCT TRIM(categoria) AS categoria FROM servicio WHERE categoria IS NOT NULL AND TRIM(categoria) <> '' ORDER BY categoria");
if ($qc) {
    while ($r = $qc->fetch_assoc()) $categorias_list[] = $r['categoria'];
    $qc->close();
}
$qd = $conn->query("SELECT DISTINCT TRIM(departamento) AS departamento FROM servicio WHERE departamento IS NOT NULL AND TRIM(departamento) <> '' ORDER BY departamento");
if ($qd) {
    while ($r = $qd->fetch_assoc()) $departamentos_list[] = $r['departamento'];
    $qd->close();
}

// --- Parámetros de filtrado desde GET ---
$categoria = isset($_GET['categoria']) && $_GET['categoria'] !== '' ? trim($_GET['categoria']) : null;
$departamento = isset($_GET['departamento']) && $_GET['departamento'] !== '' ? trim($_GET['departamento']) : null;
// búsqueda libre
$buscar = isset($_GET['buscar']) && trim($_GET['buscar']) !== '' ? trim($_GET['buscar']) : null;
// Ahora aceptamos precio_min y precio_max — ambos deben estar presentes para que el filtro se aplique
$precio_min = isset($_GET['precio_min']) && $_GET['precio_min'] !== '' ? (int)$_GET['precio_min'] : null;
$precio_max = isset($_GET['precio_max']) && $_GET['precio_max'] !== '' ? (int)$_GET['precio_max'] : null;

// Paginación
$por_pagina = 6;
$pagina_actual = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$offset = ($pagina_actual - 1) * $por_pagina;

// --- Construir WHERE dinámico y parámetros (incluye "Otros" en categoría solo) ---
$where = [];
$types = '';
$params = [];

// Categoria: si es 'Otros' devolvemos las filas con categoría NULL/'' o que no estén en la lista conocida
if ($categoria !== null) {
    if (mb_strtolower($categoria) === 'otros') {
        if (!empty($categorias_list)) {
            $escaped = array_map(function($v) use ($conn) { return "'" . $conn->real_escape_string($v) . "'"; }, $categorias_list);
            $inList = implode(',', $escaped);
            $where[] = "(s.categoria IS NULL OR TRIM(s.categoria) = '' OR s.categoria NOT IN ({$inList}))";
        } else {
            $where[] = "(s.categoria IS NULL OR TRIM(s.categoria) = '')";
        }
    } else {
        $where[] = "s.categoria = ?";
        $types .= 's';
        $params[] = $categoria;
    }
}

// Departamento: ya no añadimos opción "Otros" aquí; tratamos solo valores explícitos
if ($departamento !== null) {
    $where[] = "s.departamento = ?";
    $types .= 's';
    $params[] = $departamento;
}

// Búsqueda libre: aplicar LIKE sobre título, categoría, departamento y zona
if ($buscar !== null) {
    // usamos un único patrón para todas las columnas
    $pattern = '%' . $buscar . '%';
    $where[] = "(s.titulo LIKE ? OR s.categoria LIKE ? OR s.departamento LIKE ? OR s.zona LIKE ?)";
    $types .= 'ssss';
    $params[] = $pattern;
    $params[] = $pattern;
    $params[] = $pattern;
    $params[] = $pattern;
}

// Aplicar filtro de precio SOLO si ambos min y max están presentes
if ($precio_min !== null && $precio_max !== null) {
    $where[] = "s.precio IS NOT NULL AND ROUND(s.precio) BETWEEN ? AND ?";
    $types .= 'ii';
    $params[] = $precio_min;
    $params[] = $precio_max;
}

$whereSql = '';
if (!empty($where)) {
    $whereSql = 'WHERE ' . implode(' AND ', $where);
}

// Conteo total con filtros
$countSql = "SELECT COUNT(*) AS total FROM servicio s $whereSql";
$total_servicios = 0;
$stmtC = $conn->prepare($countSql);
if ($stmtC) {
    if (!empty($params)) {
        $bindNames = [];
        $bindNames[] = $types;
        foreach ($params as $i => $v) $bindNames[] = &$params[$i];
        call_user_func_array([$stmtC, 'bind_param'], $bindNames);
    }
    $stmtC->execute();
    $resC = $stmtC->get_result();
    if ($resC) {
        $rowC = $resC->fetch_assoc();
        $total_servicios = (int)($rowC['total'] ?? 0);
    }
    $stmtC->close();
}

// total paginas
$total_paginas = $total_servicios > 0 ? (int)ceil($total_servicios / $por_pagina) : 1;
if ($pagina_actual > $total_paginas) $pagina_actual = $total_paginas;
$offset = ($pagina_actual - 1) * $por_pagina;

// Consulta de servicios con joins para obtener proveedor
$selectSql = "
SELECT s.*, u.nombre, u.apellido
FROM servicio s
JOIN proveedor p ON s.id_proveedor = p.id_proveedor
JOIN usuario u ON p.id_usuario = u.id_usuario
{$whereSql}
ORDER BY s.fecha_publicacion DESC
LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($selectSql);
if (!$stmt) {
    http_response_code(500);
    echo "Error en la consulta: " . $conn->error;
    exit;
}

// Preparar bind: parámetros dinámicos + two ints for limit/offset
$bindTypes = $types . 'ii';
$bindParams = $params;
$bindParams[] = $por_pagina;
$bindParams[] = $offset;

// Bind dinámico solo si hay parámetros
if ($bindTypes !== '') {
    $bindArr = [];
    $bindArr[] = $bindTypes;
    foreach ($bindParams as $k => $v) {
        $bindArr[] = &$bindParams[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindArr);
}

$stmt->execute();
$result = $stmt->get_result();

// construir array de servicios
$servicios = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // ahora la imagen se sirve mediante el endpoint
        $row['imagen'] = 'servicio_imagen.php?id_servicio=' . (int)$row['id_servicio'];
        $servicios[] = $row;
    }
}

// obtener listas de categorías y departamentos para llenar selects
$categorias = $categorias_list;
$departamentos = $departamentos_list;

// construir HTML de filtros (se inyectará en la plantilla)
// añadimos campo de búsqueda visible para que el usuario vea el término aplicado (si existe en GET buscar)
$currentQuery = $_GET;
$filterHtml = '<form method="get" action="servicios.php" class="row g-2 align-items-end" style="margin-bottom:1rem;">';

// Campo de búsqueda libre (texto)
$filterHtml .= '<div class="col-md-4">';
$filterHtml .= '<label for="f_buscar" class="form-label">Buscar</label>';
$filterHtml .= '<input id="f_buscar" name="buscar" type="text" class="form-control" placeholder="Buscar por título, categoría, zona..." value="' . htmlspecialchars($_GET['buscar'] ?? '') . '">';
$filterHtml .= '</div>';

// Categoria select (incluye "Otros")
$filterHtml .= '<div class="col-md-2">';
$filterHtml .= '<label for="f_categoria" class="form-label">Categoría</label>';
$filterHtml .= '<select id="f_categoria" name="categoria" class="form-select">';
$filterHtml .= '<option value="">Todas</option>';
foreach ($categorias as $cat) {
    $sel = ($categoria !== null && $categoria === $cat) ? ' selected' : '';
    $filterHtml .= '<option value="' . htmlspecialchars($cat) . '"' . $sel . '>' . htmlspecialchars(ucfirst($cat)) . '</option>';
}
$selOtros = ($categoria !== null && mb_strtolower($categoria) === 'otros') ? ' selected' : '';
$filterHtml .= '<option value="Otros"' . $selOtros . '>Otros</option>';
$filterHtml .= '</select></div>';

// Departamento select (NO incluimos "Otros" aquí)
$filterHtml .= '<div class="col-md-2">';
$filterHtml .= '<label for="f_departamento" class="form-label">Departamento</label>';
$filterHtml .= '<select id="f_departamento" name="departamento" class="form-select">';
$filterHtml .= '<option value="">Todos</option>';
foreach ($departamentos as $d) {
    $sel = ($departamento !== null && $departamento === $d) ? ' selected' : '';
    $filterHtml .= '<option value="' . htmlspecialchars($d) . '"' . $sel . '>' . htmlspecialchars($d) . '</option>';
}
$filterHtml .= '</select></div>';

// Precio min
$filterHtml .= '<div class="col-md-2">';
$filterHtml .= '<label for="f_precio_min" class="form-label">Precio mín.</label>';
$filterHtml .= '<input id="f_precio_min" name="precio_min" type="number" min="0" step="1" class="form-control" placeholder="Ej: 100" value="' . ($precio_min !== null ? htmlspecialchars((string)$precio_min) : '') . '">';
$filterHtml .= '</div>';

// Precio max
$filterHtml .= '<div class="col-md-2">';
$filterHtml .= '<label for="f_precio_max" class="form-label">Precio máx.</label>';
$filterHtml .= '<input id="f_precio_max" name="precio_max" type="number" min="0" step="1" class="form-control" placeholder="Ej: 2000" value="' . ($precio_max !== null ? htmlspecialchars((string)$precio_max) : '') . '">';
$filterHtml .= '</div>';

// Buttons (preservar otros params como pagina)
$filterHtml .= '<div class="col-12" style="display:flex; gap:8px; margin-top:8px;">';
$filterHtml .= '<button type="submit" class="btn btn-primary">Aplicar filtros</button>';
$cleanParams = $_GET;
unset($cleanParams['categoria'], $cleanParams['departamento'], $cleanParams['precio_min'], $cleanParams['precio_max'], $cleanParams['pagina'], $cleanParams['buscar']);
$cleanQuery = http_build_query($cleanParams);
$cleanHref = 'servicios.php' . ($cleanQuery ? ('?' . $cleanQuery) : '');
$filterHtml .= '<a href="' . htmlspecialchars($cleanHref) . '" class="btn btn-secondary">Limpiar</a>';
$filterHtml .= '</div>';

$filterHtml .= '<div class="col-12"><small class="text-muted">Nota: el filtro de precio se aplica solo si completás ambos campos (mínimo y máximo).</small></div>';
$filterHtml .= '</form>';

// generar HTML de servicios (igual que antes)
$templatePath = __DIR__ . '/servicios.html';
if (!file_exists($templatePath)) {
    http_response_code(500);
    echo "Plantilla no encontrada.";
    exit;
}
$template = file_get_contents($templatePath);

$serviciosHtml = '';
if (!empty($servicios)) {
    foreach ($servicios as $row) {
        $id_servicio = (int)$row['id_servicio'];
        $id_proveedor = (int)$row['id_proveedor'];
        $titulo = htmlspecialchars($row['titulo']);
        $imagen = htmlspecialchars($row['imagen']);
        // ahora el nombre del proveedor es un enlace hacia el perfil público
        $proveedorName = htmlspecialchars(trim(($row['nombre'] ?? '') . ' ' . ($row['apellido'] ?? '')));
        $proveedor = '<a class="prov-link" href="perfil_proveedor_publico.php?id_proveedor=' . $id_proveedor . '" title="Ver perfil público del proveedor">' . $proveedorName . '</a>';
        $categoriaRow = htmlspecialchars($row['categoria']);

        // Zona y enlace a Google Maps
        $zona = trim($row['zona']);
        if (!$zona) {
            $zonaHtml = '<strong>Zona:</strong> No especificada';
        } else {
            $zonaEncoded = urlencode($zona);
            $zonaHtml = '<strong>Zona:</strong> <a href="https://www.google.com/maps/search/?api=1&query='
                        . $zonaEncoded . '" target="_blank">Ver en Google Maps</a>';
        }

        // Precio: redondeamos para mostrar (según pedido)
        $precio = $row['precio'] !== null ? '$' . number_format(round((float)$row['precio']), 0, ',', '.') : 'A convenir';

        // Botones
        $botonSolicitar = '';
        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'cliente') {
            $botonSolicitar = '<button type="button" class="servicio-btn" onclick="abrirModal('
                . $id_servicio . ', ' . $id_proveedor . ')">Solicitar</button>';
        } else {
            $botonSolicitar = '<span class="servicio-btn disabled" title="Solo clientes pueden solicitar">Solicitar</span>';
        }

        $botonVerMas = '<a class="servicio-btn" href="ver_servicio.php?id_servicio=' . $id_servicio . '">Ver más</a>';

        $serviciosHtml .= <<<HTML
<article class="servicio-card">
  <div class="servicio-media">
    <img src="{$imagen}" alt="{$titulo}" class="servicio-icon">
  </div>
  <div class="servicio-body">
    <h3 class="servicio-titulo">{$titulo}</h3>
    <p class="servicio-meta"><strong>Proveedor:</strong> {$proveedor}</p>
    <p class="servicio-meta"><strong>Categoría:</strong> {$categoriaRow}</p>
    <p class="servicio-zona">{$zonaHtml}</p>
  </div>
  <div class="servicio-footer">
    <div class="precio">{$precio}</div>
    {$botonSolicitar} {$botonVerMas}
  </div>
</article>
HTML;
    }
} else {
    $serviciosHtml = '<p style="text-align:center;">No se encontraron servicios para los filtros seleccionados.</p>';
}

// paginación (igual que antes)
$paginacionHtml = '';
$baseParams = $_GET;
unset($baseParams['pagina']);
if ($total_paginas > 1) {
    $paginacionHtml .= '<div class="paginacion" style="text-align:center;margin-top:16px;">';
    for ($i = 1; $i <= $total_paginas; $i++) {
        $paramsPage = $baseParams;
        $paramsPage['pagina'] = $i;
        $href = 'servicios.php' . '?' . http_build_query($paramsPage);
        $active = $i === $pagina_actual ? ' class="activo"' : '';
        $paginacionHtml .= '<a href="' . htmlspecialchars($href) . '"' . $active . '>' . $i . '</a> ';
    }
    $paginacionHtml .= '</div>';
}

// reemplazar placeholders y enviar
$output = str_replace(
    ['%%FILTROS%%', '%%SERVICIOS%%', '%%PAGINACION%%'],
    [$filterHtml, $serviciosHtml, $paginacionHtml],
    $template
);

echo $output;
?>