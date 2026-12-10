<?php
// Plantilla principal
use App\Configuracion\Herramientas;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Sistema web Norcentro para motocicletas, clientes, ventas, créditos y ofertas.">

  <title><?= Herramientas::escaparHtml($titulo) ?></title>

  <link rel="stylesheet" href="css/styles.css?v=20261209-privacidad">
  <link rel="stylesheet" href="css/asistente.css?v=20261208-movil">
  <link rel="stylesheet" href="css/mejoras-compra.css?v=1">
  <link rel="stylesheet" href="css/details.css?v=20261103-gallery-fix">
  <link rel="stylesheet" href="css/listing.css?v=20261209-stock-ofertas">
  <link rel="stylesheet" href="css/responsive.css?v=20261208-menu">
  <link rel="stylesheet" href="css/cabecera.css?v=20261209-3">
  <link rel="stylesheet" href="css/portada-movil.css?v=20261209-3">
  <link rel="stylesheet" href="css/pie.css?v=20261209-3">
  <link rel="stylesheet" href="css/pie-pagina.css?v=20261209-3">
  <link rel="stylesheet" href="css/panel-movil.css?v=20261209-2">

  <link rel="icon" type="image/png" sizes="32x32" href="img/brand/norcentro-emblema-32.png">
  <link rel="apple-touch-icon" href="img/brand/norcentro-emblema-192.png">

  <?php if ($pagina === 'catalogo'): ?>
    <link rel="stylesheet" href="css/catalogo-moderno.css?v=2">
  <?php endif; ?>

  <?php if ($pagina === 'dashboard' && isset($analitica)): ?>
    <link rel="stylesheet" href="css/dashboard-smart.css?v=3">
  <?php endif; ?>

  <link rel="stylesheet" href="css/mobile-first.css?v=20261210-1">
  <link rel="stylesheet" href="css/volver-arriba.css?v=1">
  <link rel="stylesheet" href="css/cargando.css?v=1">
  <link rel="stylesheet" href="css/seguridad-clave.css?v=1">
  <link rel="stylesheet" href="css/contador-caracteres.css?v=1">
  <link rel="stylesheet" href="css/confirmacion.css?v=1">
  <link rel="stylesheet" href="css/conexion.css?v=1">
  <link rel="stylesheet" href="css/migas-pan.css?v=1">
</head>

<body class="page-<?= Herramientas::escaparHtml($pagina) ?><?= $mensajeError ? ' page-error' : '' ?>">

<?php
$mostrarCarrito = !$usuarioActual || in_array($pagina, [
    'inicio',
    'catalogo',
    'ofertas',
    'moto'
], true);

$enlacesPrincipales = [
    'inicio' => 'Inicio',
    'catalogo' => 'Catálogo',
    'ofertas' => 'Ofertas',
    'contacto' => 'Contacto'
];

$paginaActivaMenu = $pagina === 'moto' ? 'catalogo' : $pagina;
?>

