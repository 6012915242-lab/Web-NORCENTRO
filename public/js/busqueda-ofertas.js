(() => {
  const campo = document.querySelector('#buscar-oferta');
  const estado = document.querySelector('#estado-ofertas');
  const total = document.querySelector('#total-ofertas');
  const etiqueta = document.querySelector('#etiqueta-ofertas');
  const vacio = document.querySelector('#ofertas-sin-resultados');
  const tarjetas = [...document.querySelectorAll('.offer-product-card[data-busqueda]')];

  if (!campo || !estado || !total || !etiqueta || !vacio) return;

  function normalizar(texto) {
    return texto.toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
  }

  campo.addEventListener('input', () => {
    const termino = normalizar(campo.value);
    let cantidad = 0;
    tarjetas.forEach((tarjeta) => {
      const visible = normalizar(tarjeta.dataset.busqueda).includes(termino);
      tarjeta.hidden = !visible;
      if (visible) cantidad += 1;
    });
    total.textContent = String(cantidad);
    etiqueta.textContent = cantidad === 1 ? 'modelo en oferta' : 'modelos en oferta';
    vacio.hidden = cantidad !== 0;
    estado.textContent = termino ? `${cantidad} ${cantidad === 1 ? 'resultado' : 'resultados'}` : '';
  });
})();
