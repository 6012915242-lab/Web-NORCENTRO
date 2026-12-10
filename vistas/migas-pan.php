<?php

use App\Configuracion\Herramientas;

$nombrePaginas = [
    'inicio' => 'Inicio',
    'catalogo' => 'Catálogo',
    'ofertas' => 'Ofertas',
    'contacto' => 'Contacto',
    'privacidad' => 'Privacidad de datos',
    'login' => 'Iniciar sesión',
    'moto' => 'Detalle de motocicleta',
    'compra' => 'Compra',
    'compra_credito' => 'Compra a crédito',
    'dashboard' => 'Panel de gestión',
    'usuarios' => 'Gestionar usuarios',
    'motos' => 'Gestionar motos',
    'clientes' => 'Clientes',
    'inventario' => 'Inventario',
    'ventas' => 'Ventas',
    'creditos' => 'Créditos y cuotas',
    'cambiar_clave' => 'Cambiar contraseña',
    'acceso_denegado' => 'Acceso denegado'
];

$modulosPanel = [
    'usuarios',
    'motos',
    'clientes',
    'inventario',
    'ventas',
    'creditos',
    'cambiar_clave'
];

$migas = [
    [
        'nombre' => 'Inicio',
        'enlace' => 'index.php?page=inicio'
    ]
];

if ($pagina === 'moto') {

    $migas[] = [
        'nombre' => 'Catálogo',
        'enlace' => 'index.php?page=catalogo'
    ];

    if (isset($motoDetalle['marca'], $motoDetalle['modelo'])) {

        $nombrePaginas['moto'] =
            $motoDetalle['marca'] . ' ' .
            $motoDetalle['modelo'];
    }
}

if ($pagina === 'compra' || $pagina === 'compra_credito') {

    $migas[] = [
        'nombre' => 'Catálogo',
        'enlace' => 'index.php?page=catalogo'
    ];
}

if ($usuarioActual && in_array($pagina, $modulosPanel, true)) {

    $migas[] = [
        'nombre' => 'Panel',
        'enlace' => 'index.php?page=dashboard'
    ];
}

if ($pagina !== 'inicio') {

    $migas[] = [
        'nombre' => $nombrePaginas[$pagina] ?? 'Página',
        'enlace' => null
    ];
}

?>

<?php if ($pagina !== 'inicio'): ?>

    <nav class="nc-migas" aria-label="Ruta de navegación">

        <ol>

            <?php foreach ($migas as $indice => $miga): ?>

                <li>

                    <?php if ($miga['enlace'] !== null): ?>

                        <a href="<?= Herramientas::escaparHtml($miga['enlace']) ?>"
                            class="<?= $indice === 0 ? 'migas-inicio' : '' ?>">

                            <?php if ($indice === 0): ?>

                                <svg viewBox="0 0 24 24"
                                    aria-hidden="true">

                                    <path d="M3 10l9-7 9 7"/>
                                    <path d="M5 9v12h14V9"/>
                                    <path d="M9 21v-8h6v8"/>

                                </svg>

                            <?php endif; ?>

                            <?= Herramientas::escaparHtml($miga['nombre']) ?>

                        </a>

                    <?php else: ?>

                        <span class="pagina-actual"
                            aria-current="page">

                            <?= Herramientas::escaparHtml($miga['nombre']) ?>

                        </span>

                    <?php endif; ?>

                </li>

            <?php endforeach; ?>

        </ol>

    </nav>

<?php endif; ?>