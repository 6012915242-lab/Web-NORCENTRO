
<?php

// Funciones para mostrar los datos de forma segura.
$escapar = function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};

$formatearDinero = function ($valor) {
    return 'S/ ' . number_format((float) $valor, 2, '.', ',');
};

// Datos que llegan desde el controlador.
$datos = $analitica;
$cuotas = $datos['cuotas'];
$inventario = $datos['inventario'];

$totalUnidades = array_sum($inventario);
$solicitudesPendientes = (int) ($solicitudesCreditoPendientes ?? 0);

// Iconos utilizados en el panel.
$iconos = [
    'wallet' => '<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 8h18M16 12h5v4h-5z"/>',
    'bike' => '<circle cx="5" cy="17" r="3"/><circle cx="19" cy="17" r="3"/><path d="m5 17 5-9h4l5 9M9 13h7M11 8 8 5H5"/>',
    'box' => '<path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10"/>',
    'chart' => '<path d="M3 20h18M5 16v-5h4v5M11 16V7h4v9M17 16V3h4v13"/>',
    'users' => '<circle cx="9" cy="7" r="3"/><path d="M3 21v-4a6 6 0 0 1 12 0v4M16 5a3 3 0 0 1 0 6M17 14a5 5 0 0 1 4 5v2"/>',
    'tag' => '<path d="M20 13 12 21 3 12V4h8z"/><circle cx="7.5" cy="8" r="1"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
    'alert' => '<path d="M12 3 2 21h20zM12 9v5M12 17v1"/>',
    'award' => '<circle cx="12" cy="9" r="6"/><path d="m8 14-2 8 6-3 6 3-2-8"/>'
];

$mostrarIcono = function ($nombre) use ($iconos) {
    $contenido = $iconos[$nombre] ?? '';

    return '<svg class="smart-icon" viewBox="0 0 24 24"
        fill="none" stroke="currentColor" stroke-width="1.7"
        stroke-linecap="round" stroke-linejoin="round"
        aria-hidden="true">' . $contenido . '</svg>';
};

// Escala del gráfico de ventas.
$meses = [
    'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun',
    'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'
];

$montos = array_map(
    'floatval',
    array_column($datos['serie'], 'monto')
);

$montoMaximo = max(1, ...$montos);
$escalaGrafico = ceil($montoMaximo / 1000) * 1000;

// Tarjetas que se muestran según los permisos del usuario.
$tarjetas = [];

if ($usuarioPuede('ventas.registrar')) {
    $tarjetas[] = [
        'wallet',
        'Importe de ventas',
        $formatearDinero($datos['monto']),
        'Ventas confirmadas del periodo',
        'ventas'
    ];

    $tarjetas[] = [
        'bike',
        'Ventas confirmadas',
        $datos['ventas'],
        'Operaciones del periodo',
        'ventas'
    ];
}

if ($usuarioPuede('creditos.revisar')) {
    $tarjetas[] = [
        'wallet',
        'Cuotas por cobrar',
        $formatearDinero($cuotas['saldo']),
        'Saldo pendiente actual',
        'creditos'
    ];
}

if ($usuarioPuede('inventario.gestionar')) {
    $tarjetas[] = [
        'box',
        'Stock crítico',
        count($datos['criticos']),
        'Modelos con 0 o 1 unidad',
        'inventario'
    ];
}

// Porcentajes para el gráfico circular del inventario.
$porcentajeDisponible = $totalUnidades > 0
    ? 100 * $inventario['Disponible'] / $totalUnidades
    : 0;

$porcentajeReservado = $totalUnidades > 0
    ? 100 * $inventario['Reservada'] / $totalUnidades
    : 0;

// Información del resumen y sus permisos.
$elementosResumen = [
    ['bike', 'Motocicletas', 'motos', 'Modelos activos'],
    ['users', 'Clientes', 'clientes', 'Registros activos'],
    ['tag', 'Ofertas activas', 'ofertas', 'Dentro de vigencia'],
    ['wallet', 'Créditos activos', 'creditos', 'Financiamientos'],
    ['clock', 'Cuotas pendientes', 'cuotas', 'Incluye vencidas'],
    ['chart', 'Ventas totales', 'ventas', 'Confirmadas']
];

