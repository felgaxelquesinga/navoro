<?php
session_start();
require_once __DIR__ . '/../src/Controlador_servicio_detalle.php';

$ctrl = new Controlador_servicio_detalle();

// validar id_servicio en GET
$id_servicio = isset($_GET['id_servicio']) ? (int)$_GET['id_servicio'] : 0;
if ($id_servicio <= 0) {
    header('Location: servicios.php');
    exit;
}

$servicio = $ctrl->obtenerDetalle($id_servicio);
if (!$servicio) {
    header('Location: servicios.php');
    exit;
}

// resolver imagen principal: preferimos endpoint que sirve desde BD
$imagenPrincipal = 'servicio_imagen.php?id_servicio=' . $id_servicio;

// helpers
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function formatoPrecio($valor) {
    if ($valor === null || $valor === '' || floatval($valor) == 0) return 'A convenir';
    return '$' . number_format((float)$valor, 2, ',', '.');
}

$esCliente = (isset($_SESSION['rol']) && $_SESSION['rol'] === 'cliente');
$esProveedorPropio = false;
if (isset($_SESSION['id_usuario']) && isset($servicio['usuario_proveedor_id'])) {
    $esProveedorPropio = ((int)$_SESSION['id_usuario'] === (int)$servicio['usuario_proveedor_id']);
}

// obtener id_proveedor del servicio (para enviar en la solicitud)
$id_proveedor_servicio = isset($servicio['id_proveedor']) ? (int)$servicio['id_proveedor'] : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= e($servicio['titulo']) ?> — Navoro</title>
  <link rel="stylesheet" href="css/base2.css" />
  <link rel="stylesheet" href="css/nav.css" />
  <link rel="stylesheet" href="css/servicios.css" />
  <link rel="stylesheet" href="css/ver_servicio1.css" />
