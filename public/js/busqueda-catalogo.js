// Consulta JSON y construye las tarjetas de los resultados en el navegador.
(() => {
  const campo = document.querySelector('#busqueda-rapida');
  const estado = document.querySelector('#estado-busqueda');
  const contador = document.querySelector('.catalog-result-count');
  const grid = document.querySelector('.catalog-brand-groups');
  if (!campo || !estado || !contador || !grid) return;

  const tarjetasOriginales = [...document.querySelectorAll('.product-card[data-moto-id]')];
  const contenidoOriginal = [...grid.children];
  const idsPermitidos = new Set(tarjetasOriginales.map((tarjeta) => Number(tarjeta.dataset.motoId)));

  let temporizador;
  let peticionActual;
  let numeroBusqueda = 0;

  function crearElemento(etiqueta, clase, texto) {
    const elemento = document.createElement(etiqueta);
    if (clase) elemento.className = clase;
    if (texto !== undefined) elemento.textContent = texto;
    return elemento;
  }

  function dinero(valor) {
    return `S/ ${Number(valor).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  function crearTarjeta(moto) {
    const id = Number(moto.id);
    const disponibles = Number(moto.disponibles);
    const url = `index.php?page=moto&id=${encodeURIComponent(id)}`;
    const articulo = crearElemento('article', 'product-card');
    articulo.dataset.motoId = String(id);

    const stock = crearElemento('span', `catalog-stock ${disponibles > 0 ? 'available' : 'unavailable'}`, disponibles > 0 ? 'Disponible' : 'Sin stock');
    const imagenLink = crearElemento('a', 'product-image');
    imagenLink.href = url;
    const imagen = crearElemento('img');
    imagen.src = moto.imagen;
    imagen.alt = `${moto.marca} ${moto.modelo}`;
    imagenLink.append(imagen);

    const informacion = crearElemento('div', 'product-info');
    const marca = crearElemento('span', 'eyebrow', moto.marca);
    const titulo = crearElemento('h3');
    const enlaceTitulo = crearElemento('a', 'product-title', moto.modelo);
    enlaceTitulo.href = url;
    titulo.append(enlaceTitulo);
    const caracteristicas = crearElemento('p', '', `${moto.cilindrada} cc · ${moto.anio}`);
    const descripcion = crearElemento('p', 'product-description', moto.descripcion);
    informacion.append(marca, titulo, caracteristicas, descripcion);

    if (Array.isArray(moto.colores) && moto.colores.length) {
      const filaColores = crearElemento('div', 'catalog-color-row');
      filaColores.append(crearElemento('span', '', 'Colores'));
      moto.colores.forEach((color) => {
        const enlace = crearElemento('a', 'catalog-color-swatch');
        enlace.href = `${url}&color=${encodeURIComponent(Number(color.id))}`;
        if (/^#[0-9a-f]{6}$/i.test(color.codigo_hex)) enlace.style.setProperty('--swatch-color', color.codigo_hex);
        enlace.title = color.nombre;
        enlace.setAttribute('aria-label', `Ver ${color.nombre}`);
        filaColores.append(enlace);
      });
      const masColores = crearElemento('a', 'catalog-color-more', 'Ver colores');
      masColores.href = url;
      filaColores.append(masColores);
      informacion.append(filaColores);
    }

    const precio = crearElemento('div', 'product-bottom');
    if (moto.en_oferta && moto.precio_normal !== null) precio.append(crearElemento('s', '', dinero(moto.precio_normal)));
    precio.append(crearElemento('strong', '', dinero(moto.precio)));
    precio.append(crearElemento('span', '', `${disponibles} disponibles`));

    const acciones = crearElemento('div', 'catalog-card-actions');
    const detalle = crearElemento('a', 'text-link detail-link', 'Ver ficha →');
    detalle.href = url;
    const boton = crearElemento('button', 'button primary add-to-cart', 'Agregar al carrito');
    boton.type = 'button';
    boton.disabled = disponibles < 1;
    boton.dataset.id = String(id);
    boton.dataset.name = `${moto.marca} ${moto.modelo}`;
    boton.dataset.price = String(moto.precio);
    boton.dataset.colorId = String(moto.colores?.[0]?.id || 0);
    boton.dataset.color = moto.colores?.[0]?.nombre || moto.color;
    boton.dataset.image = moto.imagen;
    acciones.append(detalle, boton);
    informacion.append(precio, acciones);
    articulo.append(stock, imagenLink, informacion);
    return articulo;
  }

  function agruparPorMarca(motos) {
    const grupos = new Map();
    motos.forEach((moto) => {
      if (!grupos.has(moto.marca)) grupos.set(moto.marca, []);
      grupos.get(moto.marca).push(moto);
    });
    return [...grupos.entries()].sort(([a], [b]) => a.localeCompare(b, 'es')).map(([marca, modelos]) => {
      const seccion = crearElemento('section', 'catalog-brand-section');
      const titulo = crearElemento('h2', 'catalog-brand-heading', marca);
      const tarjetas = crearElemento('div', 'product-grid');
      tarjetas.append(...modelos.map(crearTarjeta));
      seccion.append(titulo, tarjetas);
      return seccion;
    });
  }

  function actualizarContador(cantidad) {
    contador.textContent = `${cantidad} ${cantidad === 1 ? 'modelo encontrado' : 'modelos encontrados'}`;
  }

  function restaurarCatalogo() {
    grid.replaceChildren(...contenidoOriginal);
    actualizarContador(tarjetasOriginales.length);
  }

  async function buscar(termino, numero) {
    const controlador = new AbortController();
    peticionActual = controlador;
    estado.textContent = 'Buscando motocicletas...';

    try {
      const parametros = new URLSearchParams({
        buscar: termino
      });
      const respuesta = await fetch(`api/catalogo.php?${parametros}`, {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        signal: controlador.signal,
      });
      if (!respuesta.ok) throw new Error('No se pudo completar la búsqueda.');
      const resultado = await respuesta.json();
      if (numero !== numeroBusqueda) return;
      if (!Array.isArray(resultado.datos)) throw new Error('Respuesta no válida.');

      const motos = resultado.datos.filter((moto) => idsPermitidos.has(Number(moto.id)));
      if (motos.length) {
        grid.replaceChildren(...agruparPorMarca(motos));
      } else {
        const vacio = crearElemento('div', 'empty-state panel');
        vacio.append(crearElemento('p', '', 'No encontramos motos para esta búsqueda con los filtros seleccionados.'));
        grid.replaceChildren(vacio);
      }
      actualizarContador(motos.length);
      estado.textContent = '';
    } catch (error) {
      if (error.name !== 'AbortError' && numero === numeroBusqueda) {
        restaurarCatalogo();
        estado.textContent = 'No se pudo realizar la búsqueda. Inténtalo nuevamente.';
      }
    }
  }

  campo.addEventListener('input', () => {
    clearTimeout(temporizador);
    peticionActual?.abort();
    const numero = ++numeroBusqueda;
    const termino = campo.value.trim();
    if (!termino) {
      restaurarCatalogo();
      estado.textContent = '';
      return;
    }
    estado.textContent = 'Preparando búsqueda...';
    temporizador = setTimeout(() => buscar(termino, numero), 350);
  });
})();

// Efectos visuales: también se aplican a los resultados AJAX.
(() => {
  const grupos = document.querySelector('.catalog-page .catalog-brand-groups');
  if (!grupos) return;
  const vistos = new WeakSet();
  const observados = new Set();
  const reducir = window.matchMedia('(prefers-reduced-motion: reduce)');
  const observador = 'IntersectionObserver' in window ? new IntersectionObserver((entradas) => {
    entradas.forEach(({
      target,
      isIntersecting
    }) => {
      if (!isIntersecting) return;
      observador.unobserve(target);
      observados.delete(target);
      if (!reducir.matches) target.classList.add('catalog-reveal');
    });
  }, {
    threshold: 0.08
  }) : null;

  function preparar() {
    for (const elemento of observados) {
      if (!grupos.contains(elemento)) {
        observador.unobserve(elemento);
        observados.delete(elemento);
        vistos.delete(elemento);
      }
    }
    grupos.querySelectorAll('.catalog-brand-section').forEach(seccion => {
      const titulo = seccion.querySelector('.catalog-brand-heading');
      seccion.dataset.brand = (titulo?.textContent || '').trim().toLowerCase();
      seccion.querySelectorAll('.catalog-brand-heading, .product-card').forEach((elemento, indice) => {
        if (vistos.has(elemento)) return;
        vistos.add(elemento);
        elemento.style.setProperty('--reveal-delay', `${Math.min(indice % 4, 3) * 45}ms`);
        if (observador && !reducir.matches) {
          observados.add(elemento);
          observador.observe(elemento);
        }
      });
    });
  }
  preparar();
  new MutationObserver(preparar).observe(grupos, {
    childList: true,
    subtree: true
  });
})();
