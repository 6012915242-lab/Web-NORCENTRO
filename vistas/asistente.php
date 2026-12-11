
<?php

use App\Configuracion\Herramientas;

?>

<aside class="asistente" aria-label="Asistente Norcentro">

    <!-- Botón para abrir el asistente -->
    <button
        class="asistente-abrir"
        type="button"
        aria-expanded="false"
        aria-controls="asistente-panel"
        aria-label="¿Necesitas ayuda? Abrir el asistente virtual"
    >

        <svg
            class="asistente-icono"
            viewBox="0 0 24 24"
            aria-hidden="true"
            focusable="false"
        >
            <path d="M12 3.5v2.5"/>

            <circle
                cx="12"
                cy="2.6"
                r="1.3"
                fill="currentColor"
                stroke="none"
            />

            <rect
                x="4"
                y="6"
                width="16"
                height="13"
                rx="4"
            />

            <path d="M2 11v4M22 11v4"/>

            <circle
                cx="9"
                cy="12"
                r="1.6"
                fill="currentColor"
                stroke="none"
            />

            <circle
                cx="15"
                cy="12"
                r="1.6"
                fill="currentColor"
                stroke="none"
            />

            <path d="M9.5 15.8h5"/>

        </svg>

        <span class="asistente-texto">¿Necesitas ayuda?</span>

    </button>


    <!-- Ventana principal del chatbot -->
    <section
        id="asistente-panel"
        class="asistente-panel"
        aria-label="Chat de ayuda"
        hidden
    >

        <!-- Encabezado -->
        <header class="asistente-cabecera">

            <div>
                <strong>Asistente Norcentro</strong>
                <small>Asesor virtual de motocicletas</small>
            </div>

            <button
                type="button"
                class="asistente-cerrar"
                aria-label="Cerrar chat"
            >
                ×
            </button>

        </header>


        <!-- Conversación -->
        <div
            class="asistente-mensajes"
            role="log"
            aria-live="polite"
        >

            <p class="asistente-mensaje bot">
                ¡Hola! Pregúntame por motos, precios, crédito,
                horarios o contacto.
            </p>

        </div>


        <!-- Estado general del asistente -->
        <p
            class="asistente-estado"
            role="status"
            aria-live="polite"
        ></p>


        <!-- Preguntas frecuentes -->
        <div
            class="asistente-preguntas-rapidas"
            aria-label="Consultas frecuentes"
        >

            <button
                type="button"
                data-pregunta="¿Qué motocicletas tienen disponibles?"
            >
                🏍️ Ver motocicletas
            </button>

            <button
                type="button"
                data-pregunta="¿Cuáles son los precios de las motocicletas?"
            >
                💰 Consultar precios
            </button>

            <button
                type="button"
                data-pregunta="¿Cómo funciona el financiamiento?"
            >
                💳 Financiamiento
            </button>

            <button
                type="button"
                data-pregunta="¿Qué ofertas tienen actualmente?"
            >
                🔥 Ofertas
            </button>

            <button
                type="button"
                data-pregunta="¿Dónde está ubicada la tienda?"
            >
                📍 Ubicación
            </button>

        </div>


        <!-- Formulario para enviar consultas -->
        <form class="asistente-formulario">

            <?= Herramientas::campoCsrf() ?>

            <label
                class="asistente-etiqueta"
                for="asistente-texto"
            >
                Tu mensaje
            </label>

            <div class="asistente-entrada">

                <input
                    id="asistente-texto"
                    name="mensaje"
                    type="text"
                    maxlength="500"
                    placeholder="Escribe tu consulta"
                    autocomplete="off"
                    aria-describedby="asistente-ayuda-busqueda"
                    required
                >

                <button type="submit">
                    Enviar
                </button>

            </div>


            <!-- Orientación para el usuario -->
            <p
                id="asistente-ayuda-busqueda"
                class="asistente-ayuda"
            >
                Consulta modelos, compara precios o indica tu
                presupuesto. Tus mensajes pueden enviarse a Gemini.
                No compartas datos personales.
            </p>


            <!-- Estado de búsqueda -->
            <p
                class="asistente-estado-busqueda"
                role="status"
                aria-live="polite"
            ></p>


            <!-- Resultados y modelos sugeridos -->
            <div
                class="asistente-sugerencias"
                aria-label="Modelos sugeridos"
                aria-live="polite"
                hidden
            ></div>

        </form>


        <!-- Opciones adicionales -->
        <button
            type="button"
            class="asistente-reiniciar"
        >
            Reiniciar conversación
        </button>


        <!-- Contacto directo -->
        <a
            class="asistente-contacto"
            href="https://wa.me/51900286035"
            target="_blank"
            rel="noopener"
        >
            Hablar por WhatsApp ↗
        </a>

    </section>

</aside>
