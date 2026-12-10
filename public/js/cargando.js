const pantallaCarga = document.getElementById('pantalla-carga');

if (pantallaCarga) {

    let tiempoMaximo;

    function ocultarCarga() {
        clearTimeout(tiempoMaximo);
        pantallaCarga.classList.add('ocultar');
    }

    if (document.readyState !== 'complete') {
        pantallaCarga.hidden = false;

        tiempoMaximo = setTimeout(ocultarCarga, 5000);

        window.addEventListener('load', ocultarCarga);
    }

    window.addEventListener('pageshow', function (evento) {
        if (evento.persisted) {
            ocultarCarga();
        }
    });
}