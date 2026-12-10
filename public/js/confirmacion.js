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

    const formulariosConfirmados = new WeakSet();

    function abrirConfirmacion(formulario, boton) {

        formularioPendiente = formulario;
        botonPendiente = boton;

        titulo.textContent =
            formulario.dataset.titulo || 'Confirmar acción';

        mensaje.textContent =
            formulario.dataset.confirmar ||
            '¿Estás seguro de realizar esta acción?';

        aceptar.textContent =
            formulario.dataset.boton || 'Confirmar';

        ventana.showModal();

        cancelar.focus();
    }

    document.addEventListener('submit', function (evento) {

        const formulario = evento.target;

        if (!(formulario instanceof HTMLFormElement)) {
            return;
        }

        if (!formulario.hasAttribute('data-confirmar')) {
            return;
        }

        if (formulariosConfirmados.has(formulario)) {
            formulariosConfirmados.delete(formulario);
            return;
        }

        if (evento.defaultPrevented) {
            return;
        }

        evento.preventDefault();

        if (ventana.open) {
            return;
        }

        abrirConfirmacion(formulario, evento.submitter);

    });

    cancelar.addEventListener('click', function () {

        ventana.close();

    });

    aceptar.addEventListener('click', function () {

        if (!formularioPendiente) {
            return;
        }

        const formulario = formularioPendiente;
        const boton = botonPendiente;

        ventana.close();

        formularioPendiente = null;
        botonPendiente = null;

        formulariosConfirmados.add(formulario);

        try {

            if (boton && boton.form === formulario) {
                formulario.requestSubmit(boton);
            } else {
                formulario.requestSubmit();
            }

        } finally {

            formulariosConfirmados.delete(formulario);

        }

    });

    ventana.addEventListener('close', function () {

        formularioPendiente = null;
        botonPendiente = null;

    });

});