<header class="topbar nc-header" data-nc-header>

  <a class="brand" href="index.php?page=inicio" aria-label="NORCENTRO, ir al inicio">
    <img class="brand-logo"
        src="img/brand/norcentro_logo_completo.jpg"
        alt="NORCENTRO · El poder en movimiento"
        width="220"
        height="60">

    <img class="brand-emblema"
        src="img/brand/norcentro-emblema-96.png"
        alt="NORCENTRO"
        width="44"
        height="44">
  </a>

  <nav class="main-nav" id="nc-menu" aria-label="Menú principal">

    <?php foreach ($enlacesPrincipales as $clavePagina => $textoEnlace): ?>

      <a href="index.php?page=<?= $clavePagina ?>"<?= $paginaActivaMenu === $clavePagina ? ' aria-current="page"' : '' ?>>
        <?= $textoEnlace ?>
      </a>

    <?php endforeach; ?>

    <div class="nc-menu-sesion">

      <?php if ($usuarioActual): ?>

        <span class="nc-menu-usuario">
          <?= Herramientas::escaparHtml($usuarioActual['nombre']) ?>
          <small>
            <?= Herramientas::escaparHtml($usuarioActual['rol']) ?>
          </small>
        </span>

        <a href="index.php?page=dashboard">Ir al panel</a>

        <a href="index.php?page=cambiar_clave">
          Cambiar mi contraseña
        </a>

        <form method="post"
              class="inline-form"
              data-titulo="Cerrar sesión"
              data-confirmacion-personalizada="¿Estás seguro de que deseas cerrar tu sesión?"
              data-boton="Cerrar sesión">

          <?= Herramientas::campoCsrf() ?>

          <input type="hidden"
                name="action"
                value="cerrar_sesion">

          <button type="submit" class="link-button">
            Cerrar sesión
          </button>

        </form>

      <?php else: ?>

        <a class="nc-menu-login"
          href="index.php?page=login"<?= $pagina === 'login' ? ' aria-current="page"' : '' ?>>
          Iniciar sesión
        </a>

      <?php endif; ?>

    </div>

  </nav>

  <div class="top-action">

    <?php if ($mostrarCarrito): ?>

      <button type="button"
              class="cart-trigger"
              id="cart-toggle"
              aria-haspopup="dialog"
              aria-label="Abrir carrito">

        <svg class="nc-icono"
            viewBox="0 0 16 16"
            aria-hidden="true"
            focusable="false">

          <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .49.598l-1 5a.5.5 0 0 1-.465.401l-9.397.472L4.415 11H13a.5.5 0 0 1 0 1H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5M3.102 4l.84 4.479 9.144-.459L13.89 4zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4m7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4m-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2m7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>

        </svg>

        <span class="nc-texto-carrito">Carrito</span>
        <span class="nc-contador" data-cart-count>0</span>

      </button>

    <?php endif; ?>

    <?php if ($usuarioActual): ?>

      <a class="nc-escritorio" href="index.php?page=dashboard">
        Panel
      </a>

      <a class="user-chip nc-escritorio"
        href="index.php?page=cambiar_clave"
        title="Cambiar mi contraseña">

        <?= Herramientas::escaparHtml($usuarioActual['nombre']) ?> ·
        <?= Herramientas::escaparHtml($usuarioActual['rol']) ?>

      </a>

      <form method="post"
            class="inline-form nc-escritorio"
            data-titulo="Cerrar sesión"
            data-confirmacion-personalizada="¿Estás seguro de que deseas cerrar tu sesión?"
            data-boton="Salir">

        <?= Herramientas::campoCsrf() ?>

        <input type="hidden"
              name="action"
              value="cerrar_sesion">

        <button type="submit" class="link-button">
          Salir
        </button>

      </form>

    <?php else: ?>

      <a class="nc-escritorio" href="index.php?page=login">
        Iniciar sesión
      </a>

    <?php endif; ?>

    <button type="button"
            class="nc-menu-boton"
            aria-controls="nc-menu"
            aria-expanded="false"
            aria-label="Abrir menú"
            data-nc-menu-boton>

      <span></span>
      <span></span>
      <span></span>

    </button>

  </div>

</header>

<?php
if ($mostrarCarrito) {
    require __DIR__ . '/carrito.php';
}
?>

<?php if ($mensajeError): ?>

  <main class="container page-error-message">

    <div class="notice error">
      <strong>No se pudo cargar la aplicación.</strong><br>
      <?= Herramientas::escaparHtml($mensajeError) ?>
    </div>

  </main>

