document.addEventListener('DOMContentLoaded', function () {

    const aviso = document.getElementById('aviso-conexion');

    if (!aviso) {
        return;
    }

    const titulo = document.getElementById('conexion-titulo');
    const mensaje = document.getElementById('conexion-mensaje');
    const icono = document.getElementById('conexion-icono');
    const cerrar = document.getElementById('cerrar-aviso-conexion');

    let temporizador = null;

    const iconoSinConexion = `
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 3l18 18"/>
            <path d="M8.5 16.5a5 5 0 0 1 7 0"/>
            <path d="M2 8.5a16 16 0 0 1 3-2"/>
            <path d="M9 4.5a16 16 0 0 1 13 4"/>
            <path d="M5 12.5a11 11 0 0 1 4-2"/>
            <path d="M14 10.5a11 11 0 0 1 5 2"/>
            <circle cx="12" cy="20" r="0.5"/>
        </svg>
    `;

    const iconoConConexion = `
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M2 8.5a16 16 0 0 1 20 0"/>
            <path d="M5 12.5a11 11 0 0 1 14 0"/>
            <path d="M8.5 16.5a5 5 0 0 1 7 0"/>
            <circle cx="12" cy="20" r="0.5"/>
        </svg>
    `;

    function ocultarAviso() {

        clearTimeout(temporizador);

        aviso.hidden = true;
    }

    function mostrarSinConexion() {

        clearTimeout(temporizador);

        aviso.classList.remove('con-conexion');
        aviso.classList.add('sin-conexion');

        icono.innerHTML = iconoSinConexion;

        titulo.textContent = 'Sin conexión';

        mensaje.textContent =
            'Revisa tu conexión a internet antes de continuar.';

        aviso.hidden = false;
    }

    function mostrarConConexion() {

        clearTimeout(temporizador);

        aviso.classList.remove('sin-conexion');
        aviso.classList.add('con-conexion');

        icono.innerHTML = iconoConConexion;

        titulo.textContent = 'Conexión restablecida';

        mensaje.textContent =
            'Ya puedes continuar utilizando NORCENTRO.';

        aviso.hidden = false;

        temporizador = setTimeout(function () {

            ocultarAviso();

        }, 5000);
    }

    window.addEventListener('offline', mostrarSinConexion);

    window.addEventListener('online', mostrarConConexion);

    cerrar.addEventListener('click', ocultarAviso);

    if (!navigator.onLine) {

        mostrarSinConexion();

    }

});