</head>
<body>
  <header class="header">
    <div class="container header-content">
      <div class="logo">
        <img src="imgs/navorologo.svg" alt="Navoro Logo">
        <span class="logo-text">Navoro</span>
      </div>
      <nav class="nav" aria-label="Principal">
        <form class="search-form" action="busqueda.php" method="get">
          <input name="buscar" type="text" placeholder="Buscar servicios..." />
          <button type="submit" class="search-btn">🔍</button>
        </form>
        <div class="nav-links">
          <a href="index.html">Inicio</a>
          <a href="servicios.php" class="active">Servicios</a>
          <a href="publicar.html">Publicar</a>
          <a href="mensajes.html">Mensajes</a>
          <a href="perfil.html">Perfil</a>
          <a href="contacto.html">Contacto</a>
        </div>
      </nav>
      <div class="nav-right">
        <a id="btnSesion" class="btn-login" href="login.html">Iniciar sesión</a>
      </div>
      <div class="menu-toggle" id="menu-toggle"><span></span><span></span><span></span></div>
    </div>
  </header>

  <main class="container servicio-detalle-wrap">
    <a href="servicios.php" class="volver-link">← Volver a servicios</a>

    <div class="detalle-grid">
      <section class="galeria">
        <div class="imagen-principal">
          <img src="<?= e($imagenPrincipal) ?>" alt="<?= e($servicio['titulo']) ?>" onerror="this.src='imgs/default-item.png'">
        </div>
      </section>

      <aside class="panel-datos">
        <h1 class="titulo"><?= e($servicio['titulo']) ?></h1>
        <div class="meta">
          <span class="categoria"><?= e(ucfirst((string)$servicio['categoria'])) ?></span>
          <span class="separador">•</span>
          <span class="fecha"><?= e(date('d/m/Y', strtotime($servicio['fecha_publicacion'] ?? date('Y-m-d')))) ?></span>
        </div>

        <div class="precio"><?= formatoPrecio($servicio['precio']) ?></div>

        <div class="acciones-principales">
          <?php if ($esCliente): ?>
            <!-- Botón que abre modal de solicitud (funciona igual que el de la sección servicios) -->
            <button id="btnSolicitar" class="servicio-btn btn-solicitar"
              data-id="<?= (int)$id_servicio ?>"
              data-id-proveedor="<?= $id_proveedor_servicio ?>">
              Solicitar servicio
            </button>
          <?php else: ?>
            <a class="servicio-btn disabled" href="login.html">Iniciar sesión como cliente</a>
          <?php endif; ?>

          <?php if ($esProveedorPropio): ?>
            <a class="btn secondary" href="editar_servicio.php?id_servicio=<?= (int)$id_servicio ?>">Editar</a>
            <a class="btn" style="background:#dc3545;margin-left:8px;"
              href="eliminar_servicio.php?id_servicio=<?= (int)$id_servicio ?>"
              onclick="return confirm('¿Eliminar servicio?')">Eliminar</a>
          <?php endif; ?>
        </div>

        <div class="datos-rapidos card">
          <dl>
            <dt>Zona</dt>
            <dd>
              <?php if (!empty($servicio['zona_maps_url'])): ?>
                <a href="<?= e($servicio['zona_maps_url']) ?>" target="_blank">
                  <?= e($servicio['zona'] ?: 'Ver en Google Maps') ?>
                </a>
              <?php else: ?>
                <?= e($servicio['zona'] ?: 'No especificada') ?>
              <?php endif; ?>
            </dd>

            <dt>Departamento</dt>
            <dd><?= e($servicio['departamento'] ?: 'No especificado') ?></dd>

            <dt>Horario</dt>
            <dd><?= e(($servicio['Horainicio'] ?? '08:00') . ' - ' . ($servicio['Horafinal'] ?? '18:00')) ?></dd>
          </dl>
        </div>

        <div class="proveedor card">
          <h4>Proveedor</h4>
          <div class="prov-info">
            <!-- ENLACE A PERFIL PÚBLICO: ahora usamos clases definidas en CSS (no inline) -->
            <div class="prov-nombre">
              <a class="prov-link" href="perfil_proveedor_publico.php?id_proveedor=<?= (int)$id_proveedor_servicio ?>" title="Ver perfil público del proveedor">
                <?= e($servicio['proveedor_nombre']) ?>
              </a>
              <span class="prov-hint" aria-hidden="true">· <a href="perfil_proveedor_publico.php?id_proveedor=<?= (int)$id_proveedor_servicio ?>">Ver perfil</a></span>
            </div>
            <div class="prov-email">
              <a href="mailto:<?= e($servicio['proveedor_email']) ?>">
                <?= e($servicio['proveedor_email']) ?>
              </a>
            </div>
          </div>
        </div>
      </aside>

      <section class="descripcion-completa">
        <h2>Descripción</h2>
        <p><?= nl2br(e($servicio['descripcion'] ?? '(sin descripción)')) ?></p>

        <hr>

        <h3>Detalles</h3>
        <table class="detalles-table">
          <tbody>
            <tr><th>Categoría</th><td><?= e($servicio['categoria']) ?></td></tr>
            <tr><th>Título</th><td><?= e($servicio['titulo']) ?></td></tr>
            <tr>
              <th>Zona</th>
              <td>
                <?php if (!empty($servicio['zona_maps_url'])): ?>
                  <a href="<?= e($servicio['zona_maps_url']) ?>" target="_blank">
                    <?= e($servicio['zona'] ?: 'Ver en Google Maps') ?>
                  </a>
                <?php else: ?>
                  <?= e($servicio['zona'] ?: '—') ?>
                <?php endif; ?>
              </td>
            </tr>
            <tr><th>Precio</th><td><?= formatoPrecio($servicio['precio']) ?></td></tr>
            <tr><th>Fecha de publicación</th><td><?= e($servicio['fecha_publicacion']) ?></td></tr>
            <tr><th>Horario</th><td><?= e(($servicio['Horainicio'] ?? '08:00') . ' - ' . ($servicio['Horafinal'] ?? '18:00')) ?></td></tr>
            <tr><th>Departamento</th><td><?= e($servicio['departamento'] ?: '—') ?></td></tr>
          </tbody>
        </table>
      </section>
    </div>
  </main>

  <!-- Modal ligero para enviar solicitud (usa clases definidas en ver_servicio.css) -->
  <div id="modalSolicitud" class="modal-overlay" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal-card" role="document">
      <button class="modal-close" id="modalClose" aria-label="Cerrar">✕</button>
      <h4 id="modalTitle">Enviar solicitud</h4>
      <form id="formSolicitud" class="modal-form" novalidate>
        <input type="hidden" name="id_servicio" id="modal_id_servicio" value="">
        <input type="hidden" name="id_proveedor" id="modal_id_proveedor" value="">
        <div class="field" style="margin-top:8px;">
          <label for="solicitudComentario">Comentario</label>
          <textarea id="solicitudComentario" name="comentario" placeholder="Escribe tu mensaje para el proveedor..." required></textarea>
        </div>
        <div class="modal-actions">
          <button type="button" class="servicio-btn secondary" id="btnCancelarSolicitud">Cancelar</button>
          <button type="submit" class="servicio-btn" id="btnEnviarSolicitud">Enviar solicitud</button>
        </div>
        <div class="mensaje-solicitud" id="mensajeSolicitud" aria-live="polite"></div>
      </form>
    </div>
  </div>

  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div>Navoro &copy; 2025</div>
        <div>Soporte · Privacidad · Términos</div>
      </div>
    </div>
  </footer>