<?php else: ?>

  <?php if ($aviso): ?>

    <div class="toast <?= Herramientas::escaparHtml($aviso[0]) ?>" role="status">
      <?= Herramientas::escaparHtml($aviso[1]) ?>
    </div>

  <?php endif; ?>

  <?php
  $paginasSinPanelLateral = [
      'inicio',
      'catalogo',
      'ofertas',
      'contacto',
      'privacidad',
      'login',
      'moto',
      'compra',
      'compra_credito',
      'acceso_denegado'
  ];

  // Mostrar ofertas en el panel si tiene permiso.
  if ($usuarioActual && $usuarioPuede('ofertas.gestionar')) {
      $paginasSinPanelLateral = array_values(
          array_diff($paginasSinPanelLateral, ['ofertas'])
      );
  }
  ?>

  <?php if ($usuarioActual && in_array($pagina, $paginasSinPanelLateral, true) && $pagina !== 'login'): ?>

    <div class="nc-volver-panel">

      <span>
        Sesión de <?= Herramientas::escaparHtml($usuarioActual['nombre']) ?>
      </span>

      <a href="index.php?page=dashboard">
        <span aria-hidden="true">←</span>
        Volver a mi panel
      </a>

    </div>

  <?php endif; ?>

  <?php if ($usuarioActual && !in_array($pagina, $paginasSinPanelLateral, true)): ?>

    <div class="app-shell<?= $pagina === 'dashboard' && isset($analitica) ? ' smart-shell' : '' ?>">

      <aside class="sidebar">

        <?php if ($pagina === 'dashboard' && isset($analitica)): ?>

          <div class="smart-brand">
            NORCENTRO <b>SMART</b>
          </div>

        <?php endif; ?>

        <div class="side-label">
          Área privada · <?= Herramientas::escaparHtml($usuarioActual['rol']) ?>
        </div>

        <a href="index.php?page=dashboard"
            class="<?= $pagina === 'dashboard' ? 'active' : '' ?>">

          <span class="side-icon" aria-hidden="true">

            <svg viewBox="0 0 24 24">
              <rect x="3" y="3" width="8" height="8" rx="1"/>
              <rect x="14" y="3" width="7" height="5" rx="1"/>
              <rect x="14" y="11" width="7" height="10" rx="1"/>
              <rect x="3" y="14" width="8" height="7" rx="1"/>
            </svg>

          </span>

          <span>
            <?= isset($analitica) ? 'Dashboard inteligente' : 'Mi panel' ?>
          </span>

        </a>

        <?php if ($usuarioPuede('usuarios.gestionar')): ?>

          <a href="index.php?page=usuarios"
            class="<?= $pagina === 'usuarios' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <circle cx="9" cy="8" r="3"/>
                <path d="M3.5 20v-1.5a5.5 5.5 0 0 1 11 0V20zM18 9v6m-3-3h6"/>
              </svg>

            </span>

            <span>Gestionar usuarios</span>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('motos.gestionar')): ?>

          <a href="index.php?page=motos"
            class="<?= $pagina === 'motos' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <circle cx="6" cy="17" r="3"/>
                <circle cx="18" cy="17" r="3"/>
                <path d="m6 17 4-7h4l4 7M9 13h7m-5-3-2-3H6m9 6 2-3h2"/>
              </svg>

            </span>

            <span>Gestionar motos</span>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('clientes.gestionar')): ?>

          <a href="index.php?page=clientes"
            class="<?= $pagina === 'clientes' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <circle cx="9" cy="8" r="3"/>
                <path d="M3.5 20v-1.5a5.5 5.5 0 0 1 11 0V20zM16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8V20"/>
              </svg>

            </span>

            <span>Clientes</span>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('inventario.gestionar')): ?>

          <a href="index.php?page=inventario"
            class="<?= $pagina === 'inventario' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10M7.5 5l9 4"/>
              </svg>

            </span>

            <span>Inventario</span>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('ventas.registrar')): ?>

          <a href="index.php?page=ventas"
            class="<?= $pagina === 'ventas' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/>
                <path d="M16 6h4v4"/>
              </svg>

            </span>

            <span>Ventas</span>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('creditos.revisar')): ?>

          <a href="index.php?page=creditos"
            class="<?= $pagina === 'creditos' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3.5 2"/>
              </svg>

            </span>

            <span>Créditos y cuotas</span>

            <?php if (($solicitudesCreditoPendientes ?? 0) > 0): ?>

              <span class="sidebar-count"
                    aria-label="<?= (int) $solicitudesCreditoPendientes ?> solicitudes por revisar">

                <?= (int) $solicitudesCreditoPendientes ?>

              </span>

            <?php endif; ?>

          </a>

        <?php endif; ?>

        <?php if ($usuarioPuede('ofertas.gestionar')): ?>

          <a href="index.php?page=ofertas"
            class="<?= $pagina === 'ofertas' ? 'active' : '' ?>">

            <span class="side-icon" aria-hidden="true">

              <svg viewBox="0 0 24 24">
                <path d="M20 13 12 21 3 12V4h8z"/>
                <circle cx="7.5" cy="8" r="1"/>
              </svg>

            </span>

            <span>Gestionar ofertas</span>

          </a>

        <?php endif; ?>

        <?php if ($pagina === 'dashboard' && isset($analitica)): ?>

          <div class="smart-side-section">
            Inteligencia empresarial
          </div>

          <a href="#rendimiento">
            <span class="side-icon">↗</span>
            Análisis comercial
          </a>

          <a href="#inventario-smart">
            <span class="side-icon">▣</span>
            Estado del inventario
          </a>

          <a href="#alertas-smart">
            <span class="side-icon">!</span>
            Centro de alertas
          </a>

          <a href="#ranking-smart">
            <span class="side-icon">≡</span>
            Ranking de ventas
          </a>

        <?php endif; ?>

        <div class="side-foot">

          <?= $usuarioPuede('motos.gestionar') ? 'Administración completa' : 'Atención y ventas' ?> · NORCENTRO

        </div>

      </aside>

      <main class="workspace">

    <?php require __DIR__ . '/migas-pan.php'; ?>

    <?php require $vista; ?>

