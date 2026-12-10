// Menú desplegable (hamburguesa) de la cabecera en tablet y móvil.
// En la barra deslizable del panel, deja visible la sección activa.
(() => {
  const activo = document.querySelector(".app-shell > .sidebar > a.active");
  const barra = activo?.parentElement;
  if (barra && barra.scrollWidth > barra.clientWidth) {
    barra.scrollLeft = activo.offsetLeft - (barra.clientWidth - activo.offsetWidth) / 2;
  }
})();

(() => {
  const cabecera = document.querySelector("[data-nc-header]");
  const boton = cabecera?.querySelector("[data-nc-menu-boton]");
  const menu = cabecera?.querySelector("#nc-menu");
  if (!cabecera || !boton || !menu) {
    return;
  }
  const escritorio = window.matchMedia("(min-width: 1024px)");

  const cambiarMenu = (abrir) => {
    cabecera.classList.toggle("nc-menu-abierto", abrir);
    boton.setAttribute("aria-expanded", String(abrir));
    boton.setAttribute("aria-label", abrir ? "Cerrar menú" : "Abrir menú");
  };

  boton.addEventListener("click", () => {
    const abrir = boton.getAttribute("aria-expanded") !== "true";
    cambiarMenu(abrir);
    if (abrir) {
      menu.querySelector("a")?.focus();
    }
  });

  // Se cierra al elegir una opción, al pulsar Escape, al tocar fuera o al pasar a escritorio.
  menu.addEventListener("click", (evento) => {
    if (evento.target.closest("a")) {
      cambiarMenu(false);
    }
  });
  document.addEventListener("keydown", (evento) => {
    if (evento.key === "Escape" && cabecera.classList.contains("nc-menu-abierto")) {
      cambiarMenu(false);
      boton.focus();
    }
  });
  document.addEventListener("click", (evento) => {
    if (cabecera.classList.contains("nc-menu-abierto") && !cabecera.contains(evento.target)) {
      cambiarMenu(false);
    }
  });
  escritorio.addEventListener("change", (consulta) => {
    if (consulta.matches) {
      cambiarMenu(false);
    }
  });
})();
