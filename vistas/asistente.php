<?php use App\Configuracion\Herramientas;

?>
<aside class="asistente" aria-label="Asistente Norcentro">
  <button class="asistente-abrir" type="button" aria-expanded="false" aria-controls="asistente-panel">
    ¿Necesitas ayuda?
  </button>
  <section id="asistente-panel" class="asistente-panel" aria-label="Chat de ayuda" hidden>
    <header class="asistente-cabecera">
      <div><strong>Asistente Norcentro</strong><small>Consultas sobre nuestra tienda</small></div>
      <button type="button" class="asistente-cerrar" aria-label="Cerrar chat">×</button>
    </header>
    <div class="asistente-mensajes" role="log" aria-live="polite">
      <p class="asistente-mensaje bot">¡Hola! Pregúntame por motos, precios, crédito, horarios o contacto.</p>
    </div>
    <p class="asistente-estado" role="status" aria-live="polite"></p>
    <form class="asistente-formulario">
      <?= Herramientas::campoCsrf() ?>
      <label class="asistente-etiqueta" for="asistente-texto">Tu mensaje</label>
      <div class="asistente-entrada">
        <input id="asistente-texto" name="mensaje" maxlength="500" placeholder="Escribe tu consulta" autocomplete="off" required>
        <button type="submit">Enviar</button>
      </div>
    </form>
    <a class="asistente-contacto" href="https://wa.me/51900286035" target="_blank" rel="noopener">Hablar por WhatsApp ↗</a>
  </section>
</aside>
