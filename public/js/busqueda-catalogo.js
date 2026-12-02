(() => {
  const campo = document.querySelector('#busqueda-rapida');
  const estado = document.querySelector('#estado-busqueda');
  const contador = document.querySelector('.catalog-result-count');
  const sinResultados = document.querySelector('#catalogo-sin-resultados');
  const tarjetas = [...document.querySelectorAll('.product-card[data-moto-id]')];

  if (!campo || !estado || !contador || !sinResultados) {
    return;
  }

  let temporizador;
  let peticionActual;
  let numeroBusqueda = 0;

  function mostrarTarjetas(ids) {
    let cantidad = 0;
    tarjetas.forEach((tarjeta) => {
      const visible = ids === null || ids.has(Number(tarjeta.dataset.motoId));
      tarjeta.hidden = !visible;
      if (visible) cantidad += 1;
    });

    contador.textContent = `${cantidad} ${cantidad === 1 ? 'modelo encontrado' : 'modelos encontrados'}`;
    sinResultados.hidden = cantidad > 0 || (ids === null && tarjetas.length === 0);
  }

  async function buscar(termino, numero) {
    const controlador = new AbortController();
    peticionActual = controlador;
    estado.textContent = 'Buscando motocicletas...';

    try {
      const parametros = new URLSearchParams({ buscar: termino });
      const respuesta = await fetch(`api/catalogo.php?${parametros}`, {
        headers: { Accept: 'application/json' },
        signal: controlador.signal,
      });
      if (!respuesta.ok) throw new Error('No se pudo completar la búsqueda.');

      const resultado = await respuesta.json();
      if (numero !== numeroBusqueda) return;
      if (!Array.isArray(resultado.datos)) throw new Error('Respuesta no válida.');

      mostrarTarjetas(new Set(resultado.datos.map((moto) => Number(moto.id))));
      estado.textContent = '';
    } catch (error) {
      if (error.name !== 'AbortError' && numero === numeroBusqueda) {
        mostrarTarjetas(null);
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
      mostrarTarjetas(null);
      estado.textContent = '';
      return;
    }

    estado.textContent = 'Preparando búsqueda...';
    temporizador = setTimeout(() => buscar(termino, numero), 350);
  });
})();
