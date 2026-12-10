<?php
use App\Configuracion\Herramientas;
?>

<main class="container public-page offers-page">
    <div class="crumb">
        <a href="index.php?page=inicio">NORCENTRO</a> <span>/</span> Motocicletas
    </div>

    <div class="page-head offers-heading">
        <div>
            <span class="eyebrow">Catálogo promocional</span>
            <h1>Ofertas</h1>
            <p>Encuentra tu próxima moto y revisa sus características, precio y disponibilidad.</p>
        </div>
    </div>

    <?php if (!empty($ofertas)): ?>
        <div class="offers-search">
            <label for="buscar-oferta">Buscar ofertas por marca o modelo</label>
            <input id="buscar-oferta" type="search" maxlength="100" placeholder="Por ejemplo, Yamaha o Pulsar" autocomplete="off">
            <p id="estado-ofertas" role="status" aria-live="polite"></p>
        </div>
    <?php endif; ?>

    <div class="offers-toolbar">
        <span>
            <strong id="total-ofertas"><?= count($ofertas) ?></strong>
            <span id="etiqueta-ofertas"><?= count($ofertas) === 1 ? 'modelo en oferta' : 'modelos en oferta' ?></span>
        </span>
        <span>Promociones vigentes</span>
    </div>

    <?php if (!empty($ofertas)): ?>
        <p id="ofertas-sin-resultados" class="offers-empty-search" hidden>No encontramos ofertas para esa búsqueda.</p>
        <div class="offer-product-grid">
            <?php foreach ($ofertas as $ofertaLista): ?>
                <?php
                $descuento = round(
                    (1 - (float) $ofertaLista['precio_oferta'] / (float) $ofertaLista['precio_normal']) * 100
                );
                ?>
                <article class="offer-product-card" data-busqueda="<?= Herramientas::escaparHtml($ofertaLista['marca'] . ' ' . $ofertaLista['modelo']) ?>">
                    <a class="offer-product-photo" href="index.php?page=moto&amp;id=<?= (int) $ofertaLista['moto_id'] ?>">
                        <img src="<?= Herramientas::escaparHtml(Herramientas::rutaImagen($ofertaLista['imagen'])) ?>"
                             alt="<?= Herramientas::escaparHtml($ofertaLista['marca'] . ' ' . $ofertaLista['modelo']) ?>">
                        <span class="offer-badge">
                            <?= Herramientas::escaparHtml(Herramientas::textoOferta($ofertaLista['fecha_fin'])) ?>
                        </span>
                    </a>
                    <div class="offer-product-info">
                        <span class="eyebrow"><?= Herramientas::escaparHtml($ofertaLista['marca']) ?></span>
                        <h2><?= Herramientas::escaparHtml($ofertaLista['modelo']) ?></h2>
                        <p class="product-meta">
                            <?= (int) $ofertaLista['cilindrada'] ?> cc <span>·</span>
                            Año <?= Herramientas::escaparHtml($ofertaLista['anio']) ?> <span>·</span>
                            <?= (int) $ofertaLista['disponibles'] ?> disponible(s)
                        </p>
                        <div class="offer-prices">
                            <span>Antes <?= Herramientas::formatearDinero($ofertaLista['precio_normal']) ?></span>
                            <strong>Oferta <?= Herramientas::formatearDinero($ofertaLista['precio_oferta']) ?></strong>
                            <small>−<?= $descuento ?>%</small>
                        </div>
                        <p class="offer-expiry">
                            <?= Herramientas::escaparHtml($ofertaLista['descripcion']) ?><br>
                            Vigente hasta <?= date('d/m/Y', strtotime($ofertaLista['fecha_fin'])) ?>
                        </p>
                        <a class="button primary wide" href="index.php?page=moto&amp;id=<?= (int) $ofertaLista['moto_id'] ?>">
                            Ver moto
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="empty-state panel">
            <h2>No hay ofertas que coincidan</h2>
            <p>Vuelve pronto para ver las próximas promociones vigentes.</p>
            <a class="button subtle" href="index.php?page=ofertas">Ver todas las ofertas</a>
        </section>
    <?php endif; ?>

    <?php if ($usuarioActual && $usuarioPuede('ofertas.gestionar')): ?>
        <?php
        $idEdicion = filter_input(INPUT_GET, 'editar_oferta', FILTER_VALIDATE_INT);
        $ofertaEditada = null;
        foreach ($listaOfertas as $elemento) {
            if ((int) $elemento['id'] === $idEdicion && $elemento['estado'] === 'Activa') {
                $ofertaEditada = $elemento;
                break;
            }
        }
        ?>
        <section class="panel offer-admin" id="administrar-ofertas">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Administración</span>
                    <h2><?= $ofertaEditada ? 'Editar oferta' : 'Registrar una oferta' ?></h2>
                </div>
            </div>
            <form method="post" class="form-grid" data-formulario-oferta>
                <?= Herramientas::campoCsrf() ?>
                <input type="hidden" name="action" value="<?= $ofertaEditada ? 'actualizar_oferta' : 'guardar_oferta' ?>">
                <?php if ($ofertaEditada): ?>
                    <input type="hidden" name="id" value="<?= (int) $ofertaEditada['id'] ?>">
                <?php endif; ?>
                <label class="full">
                    Buscar modelo
                    <input type="search" data-filtrar-selector="modelo-oferta" placeholder="Ej.: Pulsar o Yamaha" autocomplete="off">
                    <small>Escribe para filtrar la lista de motocicletas.</small>
                </label>
                <label class="full">
                    Motocicleta
                    <select id="modelo-oferta" name="moto_id" required>
                        <option value="">Seleccionar modelo</option>
                        <?php foreach ($motosOferta as $moto): ?>
                            <option value="<?= (int) $moto['id'] ?>" data-precio="<?= Herramientas::escaparHtml($moto['precio']) ?>" data-stock="<?= (int) $moto['disponibles'] ?>" <?= $ofertaEditada && (int) $ofertaEditada['moto_id'] === (int) $moto['id'] ? 'selected' : '' ?>>
                                <?= Herramientas::escaparHtml($moto['marca'] . ' ' . $moto['modelo']) ?> · <?= (int) $moto['disponibles'] ?> disponible(s)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="offer-stock full" data-stock-oferta role="status" aria-live="polite">
                    <strong>Stock del modelo</strong>
                    <span>Selecciona una motocicleta para consultar su disponibilidad.</span>
                    <small>Es el stock disponible en inventario; no reserva unidades para la promoción.</small>
                </div>
                <label>Título<input name="titulo" required maxlength="100" value="<?= Herramientas::escaparHtml($ofertaEditada['titulo'] ?? '') ?>" placeholder="Promoción especial"></label>
                <label>Precio normal (S/)<input type="number" min="0.01" step="0.01" name="precio_normal" value="<?= Herramientas::escaparHtml($ofertaEditada['precio_normal'] ?? '') ?>" required></label>
                <label>Precio de oferta (S/)<input type="number" min="0.01" step="0.01" name="precio_oferta" value="<?= Herramientas::escaparHtml($ofertaEditada['precio_oferta'] ?? '') ?>" required></label>
                <p class="full" data-resumen-oferta role="status" aria-live="polite">Selecciona una moto e ingresa el precio de oferta para ver el descuento.</p>
                <label>Inicio<input type="date" name="fecha_inicio" value="<?= Herramientas::escaparHtml($ofertaEditada['fecha_inicio'] ?? '') ?>" required></label>
                <label>Fin<input type="date" name="fecha_fin" value="<?= Herramientas::escaparHtml($ofertaEditada['fecha_fin'] ?? '') ?>" required></label>
                <label class="full">Descripción<textarea name="descripcion" rows="2" maxlength="255"><?= Herramientas::escaparHtml($ofertaEditada['descripcion'] ?? '') ?></textarea></label>
                <div class="form-actions full">
                    <button class="button primary"><?= $ofertaEditada ? 'Guardar cambios' : 'Publicar oferta' ?></button>
                    <?php if ($ofertaEditada): ?>
                        <a class="button subtle" href="index.php?page=ofertas#administrar-ofertas">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Oferta</th>
                            <th>Vigencia</th>
                            <th>Stock disponible</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($listaOfertas as $ofertaLista): ?>
                            <tr>
                                <td><?= Herramientas::escaparHtml($ofertaLista['marca'] . ' ' . $ofertaLista['modelo'] . ' · ' . $ofertaLista['titulo']) ?></td>
                                <td>
                                    <?= date('d/m/Y', strtotime($ofertaLista['fecha_inicio'])) ?> –
                                    <?= date('d/m/Y', strtotime($ofertaLista['fecha_fin'])) ?>
                                </td>
                                <td><?= (int) $ofertaLista['disponibles'] ?> unidad(es)</td>
                                <td><?= Herramientas::escaparHtml($ofertaLista['estado']) ?></td>
                                <td>
                                    <?php if ($ofertaLista['estado'] === 'Activa'): ?>
                                        <a class="button subtle" href="index.php?page=ofertas&amp;editar_oferta=<?= (int) $ofertaLista['id'] ?>#administrar-ofertas">Editar</a>
                                        <form method="post">
                                            <?= Herramientas::campoCsrf() ?>
                                            <input type="hidden" name="action" value="desactivar_oferta">
                                            <input type="hidden" name="id" value="<?= (int) $ofertaLista['id'] ?>">
                                            <button class="danger-link">Desactivar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <section id="contacto" class="contact-strip">
        <div>
            <span class="eyebrow">¿Te interesa una promoción?</span>
            <h2>Consulta la disponibilidad con Norcentro.</h2>
        </div>
        <a class="button dark" href="https://wa.me/51900286035" target="_blank" rel="noopener">
            Contactar por WhatsApp
        </a>
    </section>
</main>