</main>

    </div>

<?php else: ?>

    <?php require __DIR__ . '/migas-pan.php'; ?>

    <?php require $vista; ?>

<?php endif; ?>

<?php endif; ?>

<?php
$pieCompleto = !($usuarioActual && !in_array(
    $pagina,
    $paginasSinPanelLateral ?? [],
    true
));
?>

<footer class="footer nc-pie<?= $pieCompleto ? '' : ' nc-pie-compacto' ?>">

  <?php if ($pieCompleto): ?>

    <div class="nc-pie-contenido">

      <div class="nc-pie-marca">

        <a href="index.php?page=inicio"
          aria-label="NORCENTRO, ir al inicio">

          <img src="img/brand/norcentro-emblema-96.png"
              alt=""
              width="48"
              height="48">

          <span>
            NORCENTRO
            <small>El poder en movimiento</small>
          </span>

        </a>

        <p>
          Motos Bajaj, Yamaha, Suzuki y KTM en Bagua,
          con asesoría personalizada y opciones de crédito.
        </p>

      </div>

      <nav class="nc-pie-columna"
          aria-label="Enlaces del pie de página">

        <h2>Explora</h2>

        <a href="index.php?page=catalogo">Catálogo</a>
        <a href="index.php?page=ofertas">Ofertas</a>
        <a href="index.php?page=contacto">Contacto</a>
        <a href="index.php?page=privacidad">Privacidad de datos</a>

      </nav>

      <div class="nc-pie-columna">

        <h2>Contáctanos</h2>

        <span>
          Jr. Héroes del Cenepa 1499, Bagua, Amazonas
        </span>

        <a href="https://wa.me/51900286035"
          target="_blank"
          rel="noopener">

          WhatsApp: +51 900 286 035

        </a>

        <a href="mailto:ventas@norcentro.com">
          ventas@norcentro.com
        </a>

        <span>Lun a Sáb · 9:00 - 19:00</span>

      </div>

    </div>

  <?php endif; ?>

  <div class="nc-pie-legal">

    <span>© <?= date('Y') ?> Norcentro S.A.C.</span>

    <span>
      Precios y disponibilidad sujetos a confirmación.
    </span>

    <?php if (!$pieCompleto): ?>

      <a href="index.php?page=privacidad">
        Privacidad de datos
      </a>

    <?php endif; ?>

  </div>