<script>
  // menú y sesión (igual que en otras páginas)
  const toggle = document.getElementById('menu-toggle');
  const navLinks = document.querySelector('.nav-links');
  toggle?.addEventListener('click', () => navLinks?.classList.toggle('active'));

  const btn = document.getElementById('btnSesion');
  if (btn) {
    if (localStorage.getItem('usuarioLogueado')) {
      btn.textContent = "Cerrar sesión";
      btn.href = "logout.php";
      btn.classList.add('signed');
    } else {
      btn.textContent = "Iniciar sesión";
      btn.href = "login.html";
      btn.classList.remove('signed');
    }
  }

  // Modal solicitud (funcionalidad) - sin cambios en la lógica
  (function(){
    const btnSolicitar = document.getElementById('btnSolicitar');
    const modal = document.getElementById('modalSolicitud');
    const modalClose = document.getElementById('modalClose');
    const btnCancelar = document.getElementById('btnCancelarSolicitud');
    const form = document.getElementById('formSolicitud');
    const idServicioInput = document.getElementById('modal_id_servicio');
    const idProveedorInput = document.getElementById('modal_id_proveedor');
    const comentarioInput = document.getElementById('solicitudComentario');
    const mensajeEl = document.getElementById('mensajeSolicitud');

    function openModal(id_servicio, id_proveedor) {
      idServicioInput.value = id_servicio || '';
      idProveedorInput.value = id_proveedor || '';
      comentarioInput.value = '';
      mensajeEl.textContent = '';
      modal.style.display = 'grid';
      modal.setAttribute('aria-hidden', 'false');
      comentarioInput.focus();
      setTimeout(() => { try { window.scrollTo({ top: 0, behavior: 'smooth' }); } catch(e) {} }, 40);
    }
    function closeModal() {
      modal.style.display = 'none';
      modal.setAttribute('aria-hidden', 'true');
    }

    btnSolicitar?.addEventListener('click', function(e){
      e.preventDefault();
      const id_s = this.dataset.id || this.getAttribute('data-id');
      const id_p = this.dataset.idProveedor || this.getAttribute('data-id-proveedor') || '';
      openModal(id_s, id_p);
    });

    modalClose.addEventListener('click', closeModal);
    btnCancelar.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e){
      if (e.target === modal) closeModal();
    });

    form.addEventListener('submit', async function(e){
      e.preventDefault();
      mensajeEl.textContent = '';
      const id_servicio = idServicioInput.value ? parseInt(idServicioInput.value, 10) : 0;
      const id_proveedor = idProveedorInput.value ? parseInt(idProveedorInput.value, 10) : 0;
      const comentario = comentarioInput.value.trim();

      if (!id_servicio || !id_proveedor) {
        mensajeEl.style.color = 'red';
        mensajeEl.textContent = 'Datos inválidos (falta id servicio/proveedor).';
        return;
      }
      if (comentario === '') {
        mensajeEl.style.color = 'red';
        mensajeEl.textContent = 'Por favor escribe un comentario para el proveedor.';
        comentarioInput.focus();
        return;
      }

      try {
        document.getElementById('btnEnviarSolicitud').disabled = true;
        mensajeEl.style.color = '#333';
        mensajeEl.textContent = 'Enviando...';

        const body = new FormData();
        body.append('id_servicio', String(id_servicio));
        body.append('id_proveedor', String(id_proveedor));
        body.append('comentario', comentario);

        const res = await fetch('solicitar.php', { method: 'POST', credentials: 'same-origin', body });
        const texto = await res.text();

        if (!res.ok) {
          mensajeEl.style.color = 'red';
          mensajeEl.textContent = texto || 'Error al enviar la solicitud';
        } else {
          if (texto.toLowerCase().includes('correctamente') || texto.toLowerCase().includes('enviada')) {
            mensajeEl.style.color = 'green';
            mensajeEl.textContent = 'Solicitud enviada. Gracias.';
            setTimeout(() => {
              closeModal();
            }, 1100);
          } else {
            mensajeEl.style.color = 'red';
            mensajeEl.textContent = texto || 'Error al enviar la solicitud';
          }
        }
      } catch (err) {
        console.error(err);
        mensajeEl.style.color = 'red';
        mensajeEl.textContent = 'Error de conexión al enviar la solicitud.';
      } finally {
        document.getElementById('btnEnviarSolicitud').disabled = false;
      }
    });
  })();
</script>

</body>
</html>