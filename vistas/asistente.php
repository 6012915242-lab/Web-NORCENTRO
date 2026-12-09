<?php use App\Configuracion\Herramientas;

?>
<aside class="asistente" aria-label="Asistente Norcentro">
  <button class="asistente-abrir" type="button" aria-expanded="false" aria-controls="asistente-panel" aria-label="¿Necesitas ayuda? Abrir chat">
    <svg class="asistente-icono" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M16 8c0 3.866-3.582 7-8 7a9 9 0 0 1-2.347-.306c-.584.296-1.925.864-4.181 1.234-.2.032-.352-.176-.273-.362.354-.836.674-1.95.77-2.966C.744 11.37 0 9.76 0 8c0-3.866 3.582-7 8-7s8 3.134 8 7M5 8a1 1 0 1 0-2 0 1 1 0 0 0 2 0m4 0a1 1 0 1 0-2 0 1 1 0 0 0 2 0m3 1a1 1 0 1 0 0-2 1 1 0 0 0 0 2"/></svg>
    <span class="asistente-texto">¿Necesitas ayuda?</span>
  </button>
  <section id="asistente-panel" class="asistente-panel" aria-label="Chat de ayuda" hidden>
    <header class="asistente-cabecera">
      <div><strong>Asistente Norcentro</strong><small>Asesor virtual de motocicletas</small></div>
      <button type="button" class="asistente-cerrar" aria-label="Cerrar chat">×</button>
    </header>
    <div class="asistente-mensajes" role="log" aria-live="polite">
      <p class="asistente-mensaje bot">¡Hola! Pregúntame por motos, precios, crédito, horarios o contacto.</p>
    </div>
    <p class="asistente-estado" role="status" aria-live="polite"></p>
    <div class="asistente-preguntas-rapidas"
     aria-label="Consultas frecuentes">

    <button type="button"
        data-pregunta="¿Qué motocicletas tienen disponibles?">
        🏍️ Ver motocicletas
    </button>

    <button type="button"
        data-pregunta="¿Cuáles son los precios de las motocicletas?">
        💰 Consultar precios
    </button>

    <button type="button"
        data-pregunta="¿Cómo funciona el financiamiento?">
        💳 Financiamiento
    </button>

    <button type="button"
        data-pregunta="¿Qué ofertas tienen actualmente?">
        🔥 Ofertas
    </button>

    <button type="button"
        data-pregunta="¿Dónde está ubicada la tienda?">
        📍 Ubicación
    </button>

</div>
    <form class="asistente-formulario">
      <?= Herramientas::campoCsrf() ?>
      <label class="asistente-etiqueta" for="asistente-texto">Tu mensaje</label>
      <div class="asistente-entrada">
        <input id="asistente-texto" name="mensaje" maxlength="500" placeholder="Escribe tu consulta" autocomplete="off" aria-describedby="asistente-ayuda-busqueda" required>
        <button type="submit">Enviar</button>
      </div>
      <p id="asistente-ayuda-busqueda" class="asistente-ayuda">Consulta modelos, compara precios o indica tu presupuesto. Tus mensajes pueden enviarse a Gemini. No compartas datos personales.</p>
      <p class="asistente-estado-busqueda" role="status" aria-live="polite"></p>
      <div class="asistente-sugerencias" aria-label="Modelos sugeridos" aria-live="polite" hidden></div>
    </form>
    <button type="button" class="asistente-reiniciar">Reiniciar conversación</button>
    <a class="asistente-contacto" href="https://wa.me/51900286035" target="_blank" rel="noopener">Hablar por WhatsApp ↗</a>
  </section>
</aside>
