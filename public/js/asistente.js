(() => {
  const asistente = document.querySelector(".asistente");
  if (!asistente) return;

  const abrir = asistente.querySelector(".asistente-abrir");
  const cerrar = asistente.querySelector(".asistente-cerrar");
  const panel = asistente.querySelector(".asistente-panel");
  const formulario = asistente.querySelector(".asistente-formulario");
  const campo = asistente.querySelector("#asistente-texto");
  const mensajes = asistente.querySelector(".asistente-mensajes");
  const estado = asistente.querySelector(".asistente-estado");
  const botonEnviar = formulario.querySelector("button");
  const token = formulario.querySelector('[name="_csrf"]').value;

  function mostrarMensaje(texto, tipo) {
    const mensaje = document.createElement("p");
    mensaje.className = `asistente-mensaje ${tipo}`;
    mensaje.textContent = texto;
    mensajes.append(mensaje);
    mensajes.scrollTop = mensajes.scrollHeight;
  }

  function cambiarPanel(visible) {
    panel.hidden = !visible;
    abrir.setAttribute("aria-expanded", String(visible));
    if (visible) campo.focus();
    else abrir.focus();
  }

  abrir.addEventListener("click", () => cambiarPanel(panel.hidden));
  cerrar.addEventListener("click", () => cambiarPanel(false));

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const texto = campo.value.trim();
    if (!texto) return;
    mostrarMensaje(texto, "usuario");
    campo.value = "";
    botonEnviar.disabled = true;
    estado.textContent = "Escribiendo...";

    try {
      const respuesta = await fetch("api/asistente.php", {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify({ mensaje: texto }),
      });
      const datos = await respuesta.json();
      if (!respuesta.ok)
        throw new Error(datos.mensaje || "No se pudo enviar el mensaje.");
      mostrarMensaje(datos.respuesta, "bot");
      estado.textContent = "";
    } catch (error) {
      estado.textContent =
        error.message || "No se pudo conectar con el asistente.";
    } finally {
      botonEnviar.disabled = false;
      campo.focus();
    }
  });
})();
