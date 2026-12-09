<div class="page-head"><div><span class="eyebrow">Seguridad</span><h1>Cambiar mi contraseña</h1><p>Protege tu cuenta con una contraseña personal.</p></div></div>
<section class="panel">
    <form method="post" class="form-grid">
        <?= \App\Configuracion\Herramientas::campoCsrf() ?>
        <input type="hidden" name="action" value="cambiar_clave">
        <label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
        <label>Contraseña nueva<input type="password" name="nueva" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <label>Confirmar contraseña<input type="password" name="confirmacion" minlength="12" maxlength="72" required autocomplete="new-password"></label>
        <div class="form-actions full"><button class="button primary">Actualizar contraseña</button></div>
    </form>
</section>
