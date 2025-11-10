<?php
session_start();
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/PerfilRepository.php';
require_once __DIR__ . '/../src/ServicioRepository.php';
require_once __DIR__ . '/../src/ProveedorEstadisticasRepository.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

$db = Database::getInstance();
$repo = new PerfilRepository($db);
$servRepo = new ServicioRepository($db);

$id_usuario = (int) $_SESSION['id_usuario'];

// POST: editar nombre/apellido, descripcion_perfil y subir foto -> ahora guardamos foto en usuario.foto (BLOB)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    // Obtener perfil actual para saber si ya tiene foto
    $currentPerfil = $repo->getProveedorByUsuarioId($id_usuario);
    $alreadyHasFoto = !empty($currentPerfil['has_foto']);

    if ($nombre !== '' || $apellido !== '') {
        $currentNombre = $_SESSION['nombre'] ?? '';
        $newNombre = $nombre !== '' ? $nombre : $currentNombre;
        $newApellido = $apellido !== '' ? $apellido : '';
        $repo->updateUsuarioNombreApellido($id_usuario, $newNombre, $newApellido);
        $_SESSION['nombre'] = $newNombre;
    }

    // actualizar descripcion del proveedor (si se envió)
    if ($descripcion !== '') {
        try {
            $okDesc = $repo->updateProveedorDescripcionByUsuarioId($id_usuario, $descripcion);
            if (!$okDesc) {
                $_SESSION['perfil_error'] = 'No se pudo guardar la descripción del perfil.';
            }
        } catch (Throwable $e) {
            error_log("perfil_proveedor.php updateProveedorDescripcion error: " . $e->getMessage());
            $_SESSION['perfil_error'] = 'Error al guardar la descripción del perfil.';
        }
    }

    // subir foto proveedor: guardamos en usuario.foto (BLOB) SOLO si NO tiene foto
    if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        if ($alreadyHasFoto) {
            $_SESSION['perfil_error'] = 'No puedes cambiar la foto una vez subida.';
        } else {
            $file = $_FILES['foto'];
            $tmp = $file['tmp_name'];
            $fileSize = filesize($tmp) ?: 0;

            // Obtener max_allowed_packet del servidor MySQL (si se puede)
            $maxAllowed = 0;
            try {
                $res = $db->getConnection()->query("SHOW VARIABLES LIKE 'max_allowed_packet'");
                if ($res) {
                    $row = $res->fetch_assoc();
                    $maxAllowed = isset($row['Value']) ? (int)$row['Value'] : 0;
                }
            } catch (Throwable $e) {
                $maxAllowed = 0;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp);
            finfo_close($finfo);
            $allowed = ['image/jpeg','image/png','image/webp'];

            if (in_array($mime, $allowed, true)) {
                $data = file_get_contents($tmp);

                if ($maxAllowed > 0 && $fileSize > ($maxAllowed - 1024)) {
                    $img = @imagecreatefromstring($data);
                    if ($img !== false) {
                        $w = imagesx($img);
                        $h = imagesy($img);
                        $maxDim = 1200;
                        if ($w > $maxDim || $h > $maxDim) {
                            $ratio = $w / $h;
                            if ($w >= $h) {
                                $nw = $maxDim;
                                $nh = (int)($maxDim / $ratio);
                            } else {
                                $nh = $maxDim;
                                $nw = (int)($maxDim * $ratio);
                            }
                        } else {
                            $nw = (int)($w * 0.75);
                            $nh = (int)($h * 0.75);
                        }
                        $new = imagecreatetruecolor(max(1,$nw), max(1,$nh));
                        if ($mime === 'image/png' || $mime === 'image/webp') {
                            imagealphablending($new, false);
                            imagesavealpha($new, true);
                        }
                        imagecopyresampled($new, $img, 0,0,0,0, $nw, $nh, $w, $h);
                        ob_start();
                        if ($mime === 'image/png') {
                            imagepng($new, null, 6);
                            $newData = ob_get_clean();
                            $newMime = 'image/png';
                        } else {
                            imagejpeg($new, null, 85);
                            $newData = ob_get_clean();
                            $newMime = 'image/jpeg';
                        }
                        imagedestroy($img);
                        imagedestroy($new);
                        if ($maxAllowed > 0 && strlen($newData) > ($maxAllowed - 1024)) {
                            ob_start();
                            imagejpeg(imagecreatefromstring($newData), null, 70);
                            $tmpData = ob_get_clean();
                            if ($tmpData && strlen($tmpData) < strlen($newData)) {
                                $newData = $tmpData;
                                $newMime = 'image/jpeg';
                            }
                        }
                        $data = $newData;
                        $mime = $newMime;
                    } else {
                        $_SESSION['perfil_error'] = 'La imagen es demasiado grande para subirla. Reduzca el tamaño o aumente max_allowed_packet en MySQL.';
                    }
                }

                try {
                    $ok = $repo->updateUsuarioFoto($id_usuario, $data, $mime);
                    if (!$ok) {
                        $_SESSION['perfil_error'] = 'Error al guardar la foto (es posible que ya exista una y no se pueda reemplazar).';
                    }
                } catch (Throwable $e) {
                    error_log("perfil_proveedor.php updateUsuarioFoto error: " . $e->getMessage());
                    $_SESSION['perfil_error'] = 'Error al guardar la foto.';
                }
            } else {
                error_log("perfil_proveedor.php: tipo de archivo no permitido: " . $mime);
            }
        }
    }

    echo "<script>window.location.href='perfil_proveedor.php';</script>";
    exit;
}

// GET: datos del proveedor
$perfil = $repo->getProveedorByUsuarioId($id_usuario);
if (empty($perfil)) {
    header('Location: perfil.php');
    exit;
}
$id_proveedor = (int) $perfil['id_proveedor'];

// Obtener últimos servicios del proveedor (sin cambiar lógica)
$servicios = [];
if (method_exists($servRepo, 'obtenerServiciosPorProveedor')) {
    $res = $servRepo->obtenerServiciosPorProveedor($id_proveedor, 999, 0);
    if ($res && $res->num_rows > 0) {
        while ($r = $res->fetch_assoc()) {
            // usar endpoint servicio_imagen.php para la imagen de cada servicio
            $r['imagen'] = 'servicio_imagen.php?id_servicio=' . (int)$r['id_servicio'];
            $servicios[] = $r;
        }
    }
}

// Resolver foto del proveedor usando usuario_foto.php
$perfil['foto'] = 'usuario_foto.php?id_usuario=' . $id_usuario;

// Obtener estadísticas del proveedor
$statsRepo = new ProveedorEstadisticasRepository($db);
$estadisticas = $statsRepo->getEstadisticas($id_proveedor);

include __DIR__ . '/perfil_proveedor.html';