</footer>

<?php if (in_array($pagina, ['inicio', 'catalogo', 'ofertas', 'contacto', 'moto'], true)): ?>

  <?php require __DIR__ . '/asistente.php'; ?>

  <script src="js/asistente.js?v=20261209-seguridad-api" defer></script>

<?php endif; ?>

<script src="js/app.js?v=20261209-stock-ofertas" defer></script>
<script src="js/cabecera.js?v=20261209-2" defer></script>
<script src="js/cart.js?v=20261209-seguridad-api" defer></script>

<?php if ($pagina === 'catalogo'): ?>

  <script src="js/busqueda-catalogo.js?v=20261209-seguridad-api" defer></script>

<?php endif; ?>

<?php if ($pagina === 'ofertas'): ?>

  <script src="js/busqueda-ofertas.js?v=1" defer></script>

<?php endif; ?>

<?php if ($pagina === 'compra'): ?>

  <script src="js/order-status.js?v=20261209-seguridad-api" defer></script>

<?php endif; ?>

<?php if ($pagina === 'compra_credito'): ?>

  <script src="js/credit-checkout.js?v=20261209-seguridad-api" defer></script>

<?php endif; ?>

<?php if ($pagina === 'motos'): ?>

  <script src="js/admin-motos.js?v=20261103-gallery-admin" defer></script>

<?php endif; ?>

<?php if ($pagina === 'clientes'): ?>

  <script src="js/consulta-dni.js?v=20261209-seguridad-api" defer></script>

<?php endif; ?>

<!-- Botón para volver arriba -->
<button type="button"
        id="volver-arriba"
        class="volver-arriba"
        title="Volver arriba"
        aria-label="Volver arriba">

    &#8593;

</button>

<!-- Ventana de confirmación -->
<dialog class="ventana-confirmacion"
        id="ventana-confirmacion"
        aria-labelledby="confirmacion-titulo"
        aria-describedby="confirmacion-mensaje">

    <div class="confirmacion-contenido">

        <div class="confirmacion-icono" aria-hidden="true">
            !
        </div>

        <h2 class="confirmacion-titulo"
            id="confirmacion-titulo">

            Confirmar acción

        </h2>

        <p class="confirmacion-mensaje"
          id="confirmacion-mensaje">

            ¿Estás seguro de realizar esta acción?

        </p>

        <div class="confirmacion-botones">

            <button type="button"
                    class="confirmacion-cancelar"
                    id="confirmacion-cancelar">

                Cancelar

            </button>

            <button type="button"
                    class="confirmacion-aceptar"
                    id="confirmacion-aceptar">

                Confirmar

            </button>

        </div>

    </div>

</dialog>

<script src="js/volver-arriba.js?v=1" defer></script>
<script src="js/seguridad-clave.js?v=1" defer></script>
<script src="js/contador-caracteres.js?v=1" defer></script>
<script src="js/confirmacion.js?v=2" defer></script>

<!-- Aviso de conexión -->
<div class="aviso-conexion"
    id="aviso-conexion"
    role="status"
    aria-live="polite"
    hidden>

    <div class="conexion-icono"
        id="conexion-icono"
        aria-hidden="true">
    </div>

    <div class="conexion-contenido">

        <strong class="conexion-titulo"
                id="conexion-titulo">
        </strong>

        <p class="conexion-mensaje"
          id="conexion-mensaje">
        </p>

    </div>

    <button type="button"
            class="cerrar-aviso-conexion"
            id="cerrar-aviso-conexion"
            aria-label="Cerrar aviso">
        &times;
    </button>

</div>

<script src="js/conexion.js?v=1" defer></script>
</body>
</html>