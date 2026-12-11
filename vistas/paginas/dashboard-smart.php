<?php
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$money = static fn($v) => 'S/ '.number_format((float)$v, 2, '.', ',');
$a=$analitica;
$q=$a['cuotas'];
$inv=$a['inventario'];
$total=array_sum($inv);
$pending=(int)($solicitudesCreditoPendientes??0);
$icons=['wallet'=>'<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 8h18M16 12h5v4h-5z"/>', 'bike'=>'<circle cx="5" cy="17" r="3"/><circle cx="19" cy="17" r="3"/><path d="m5 17 5-9h4l5 9M9 13h7M11 8 8 5H5"/>', 'box'=>'<path d="m3 7 9-4 9 4-9 4zM3 7v10l9 4 9-4V7M12 11v10"/>', 'chart'=>'<path d="M3 20h18M5 16v-5h4v5M11 16V7h4v9M17 16V3h4v13"/>', 'users'=>'<circle cx="9" cy="7" r="3"/><path d="M3 21v-4a6 6 0 0 1 12 0v4M16 5a3 3 0 0 1 0 6M17 14a5 5 0 0 1 4 5v2"/>', 'tag'=>'<path d="M20 13 12 21 3 12V4h8z"/><circle cx="7.5" cy="8" r="1"/>', 'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>', 'alert'=>'<path d="M12 3 2 21h20zM12 9v5M12 17v1"/>', 'award'=>'<circle cx="12" cy="9" r="6"/><path d="m8 14-2 8 6-3 6 3-2-8"/>'];
$icon=static fn($name)=>'<svg class="smart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
$months=['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$max=max(1, ...array_map('floatval', array_column($a['serie'], 'monto')));
$scale=ceil($max/1000)*1000;
$cards = [];
if ($usuarioPuede('ventas.registrar')) {
    $cards[] = ['wallet', 'Importe de ventas', $money($a['monto']), 'Ventas confirmadas del periodo', 'ventas'];
    $cards[] = ['bike', 'Ventas confirmadas', $a['ventas'], 'Operaciones del periodo', 'ventas'];
}
if ($usuarioPuede('creditos.revisar')) {
    $cards[] = ['wallet', 'Cuotas por cobrar', $money($q['saldo']), 'Saldo pendiente actual', 'creditos'];
}
if ($usuarioPuede('inventario.gestionar')) {
    $cards[] = ['box', 'Stock crítico', count($a['criticos']), 'Modelos con 0 o 1 unidad', 'inventario'];
}
?>
<div class="smart-dashboard">
<header class="smart-head">
<div>
<span class="eyebrow">NORCENTRO · ADMINISTRACIÓN</span>
<h1>Panel de administración</h1>
<p>Gestiona el catálogo, el inventario y la operación comercial.</p>
</div>
<div class="smart-actions"><?php if ($usuarioPuede('ventas.registrar')): ?><form method="get" action="index.php">
<input type="hidden" name="page" value="dashboard">
<label class="smart-sr" for="smart-period">Periodo de ventas</label>
<select id="smart-period" name="meses" data-enviar-al-cambiar> <?php foreach([3, 6, 12] as $n): ?><option value="<?= $n ?>" <?= $a['meses']===$n?'selected':'' ?>>Últimos <?= $n ?> meses</option><?php endforeach; ?></select>
<noscript>
<button type="submit">Aplicar</button>
</noscript>
</form><?php endif; ?><?php if($usuarioPuede('ventas.registrar')): ?><a class="button primary" href="index.php?page=ventas">+ Nueva venta</a><?php endif; ?></div>
</header>
<?php if($pending>0 && $usuarioPuede('creditos.revisar')): ?><section class="smart-alert" role="status"><?= $icon('wallet') ?><div>
<strong><?= $pending ?> solicitud<?= $pending===1?'':'es' ?> de compra a crédito pendiente<?= $pending===1?'':'s' ?>.</strong>
<p>Revisa los datos y coordina las condiciones antes de aprobar.</p>
</div>
<a class="button primary" href="index.php?page=creditos">Revisar solicitudes →</a>
</section><?php endif; ?>
<section class="smart-kpis" aria-label="Indicadores comerciales"><?php foreach($cards as [$i,$label,$value,$desc,$pagina]): ?><a class="smart-card smart-kpi smart-kpi-link" href="index.php?page=<?= $e($pagina) ?>"><?= $icon($i) ?><div>
<span><?= $e($label) ?></span>
<strong><?= $e($value) ?></strong>
<small><?= $e($desc) ?></small>
</div>
</a><?php endforeach; ?></section>
<div class="smart-middle">
<?php if ($usuarioPuede('ventas.registrar')): ?><section class="smart-card" id="rendimiento">
<h2><?= $icon('chart') ?> Rendimiento comercial</h2>
<p class="smart-muted">Importe de ventas confirmadas · S/ · sin recargos</p>
<div class="smart-chart" role="img" aria-label="Importe mensual de ventas: <?= $e(implode('; ', array_map(fn($r)=>$r['mes'].': '.$money($r['monto']), $a['serie']))) ?>">
<div class="smart-axis"><?php for($i=4;$i>=0;$i--): ?><span><?= $e(number_format($scale*$i/4, 0)) ?></span><?php endfor; ?></div>
<div class="smart-bars"><?php foreach($a['serie'] as $r): ?><div class="smart-bar-col">
<div class="smart-bar-track">
<div class="smart-bar" style="height:<?= (float)$r['monto']/$scale*100 ?>%" title="<?= $e($money($r['monto'])) ?>">
<span><?= $r['monto']>0?$e(number_format((float)$r['monto'], 0)) : '' ?></span>
</div>
</div>
<small><?= $months[(int)substr($r['mes'], 5)-1] ?></small>
</div><?php endforeach; ?></div>
</div><?php if(!$a['ventas']): ?><p class="smart-muted">Sin ventas confirmadas en este periodo.</p><?php endif; ?></section>
<?php endif; ?>
<?php if ($usuarioPuede('inventario.gestionar')): ?><section class="smart-card" id="inventario-smart">
<h2><?= $icon('box') ?> Estado del inventario</h2>
<p class="smart-muted">Modelos y marcas activos</p><?php $p1=$total?100*$inv['Disponible']/$total:0;
    $p2=$total?100*$inv['Reservada']/$total:0; ?><div class="smart-inventory">
<div class="smart-donut" style="--p1:<?= $p1 ?>%;--p2:<?= $p1+$p2 ?>%;<?= !$total?'background:#e5e7eb':'' ?>">
<div>
<strong><?= $total ?></strong>
<small>Unidades</small>
</div>
</div>
<div class="smart-legend"><?php foreach(['Disponible'=>'Disponibles', 'Reservada'=>'Reservadas', 'Vendida'=>'Vendidas'] as $key=>$label): ?><div>
<i class="dot <?= $key ?>">
</i>
<span><?= $label ?></span>
<b><?= $inv[$key] ?></b>
<small><?= $total?round(100*$inv[$key]/$total):0 ?>%</small>
</div><?php endforeach; ?></div>
</div>
</section>
<?php endif; ?>
<section class="smart-card" id="alertas-smart">
<h2><?= $icon('alert') ?> Asistente de decisiones</h2>
<p class="smart-muted">Recomendaciones basadas en reglas</p>
<div class="smart-alert-list">
<?php if($usuarioPuede('inventario.gestionar')): ?><a href="index.php?page=inventario"><?= $icon('box') ?><div>
<b>Alerta de inventario</b>
<span><?= count($a['criticos']) ? count($a['criticos']).' modelos con stock de 0 o 1 unidad. Evalúa reponer.' : 'No hay modelos bajo el umbral de stock.' ?></span>
</div>
<span>›</span>
</a><?php endif; ?>
<?php if ($usuarioPuede('ventas.registrar')): ?><a href="#ranking-smart"><?= $icon('chart') ?><div>
<b>Oportunidad comercial</b>
<span><?= $a['ranking'] ? $e($a['ranking'][0]['marca'].' '.$a['ranking'][0]['modelo']).' lidera el ranking del periodo.': 'Sin ventas en el periodo; aún no hay ranking.' ?></span>
</div>
<span>›</span>
</a><?php endif; ?>
<?php if($usuarioPuede('creditos.revisar')): ?><a href="index.php?page=creditos"><?= $icon('clock') ?><div>
<b>Seguimiento de créditos</b>
<span><?= (int)$q['vencidas'] ?> cuotas vencidas y <?= (int)$q['proximas'] ?> por vencer en 7 días.</span>
</div>
<span>›</span>
</a><?php endif; ?></div>
</section>
</div>
<div class="smart-bottom"><?php if ($usuarioPuede('ventas.registrar')): ?><section class="smart-card" id="ranking-smart">
<h2><?= $icon('award') ?> Motocicletas más vendidas</h2>
<p class="smart-muted">Ranking del periodo seleccionado</p><?php if(!$a['ranking']): ?><p class="smart-empty">Aún no hay ventas para mostrar.</p><?php endif; ?><?php foreach($a['ranking'] as $r): ?><div class="smart-rank">
<img src="<?= $e($r['imagen']) ?>" alt="" loading="lazy">
<div>
<b><?= $e($r['marca'].' '.$r['modelo']) ?></b>
<div class="smart-progress">
<i style="width:<?= 100*(int)$r['cantidad']/max(1, (int)$a['ranking'][0]['cantidad']) ?>%">
</i>
</div>
</div>
<span><?= (int)$r['cantidad'] ?> venta<?= (int)$r['cantidad']===1?'':'s' ?></span>
</div><?php endforeach; ?></section>
<?php endif; ?>
<section class="smart-card">
<h2><?= $icon('chart') ?> Resumen general actual</h2>
<div class="smart-summary"><?php foreach([['bike', 'Motocicletas', 'motos', 'Modelos activos'], ['users', 'Clientes', 'clientes', 'Registros activos'], ['tag', 'Ofertas activas', 'ofertas', 'Dentro de vigencia'], ['wallet', 'Créditos activos', 'creditos', 'Financiamientos'], ['clock', 'Cuotas pendientes', 'cuotas', 'Incluye vencidas'], ['chart', 'Ventas totales', 'ventas', 'Confirmadas']] as [$i,$label,$key,$desc]): ?><?php $permisosResumen = ['motos' => 'motos.gestionar', 'clientes' => 'clientes.gestionar', 'ofertas' => 'ofertas.gestionar', 'creditos' => 'creditos.revisar', 'cuotas' => 'creditos.revisar', 'ventas' => 'ventas.registrar'];
    if (!$usuarioPuede($permisosResumen[$key])) continue; ?><div><?= $icon($i) ?><span><?= $label ?></span>
<strong><?= (int)$resumen[$key] ?></strong>
<small><?= $desc ?></small>
</div><?php endforeach; ?></div>
</section>
</div>
<?php if ($usuarioPuede('inventario.gestionar')): ?><section class="smart-card smart-stock">
<h2><?= $icon('box') ?> Modelos por reponer</h2>
<p class="smart-muted">Alerta de stock mínimo: 0 o 1 unidad disponible. No es una predicción.</p><?php if(!$a['criticos']): ?><p>Todos los modelos superan el umbral.</p><?php else: ?><div class="smart-stock-list"><?php foreach($a['criticos'] as $r): ?><div>
<span><?= $e($r['marca'].' '.$r['modelo']) ?></span>
<b><?= (int)$r['stock'] ?> unidades</b>
</div><?php endforeach; ?></div><?php endif; ?></section>
<?php endif; ?>
<p class="smart-foot">Indicadores obtenidos de la base de datos al cargar el panel. El filtro afecta ventas y ranking; inventario y créditos reflejan el estado actual.</p>
</div>
