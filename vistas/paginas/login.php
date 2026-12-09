<?php
use App\Configuracion\Herramientas;
?>
<main class="nc-login">
    <link rel="stylesheet" href="css/login-futurista.css?v=1">
    <section class="nc-login-visual" aria-label="Norcentro">
        <span class="nc-kicker">NORCENTRO / SISTEMA DE GESTIÓN</span>
        <h2>El futuro está<br>en movimiento.</h2>
        <p>Tecnología y potencia para gestionar tu negocio.</p>
        <div class="nc-moto"><img src="img/motos/ktm-duke200/oficial-ktm-gris-01.png" alt="Motocicleta KTM Duke 200"><span class="nc-scan" aria-hidden="true"></span></div>
        <div class="nc-tech" aria-hidden="true"><span>01 / MOTOR</span><span>02 / CONTROL</span><span>03 / GESTIÓN</span></div>
    </section>
    <section class="nc-login-panel">
        <div class="nc-login-card">
            <span class="nc-kicker">ACCESO PRIVADO / 01</span>
            <h1>Iniciar sesión</h1>
            <p>Ingresa con tu usuario para gestionar la tienda.</p>
            <form method="post" class="form-stack" id="nc-login-form">
                <?= Herramientas::campoCsrf() ?>
                <input type="hidden" name="action" value="iniciar_sesion">
                <label>Usuario<input name="usuario" autocomplete="username" placeholder="Ingresa tu usuario" required></label>
                <label for="nc-password">Contraseña</label>
                <div class="nc-password"><input id="nc-password" aria-label="Contraseña" type="password" name="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required><button type="button" id="nc-toggle" aria-controls="nc-password" aria-pressed="false">Mostrar</button></div>
                <small id="nc-caps" hidden>Bloqueo de mayúsculas activado.</small>
                <button type="submit" class="nc-start">⏻ &nbsp; INICIAR SESIÓN</button>
            </form>
            <div class="nc-restricted">◇ &nbsp; Acceso exclusivo para personal autorizado</div>
        </div>
    </section>
    <script src="js/login-futurista.js?v=1" defer></script>
</main>
