<?php
use App\Configuracion\Herramientas;

$idEdicion = filter_input(INPUT_GET, 'editar_usuario', FILTER_VALIDATE_INT);
$editado = null;
foreach ($listaUsuarios as $elemento) {
    if ((int) $elemento['id'] === $idEdicion) {
        $editado = $elemento;
        break;
    }
}
?>
<div class="page-head">
    <div><span class="eyebrow">Administración</span><h1>Gestionar usuarios</h1>
        <p>Crea cuentas para el equipo y controla sus accesos.</p></div>
    <div class="page-head-actions">
        <a class="button subtle" href="index.php?page=usuarios&amp;exportar=excel">Exportar auditoría (Excel/CSV)</a>
    </div>
</div>
<section class="panel" id="formulario-usuario">
    <div class="panel-head"><div><h2><?= $editado ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
        <p class="muted">Cada trabajador debe usar su propia cuenta.</p></div></div>
    <form method="post" class="form-grid">
        <?= Herramientas::campoCsrf() ?>
        <input type="hidden" name="action" value="guardar_usuario">
        <input type="hidden" name="id" value="<?= (int) ($editado['id'] ?? 0) ?>">
        <label>Nombre completo<input name="nombre" minlength="3" maxlength="120" required value="<?= Herramientas::escaparHtml($editado['nombre'] ?? '') ?>"></label>
        <label>Usuario<input name="usuario" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" value="<?= Herramientas::escaparHtml($editado['usuario'] ?? '') ?>" <?= $editado ? 'readonly' : 'required' ?> autocomplete="off"></label>
        <label>Rol<select name="rol" required>
            <?php foreach (['Vendedor', 'Administrador'] as $rol): ?>
                <option value="<?= $rol ?>" <?= ($editado['rol'] ?? 'Vendedor') === $rol ? 'selected' : '' ?>><?= $rol ?></option>
            <?php endforeach; ?>
        </select><small>El administrador puede gestionar usuarios; el vendedor utiliza los permisos comerciales asignados.</small></label>
        <?php if ($editado): ?>
            <label>Estado<select name="estado"><option value="Activo" <?= $editado['estado'] === 'Activo' ? 'selected' : '' ?>>Activo</option><option value="Inactivo" <?= $editado['estado'] === 'Inactivo' ? 'selected' : '' ?>>Inactivo</option></select></label>
        <?php endif; ?>
        <label><?= $editado ? 'Restablecer contraseña (opcional)' : 'Contraseña inicial' ?>
            <input type="password" name="clave" minlength="12" maxlength="72" autocomplete="new-password" <?= $editado ? '' : 'required' ?>>
            <small>Mínimo 12 caracteres. El trabajador deberá cambiarla al ingresar.</small>
        </label>
        <div class="form-actions full"><button class="button primary">Guardar usuario</button>
            <?php if ($editado): ?><a class="button subtle" href="index.php?page=usuarios">Cancelar</a><?php endif; ?>
        </div>
    </form>
</section>
<section class="panel">
    <h2>Usuarios del equipo</h2>
    <div class="table-wrap"><table><thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
    <?php foreach ($listaUsuarios as $usuario): ?>
        <tr><td><?= Herramientas::escaparHtml($usuario['nombre']) ?></td><td><?= Herramientas::escaparHtml($usuario['usuario']) ?></td><td><?= Herramientas::escaparHtml($usuario['rol']) ?></td><td><?= Herramientas::escaparHtml($usuario['estado']) ?></td>
            <td><a class="button subtle" href="index.php?page=usuarios&amp;editar_usuario=<?= (int) $usuario['id'] ?>#formulario-usuario">Editar</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
