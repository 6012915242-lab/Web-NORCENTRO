document.addEventListener('DOMContentLoaded', function () {

    const ventana = document.getElementById('ventana-confirmacion');

    if (!ventana || typeof ventana.showModal !== 'function') {
        return;
    }

    const titulo = document.getElementById('confirmacion-titulo');
    const mensaje = document.getElementById('confirmacion-mensaje');
    const cancelar = document.getElementById('confirmacion-cancelar');
    const aceptar = document.getElementById('confirmacion-aceptar');

    let formularioPendiente = null;
    let botonPendiente = null;

    const confirmados = new WeakSet();

    document.addEventListener('submit', function (evento) {

        const formulario = evento.target;

        if (!(formulario instanceof HTMLFormElement)) {
            return;
        }

        if (!formulario.hasAttribute('data-confirmacion-personalizada')) {
            return;
        }

        if (confirmados.has(formulario)) {
            return;
        }

        evento.preventDefault();
        evento.stopImmediatePropagation();

        if (ventana.open) {
            return;
        }

        formularioPendiente = formulario;
        botonPendiente = evento.submitter;

        titulo.textContent =
            formulario.dataset.titulo || 'Confirmar acción';

        mensaje.textContent =
            formulario.dataset.confirmacionPersonalizada ||
            '¿Estás seguro de realizar esta acción?';

        aceptar.textContent =
            formulario.dataset.boton || 'Confirmar';

        ventana.showModal();

        cancelar.focus();

    }, true);

    cancelar.addEventListener('click', function () {

        formularioPendiente = null;
        botonPendiente = null;

        ventana.close();

    });

    aceptar.addEventListener('click', function () {

        if (!formularioPendiente) {
            return;
        }

        const formulario = formularioPendiente;
        const boton = botonPendiente;

        formularioPendiente = null;
        botonPendiente = null;

        ventana.close();

        confirmados.add(formulario);

        try {

            if (boton && boton.form === formulario) {
                formulario.requestSubmit(boton);
            } else {
                formulario.requestSubmit();
            }

        } finally {

            confirmados.delete(formulario);

        }

    });

    ventana.addEventListener('cancel', function () {

        formularioPendiente = null;
        botonPendiente = null;

    });

});