$permisosResumen = [
    'motos' => 'motos.gestionar',
    'clientes' => 'clientes.gestionar',
    'ofertas' => 'ofertas.gestionar',
    'creditos' => 'creditos.revisar',
    'cuotas' => 'creditos.revisar',
    'ventas' => 'ventas.registrar'
];

?>

<div class="smart-dashboard">

    <!-- Encabezado del panel -->
    <header class="smart-head">

        <div>
            <span class="eyebrow">NORCENTRO · ADMINISTRACIÓN</span>

            <h1>Panel de administración</h1>

            <p>Gestiona el catálogo, el inventario y la operación comercial.</p>
        </div>

        <div class="smart-actions">

            <?php if ($usuarioPuede('ventas.registrar')): ?>

                <form method="get" action="index.php">

                    <input type="hidden" name="page" value="dashboard">

                    <label class="smart-sr" for="smart-period">
                        Periodo de ventas
                    </label>

                    <select id="smart-period"
                            name="meses"
                            data-enviar-al-cambiar>

                        <?php foreach ([3, 6, 12] as $cantidad): ?>

                            <option value="<?= $cantidad ?>"
                                <?= $datos['meses'] === $cantidad ? 'selected' : '' ?>>

                                Últimos <?= $cantidad ?> meses

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <noscript>
                        <button type="submit">Aplicar</button>
                    </noscript>

                </form>

                <a class="button primary" href="index.php?page=ventas">
                    + Nueva venta
                </a>

            <?php endif; ?>

        </div>

    </header>


    <!-- Solicitudes de crédito pendientes -->
    <?php if ($solicitudesPendientes > 0 && $usuarioPuede('creditos.revisar')): ?>

        <section class="smart-alert" role="status">

            <?= $mostrarIcono('wallet') ?>

            <div>

                <strong>
                    <?= $solicitudesPendientes ?>
                    solicitud<?= $solicitudesPendientes === 1 ? '' : 'es' ?>
                    de compra a crédito pendiente<?= $solicitudesPendientes === 1 ? '' : 's' ?>.
                </strong>

                <p>
                    Revisa los datos y coordina las condiciones antes de aprobar.
                </p>

            </div>

            <a class="button primary" href="index.php?page=creditos">
                Revisar solicitudes →
            </a>

        </section>

    <?php endif; ?>


    <!-- Indicadores principales -->
    <section class="smart-kpis" aria-label="Indicadores comerciales">

        <?php foreach ($tarjetas as $tarjeta): ?>

            <?php
                [$icono, $titulo, $valor, $descripcion, $pagina] = $tarjeta;
            ?>

            <a class="smart-card smart-kpi smart-kpi-link"
                href="index.php?page=<?= $escapar($pagina) ?>">

                <?= $mostrarIcono($icono) ?>

                <div>

                    <span><?= $escapar($titulo) ?></span>

                    <strong><?= $escapar($valor) ?></strong>

                    <small><?= $escapar($descripcion) ?></small>

                </div>

            </a>

        <?php endforeach; ?>

    </section>


    <div class="smart-middle">


        <!-- Rendimiento comercial -->
        <?php if ($usuarioPuede('ventas.registrar')): ?>

            <section class="smart-card" id="rendimiento">

                <h2>
                    <?= $mostrarIcono('chart') ?>
                    Rendimiento comercial
                </h2>

                <p class="smart-muted">
                    Importe de ventas confirmadas · S/ · sin recargos
                </p>

                <?php
                    $resumenVentas = array_map(
                        function ($fila) use ($formatearDinero) {
                            return $fila['mes'] . ': ' .
                                $formatearDinero($fila['monto']);
                        },
                        $datos['serie']
                    );

                    $textoGrafico = implode('; ', $resumenVentas);
                ?>

                <div class="smart-chart"
                    role="img"
                    aria-label="Importe mensual de ventas: <?= $escapar($textoGrafico) ?>">

                    <div class="smart-axis">

                        <?php for ($i = 4; $i >= 0; $i--): ?>

                            <span>
                                <?= number_format($escalaGrafico * $i / 4, 0) ?>
                            </span>

                        <?php endfor; ?>

                    </div>

                    <div class="smart-bars">

                        <?php foreach ($datos['serie'] as $fila): ?>

                            <?php
                                $altura = (float) $fila['monto'] /
                                    $escalaGrafico * 100;

                                $numeroMes = (int) substr($fila['mes'], 5, 2) - 1;
                            ?>

                            <div class="smart-bar-col">

                                <div class="smart-bar-track">

                                    <div class="smart-bar"
                                        style="height:<?= $altura ?>%"
                                        title="<?= $escapar($formatearDinero($fila['monto'])) ?>">

                                        <span>
                                            <?= $fila['monto'] > 0
                                                ? $escapar(number_format((float) $fila['monto'], 0))
                                                : '' ?>
                                        </span>

                                    </div>

                                </div>

                                <small>
                                    <?= $meses[$numeroMes] ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

                <?php if (!$datos['ventas']): ?>

                    <p class="smart-muted">
                        Sin ventas confirmadas en este periodo.
                    </p>

                <?php endif; ?>

            </section>

        <?php endif; ?>


        <!-- Estado del inventario -->
        <?php if ($usuarioPuede('inventario.gestionar')): ?>

            <section class="smart-card" id="inventario-smart">

                <h2>
                    <?= $mostrarIcono('box') ?>
                    Estado del inventario
                </h2>

                <p class="smart-muted">
                    Modelos y marcas activos
                </p>

                <div class="smart-inventory">

                    <div class="smart-donut"
                        style="
                            --p1:<?= $porcentajeDisponible ?>%;
                            --p2:<?= $porcentajeDisponible + $porcentajeReservado ?>%;
                            <?= !$totalUnidades ? 'background:#e5e7eb;' : '' ?>
                        ">

                        <div>

                            <strong><?= $totalUnidades ?></strong>

                            <small>Unidades</small>

                        </div>

                    </div>

                    <div class="smart-legend">

                        <?php
                            $estadosInventario = [
                                'Disponible' => 'Disponibles',
                                'Reservada' => 'Reservadas',
                                'Vendida' => 'Vendidas'
                            ];
                        ?>

                        <?php foreach ($estadosInventario as $estado => $etiqueta): ?>

                            <div>

                                <i class="dot <?= $estado ?>"></i>

                                <span><?= $etiqueta ?></span>

                                <b><?= $inventario[$estado] ?></b>

                                <small>
                                    <?= $totalUnidades
                                        ? round(100 * $inventario[$estado] / $totalUnidades)
                                        : 0 ?>%
                                </small>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </section>

        <?php endif; ?>


        <!-- Recomendaciones del sistema -->
        <section class="smart-card" id="alertas-smart">

            <h2>
                <?= $mostrarIcono('alert') ?>
                Asistente de decisiones
            </h2>

            <p class="smart-muted">
                Recomendaciones basadas en reglas
            </p>

            <div class="smart-alert-list">


                <?php if ($usuarioPuede('inventario.gestionar')): ?>

                    <a href="index.php?page=inventario">

                        <?= $mostrarIcono('box') ?>

                        <div>

                            <b>Alerta de inventario</b>

                            <span>
                                <?= count($datos['criticos'])
                                    ? count($datos['criticos']) .
                                        ' modelos con stock de 0 o 1 unidad. Evalúa reponer.'
                                    : 'No hay modelos bajo el umbral de stock.' ?>
                            </span>

                        </div>

                        <span>›</span>

                    </a>

                <?php endif; ?>


                <?php if ($usuarioPuede('ventas.registrar')): ?>

                    <a href="#ranking-smart">

                        <?= $mostrarIcono('chart') ?>

                        <div>

                            <b>Oportunidad comercial</b>

                            <span>

                                <?php if ($datos['ranking']): ?>

                                    <?= $escapar(
                                        $datos['ranking'][0]['marca'] . ' ' .
                                        $datos['ranking'][0]['modelo']
                                    ) ?> lidera el ranking del periodo.

                                <?php else: ?>

                                    Sin ventas en el periodo; aún no hay ranking.

                                <?php endif; ?>

                            </span>

                        </div>

                        <span>›</span>

                    </a>

                <?php endif; ?>


                <?php if ($usuarioPuede('creditos.revisar')): ?>

                    <a href="index.php?page=creditos">

                        <?= $mostrarIcono('clock') ?>

                        <div>

                            <b>Seguimiento de créditos</b>

                            <span>
                                <?= (int) $cuotas['vencidas'] ?>
                                cuotas vencidas y
                                <?= (int) $cuotas['proximas'] ?>
                                por vencer en 7 días.
                            </span>

                        </div>

                        <span>›</span>

                    </a>

                <?php endif; ?>

            </div>

        </section>

    </div>


    <div class="smart-bottom">


        <!-- Ranking de motocicletas -->
        <?php if ($usuarioPuede('ventas.registrar')): ?>

            <section class="smart-card" id="ranking-smart">

                <h2>
                    <?= $mostrarIcono('award') ?>
                    Motocicletas más vendidas
                </h2>

                <p class="smart-muted">
                    Ranking del periodo seleccionado
                </p>

                <?php if (!$datos['ranking']): ?>

                    <p class="smart-empty">
                        Aún no hay ventas para mostrar.
                    </p>

                <?php endif; ?>

                <?php foreach ($datos['ranking'] as $fila): ?>

                    <?php
                        $cantidadMaxima = max(
                            1,
                            (int) $datos['ranking'][0]['cantidad']
                        );

                        $avance = 100 * (int) $fila['cantidad'] /
                            $cantidadMaxima;
                    ?>

                    <div class="smart-rank">

                        <img src="<?= $escapar($fila['imagen']) ?>"
                            alt=""
                            loading="lazy">

                        <div>

                            <b>
                                <?= $escapar($fila['marca'] . ' ' . $fila['modelo']) ?>
                            </b>

                            <div class="smart-progress">

                                <i style="width:<?= $avance ?>%"></i>

                            </div>

                        </div>

                        <span>
                            <?= (int) $fila['cantidad'] ?>
                            venta<?= (int) $fila['cantidad'] === 1 ? '' : 's' ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endif; ?>


        <!-- Resumen general -->
        <section class="smart-card">

            <h2>
                <?= $mostrarIcono('chart') ?>
                Resumen general actual
            </h2>

            <div class="smart-summary">

                <?php foreach ($elementosResumen as $elemento): ?>

                    <?php
                        [$icono, $titulo, $clave, $descripcion] = $elemento;

                        if (!$usuarioPuede($permisosResumen[$clave])) {
                            continue;
                        }
                    ?>

                    <div>

                        <?= $mostrarIcono($icono) ?>

                        <span><?= $titulo ?></span>

                        <strong>
                            <?= (int) $resumen[$clave] ?>
                        </strong>

                        <small><?= $descripcion ?></small>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

    </div>


    <!-- Modelos que necesitan reposición -->
    <?php if ($usuarioPuede('inventario.gestionar')): ?>

        <section class="smart-card smart-stock">

            <h2>
                <?= $mostrarIcono('box') ?>
                Modelos por reponer
            </h2>

            <p class="smart-muted">
                Alerta de stock mínimo: 0 o 1 unidad disponible.
                No es una predicción.
            </p>

            <?php if (!$datos['criticos']): ?>

                <p>
                    Todos los modelos superan el umbral.
                </p>

            <?php else: ?>

                <div class="smart-stock-list">

                    <?php foreach ($datos['criticos'] as $fila): ?>

                        <div>

                            <span>
                                <?= $escapar($fila['marca'] . ' ' . $fila['modelo']) ?>
                            </span>

                            <b>
                                <?= (int) $fila['stock'] ?> unidades
                            </b>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>


    <!-- Información sobre los indicadores -->
    <p class="smart-foot">

        Indicadores obtenidos de la base de datos al cargar el panel.
        El filtro afecta ventas y ranking; inventario y créditos
        reflejan el estado actual.

    </p>

</div>
