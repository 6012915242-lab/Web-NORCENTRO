<?php
use App\Configuracion\Herramientas;

$formularioMoto = $editMoto ?? [];
$esAdministrador = $usuarioPuede('motos.gestionar');
?>
<div class="page-head">
  <div>
    <span class="eyebrow">Catálogo e inventario</span>
    <h1>Motocicletas</h1>
    <p>Administra modelos, colores, fotografías y unidades disponibles.</p>
  </div>
</div>

<div class="split-layout moto-admin-layout">
  <section class="panel">
    <div class="panel-head">
      <div>
        <span class="eyebrow">Ficha del modelo</span>
        <h2><?= $editMoto ? 'Editar motocicleta' : 'Registrar motocicleta' ?></h2>
      </div>
    </div>

    <?php if ($esAdministrador): ?>
      <form
        method="post"
        enctype="multipart/form-data"
        class="form-grid moto-admin-form"
        data-moto-gallery-form
      >
        <?= Herramientas::campoCsrf() ?>
        <input type="hidden" name="action" value="guardar_moto">
        <input type="hidden" name="id" value="<?= (int) ($formularioMoto['id'] ?? 0) ?>">

        <div class="full form-guide"><strong>1. Datos del modelo.</strong> Completa la marca, el modelo, sus características y el precio.</div>

        <label>
          Marca
          <select name="marca_id" required>
            <option value="">Seleccionar</option>
            <?php foreach ($marcas as $marca): ?>
              <option
                value="<?= (int) $marca['id'] ?>"
                <?= (int) ($formularioMoto['marca_id'] ?? 0) === (int) $marca['id'] ? 'selected' : '' ?>
              ><?= Herramientas::escaparHtml($marca['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>
          Modelo
          <input
            name="modelo"
            maxlength="100"
            required
            value="<?= Herramientas::escaparHtml($formularioMoto['modelo'] ?? '') ?>"
          >
        </label>

        <label>
          Cilindrada (cc)
          <input
            type="number"
            min="1"
            max="2000"
            name="cilindrada"
            required
            value="<?= Herramientas::escaparHtml($formularioMoto['cilindrada'] ?? '') ?>"
          >
        </label>

        <label>
          Año
          <input
            type="number"
            min="1970"
            max="<?= (int) date('Y') + 2 ?>"
            name="anio"
            required
            value="<?= Herramientas::escaparHtml($formularioMoto['anio'] ?? date('Y')) ?>"
          >
        </label>

        <label>
          Precio (S/)
          <input
            type="number"
            step="0.01"
            min="0.01"
            name="precio"
            required
            value="<?= Herramientas::escaparHtml($formularioMoto['precio'] ?? '') ?>"
          >
        </label>

        <?php if (!$editMoto): ?>
          <label>
            Unidades iniciales
            <input type="number" min="1" max="200" name="cantidad" required value="1">
          </label>
        <?php endif; ?>

        <label class="full">
          Descripción
          <textarea name="descripcion" rows="3" maxlength="1200"><?= Herramientas::escaparHtml($formularioMoto['descripcion'] ?? '') ?></textarea>
        </label>

        <label class="full upload-principal">
          <strong>2. Foto principal del catálogo</strong>
          <input
            type="file"
            name="imagen_principal"
            accept="image/jpeg,image/png,image/webp"
          >
          <small>Esta imagen identifica el modelo en el catálogo. Es opcional si agregas fotos al primer color. Máximo 5 MB.</small>
        </label>

        <section class="moto-gallery-admin full" data-color-gallery>
          <header class="moto-gallery-admin-head">
            <div>
              <span class="eyebrow">Galería de colores y ángulos</span>
              <h3>3. Fotografías por cada color</h3>
              <p>Registra frente, laterales, parte posterior y detalles. Puedes subir hasta 10 tomas por color.</p>
            </div>
            <button class="button subtle small-button" type="button" data-add-color>
              + Agregar color
            </button>
          </header>

          <?php if (!empty($coloresEdicion)): ?>
            <style>
              .nc-edit-gallery {display:grid;gap:12px;margin-bottom:12px;min-width:0}
              .nc-edit-gallery details {min-width:0;border:1px solid #e0e3e8;border-radius:12px;background:#fff;overflow:hidden}
              .nc-edit-gallery summary {display:flex;align-items:center;gap:12px;padding:14px;cursor:pointer;list-style:none}
              .nc-edit-gallery summary::-webkit-details-marker {display:none}
              .nc-edit-gallery summary::after {content:'▾';margin-left:auto;color:#c92836}
              .nc-edit-gallery details:not([open]) summary::after {content:'▸'}
              .nc-edit-gallery summary strong,.nc-edit-gallery summary small {display:block;white-space:normal}
              .nc-edit-gallery summary small,.nc-edit-gallery .nc-photo-help {color:var(--muted,#68717c);font-size:12px}
              .nc-edit-gallery .nc-photo-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(145px,100%),1fr));gap:10px;padding:12px;border-top:1px solid #e0e3e8}
              .nc-edit-gallery .nc-photo-card {display:grid;gap:8px;min-width:0;padding:10px;border:1px solid #e0e3e8;border-radius:10px;text-align:center;background:#fff}
              .nc-edit-gallery .nc-photo-card img {display:block;width:100%;height:110px;object-fit:contain;background:#f7f8fa;border-radius:6px}
              .nc-edit-gallery .nc-photo-card strong {white-space:normal;font-size:13px}
              .nc-edit-gallery .nc-photo-button {position:relative;display:block;min-width:0;padding:10px 6px;border-radius:7px;background:#c92836;color:#fff;font-size:12px;font-weight:700;white-space:normal;cursor:pointer;overflow:hidden}
              .nc-edit-gallery .nc-photo-button:hover {background:#a51e2b}
              .nc-edit-gallery .nc-photo-button:focus-within {outline:2px solid #252525;outline-offset:2px}
              .nc-edit-gallery .nc-photo-button input[type=file] {position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;margin:0;padding:0}
              .nc-edit-gallery .nc-photo-help {display:block;padding:0 12px 12px}
            </style>
            <div class="nc-edit-gallery">
              <?php foreach ($coloresEdicion as $indiceColor => $colorExistente): ?>
                <details <?= $indiceColor === array_key_first($coloresEdicion) ? 'open' : '' ?>>
                  <summary>
                    <span class="moto-existing-swatch" style="--existing-color: <?= Herramientas::escaparHtml($colorExistente['codigo_hex']) ?>"></span>
                    <span>
                      <strong><?= Herramientas::escaparHtml($colorExistente['nombre']) ?></strong>
                      <small><?= count($colorExistente['imagenes']) ?> fotografía(s) guardada(s)</small>
                    </span>
                  </summary>
                  <div class="nc-photo-grid">
                    <?php foreach ($colorExistente['imagenes'] as $posicion => $foto): ?>
                      <div class="nc-photo-card" data-replace-photo>
                        <img src="<?= Herramientas::escaparHtml(Herramientas::rutaImagen($foto['ruta'])) ?>"
                             alt="<?= Herramientas::escaparHtml($foto['texto_alt'] ?? '') ?>" data-photo-preview>
                        <strong>Vista <?= $posicion + 1 ?></strong>
                        <label class="nc-photo-button">
                          Cambiar imagen
                          <input type="file" name="reemplazar_imagen[<?= (int) $foto['id'] ?>]"
                                 aria-label="Cambiar imagen de vista <?= $posicion + 1 ?>"
                                 accept="image/jpeg,image/png,image/webp" data-photo-replacement>
                        </label>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <small class="nc-photo-help">JPG, PNG o WEBP. Máximo 5 MB por fotografía.</small>
                </details>
              <?php endforeach; ?>
            </div>
            <p class="moto-gallery-help">
              Para agregar más tomas a un color existente, escribe exactamente el mismo nombre.
            </p>
          <?php endif; ?>

          <style>
            .nc-new-photos {display:grid;gap:10px;min-width:0;grid-column:1/-1}
            .nc-new-grid {display:grid;grid-template-columns:repeat(auto-fit,minmax(min(135px,100%),1fr));gap:10px}
            .nc-new-slot {min-width:0;display:grid;gap:8px;padding:10px;border:1px solid #ddd;border-radius:10px;background:#fff}
            .nc-new-slot img,.nc-new-placeholder {width:100%;height:100px;object-fit:contain;background:#f6f6f6;border-radius:6px}
            .nc-new-placeholder {display:grid;place-items:center;font-size:12px;color:#68717c}
            .nc-new-slot [hidden] {display:none!important}
            .nc-new-slot label {position:relative;display:block;background:#c92836;color:white;border-radius:7px;padding:10px 5px;text-align:center;font-size:12px;cursor:pointer;overflow:hidden}
            .nc-new-slot input[type=file] {position:absolute;inset:0;opacity:0;width:100%;height:100%;cursor:pointer}
            .nc-new-slot label:focus-within {outline:2px solid #222}
            .nc-new-slot button {font-size:12px;cursor:pointer}
          </style>
          <div class="moto-color-groups" data-color-groups>
            <fieldset class="moto-color-upload" data-color-group>
              <legend>Color 1</legend>
              <div class="moto-color-fields">
                <label>
                  Nombre del color
                  <input
                    name="colores[0][nombre]"
                    maxlength="50"
                    placeholder="Ejemplo: Rojo / gris"
                    <?= !$editMoto ? 'required' : '' ?>
                  >
                </label>
                <label>
                  Muestra
                  <input name="colores[0][codigo_hex]" type="color" value="#c92836">
                </label>
              </div>
              <div class="nc-new-photos">
                <strong>Tomas de este color</strong>
                <div class="nc-new-grid" data-new-photos></div>
                <button type="button" class="button subtle" data-add-photo>+ Agregar otra imagen</button>
                <small data-file-count>Selecciona entre 1 y 10 fotografías.</small>
                <small>JPG, PNG o WEBP. Máximo 5 MB por imagen.</small>
              </div>
              <button class="moto-remove-color" type="button" data-remove-color hidden>
                Quitar este color
              </button>
            </fieldset>
          </div>
        </section>

        <div class="form-actions full">
          <button class="button primary">
            <?= $editMoto ? 'Guardar cambios y galería' : 'Registrar moto y galería' ?>
          </button>
          <?php if ($editMoto): ?>
            <a class="button subtle" href="index.php?page=motos">Cancelar</a>
          <?php endif; ?>
        </div>
      </form>
    <?php else: ?>
      <p class="muted">
        Tu rol puede consultar el catálogo y la disponibilidad. Solo administración registra
        o modifica modelos.
      </p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2>Catálogo registrado</h2>
      <form class="search-form" method="get">
        <input type="hidden" name="page" value="motos">
        <input
          type="search"
          name="q"
          aria-label="Buscar motocicletas por marca o modelo"
          placeholder="Buscar marca o modelo"
          value="<?= Herramientas::escaparHtml($busquedaMotos) ?>"
        >
        <button class="button small-button">Buscar</button>
      </form>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Moto</th>
            <th>Precio</th>
            <th>Disponibles</th>
            <?php if ($esAdministrador): ?>
              <th>Acciones</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($elementos as $moto): ?>
            <tr>
              <td>
                <div class="table-product">
                  <img
                    src="<?= Herramientas::escaparHtml(Herramientas::rutaImagen($moto['imagen'])) ?>"
                    alt=""
                  >
                  <span>
                    <b><?= Herramientas::escaparHtml($moto['marca'] . ' ' . $moto['modelo']) ?></b>
                    <small><?= (int) $moto['cilindrada'] ?> cc · <?= Herramientas::escaparHtml($moto['anio']) ?></small>
                  </span>
                </div>
              </td>
              <td><?= Herramientas::formatearDinero($moto['precio']) ?></td>
              <td>
                <span class="pill <?= (int) $moto['disponibles'] ? 'green' : 'gray' ?>">
                  <?= (int) $moto['disponibles'] ?>
                </span>
              </td>
              <?php if ($esAdministrador): ?>
                <td>
                  <div class="actions">
                    <a href="index.php?page=motos&amp;edit=<?= (int) $moto['id'] ?>">Editar</a>
                    <form method="post" onsubmit="return confirm('¿Desactivar este modelo?')">
                      <?= Herramientas::campoCsrf() ?>
                      <input type="hidden" name="action" value="desactivar_moto">
                      <input type="hidden" name="id" value="<?= (int) $moto['id'] ?>">
                      <button class="danger-link">Desactivar</button>
                    </form>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>

          <?php if (!$elementos): ?>
            <tr><td colspan="4" class="empty">No hay motocicletas para mostrar.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>