(() => {
  const campo = document.querySelector('#busqueda-rapida');
  const estado = document.querySelector('#estado-busqueda');
  const lista = document.querySelector('#resultados-busqueda');

  if (!campo || !estado || !lista) {
    return;
  }

  let temporizador;
  let peticionActual;
  let numeroBusqueda = 0;

  async function buscar(termino, numero) {
    const controlador = new AbortController();
    peticionActual = controlador;
    estado.textContent = 'Buscando motocicletas...';
    lista.replaceChildren();
    lista.hidden = true;

    try {
      const parametros = new URLSearchParams({ buscar: termino });
      const respuesta = await fetch(`api/catalogo.php?${parametros}`, {
        headers: { Accept: 'application/json' },
        signal: controlador.signal,
      });

      if (!respuesta.ok) {
        throw new Error('No se pudo completar la búsqueda.');
      }

      const resultado = await respuesta.json();
      if (numero !== numeroBusqueda) {
        return;
      }

      estado.textContent = `${resultado.datos.length} modelo(s) encontrado(s).`;
      resultado.datos.forEach((moto) => {
        const elemento = document.createElement('li');
        const enlace = document.createElement('a');
        const detalle = document.createElement('span');

        enlace.href = `index.php?page=moto&id=${encodeURIComponent(moto.id)}`;
        enlace.textContent = `${moto.marca} ${moto.modelo}`;
        const precio = Number(moto.precio).toLocaleString('es-PE', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        });
        const oferta = moto.en_oferta ? ' · Oferta' : '';
        detalle.textContent =  ` · ${moto.cilindrada} cc · S/ ${precio}${oferta} · ${moto.disponibles} disponible(s)`;
        elemento.append(enlace, detalle);
        lista.append(elemento);
      });
      lista.hidden = resultado.datos.length === 0;
    } catch (error) {
      if (error.name !== 'AbortError' && numero === numeroBusqueda) {
        estado.textContent = 'No se pudo realizar la búsqueda. Prueba nuevamente.';
      }
    }
  }

  campo.addEventListener('input', () => {
    clearTimeout(temporizador);
    peticionActual?.abort();
    const numero = ++numeroBusqueda;
    const termino = campo.value.trim();
    lista.replaceChildren();
    lista.hidden = true;

    if (!termino) {
      estado.textContent = '';
      return;
    }

    estado.textContent = 'Preparando búsqueda...';
    temporizador = setTimeout(() => buscar(termino, numero), 350);
  });
})();
