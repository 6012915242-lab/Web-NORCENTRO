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
  const sugerencias = asistente.querySelector(".asistente-sugerencias");
  const estadoBusqueda = asistente.querySelector(".asistente-estado-busqueda");
  const botonEnviar = formulario.querySelector("button");
  const token = formulario.querySelector('[name="_csrf"]').value;
  let temporizadorBusqueda;
  let busquedaActual;
  let versionBusqueda = 0;

  async function solicitarApi(ruta, alternativa, opciones) {
    const respuesta = await fetch(ruta, opciones);
    return respuesta.status === 404 ? fetch(alternativa, opciones) : respuesta;
  }

  function limpiarSugerencias() {
    clearTimeout(temporizadorBusqueda);
    busquedaActual?.abort();
    versionBusqueda += 1;
    sugerencias.replaceChildren();
    sugerencias.hidden = true;
    estadoBusqueda.textContent = "";
  }

  async function buscarModelos(termino, version) {
    const controlador = new AbortController();
    busquedaActual = controlador;
    estadoBusqueda.textContent = "Buscando modelos...";

    try {
      const parametros = new URLSearchParams({ buscar: termino });
      const respuesta = await solicitarApi(`api/catalogo?${parametros}`, `api/catalogo.php?${parametros}`, {
        headers: { Accept: "application/json" },
        signal: controlador.signal,
      });
      if (!respuesta.ok) throw new Error("No se pudieron consultar los modelos.");
      const resultado = await respuesta.json();
      if (version !== versionBusqueda) return;
      if (!Array.isArray(resultado.datos)) throw new Error("Respuesta de catálogo inválida.");

      const botones = resultado.datos.slice(0, 4).map((moto) => {
        const boton = document.createElement("button");
        boton.type = "button";
        boton.textContent = `${moto.marca} ${moto.modelo}`;
        boton.addEventListener("click", () => {
          campo.value = `Precio de ${moto.marca} ${moto.modelo}`;
          limpiarSugerencias();
          campo.focus();
        });
        return boton;
      });
      sugerencias.replaceChildren(...botones);
      sugerencias.hidden = botones.length === 0;
      estadoBusqueda.textContent = botones.length ? "Modelos sugeridos:" : "";
    } catch (error) {
      if (error.name !== "AbortError" && version === versionBusqueda) {
        sugerencias.replaceChildren();
        sugerencias.hidden = true;
        estadoBusqueda.textContent = "No se pudieron cargar sugerencias. Puedes enviar tu pregunta.";
      }
    }
  }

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
    if (!visible) limpiarSugerencias();
    if (visible) campo.focus();
    else abrir.focus();
  }

  abrir.addEventListener("click", () => cambiarPanel(panel.hidden));
  cerrar.addEventListener("click", () => cambiarPanel(false));

  campo.addEventListener("input", () => {
    limpiarSugerencias();
    const termino = campo.value.trim();
    if (termino.length < 2 || termino.length > 100) return;
    const version = versionBusqueda;
    temporizadorBusqueda = setTimeout(() => buscarModelos(termino, version), 350);
  });

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const texto = campo.value.trim();
    if (!texto) return;
    limpiarSugerencias();
    mostrarMensaje(texto, "usuario");
    campo.value = "";
    botonEnviar.disabled = true;
    estado.textContent = "Escribiendo...";

    try {
      const respuesta = await solicitarApi("api/asistente", "api/asistente.php", {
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
