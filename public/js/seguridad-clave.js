document.addEventListener('DOMContentLoaded', function () {

    const pagina = new URLSearchParams(window.location.search).get('page');

    if (pagina === 'login') {
        return;
    }

    const campos = document.querySelectorAll('input[type="password"]');

    campos.forEach(function (campo) {

        const nombre = campo.name.toLowerCase();

        // No evaluar la contraseña actual ni la confirmación.
        if (
            nombre.includes('actual') ||
            nombre.includes('anterior') ||
            nombre.includes('confirm') ||
            nombre.includes('repetir')
        ) {
            return;
        }

        const contenedor = document.createElement('div');
        contenedor.className = 'seguridad-clave';

        contenedor.innerHTML = `
            <div class="barra-seguridad">
                <div class="nivel-seguridad"></div>
            </div>

            <p class="texto-seguridad" aria-live="polite">
                Seguridad de contraseña
            </p>

            <ul class="requisitos-clave">
                <li data-requisito="longitud">
                    Al menos 12 caracteres
                </li>
                <li data-requisito="mayuscula">
                    Una letra mayúscula
                </li>
                <li data-requisito="minuscula">
                    Una letra minúscula
                </li>
                <li data-requisito="numero">
                    Un número
                </li>
                <li data-requisito="especial">
                    Un carácter especial
                </li>
            </ul>
        `;

        const campoClave = campo.closest('.campo-clave') || campo;

        campoClave.insertAdjacentElement('afterend', contenedor);

        const barra = contenedor.querySelector('.nivel-seguridad');
        const texto = contenedor.querySelector('.texto-seguridad');

        function evaluarClave() {

            const clave = campo.value;

            const requisitos = {
                longitud: clave.length >= 12,
                mayuscula: /[A-Z]/.test(clave),
                minuscula: /[a-z]/.test(clave),
                numero: /[0-9]/.test(clave),
                especial: /[^a-zA-Z0-9\s]/.test(clave)
            };

            let puntos = 0;

            Object.keys(requisitos).forEach(function (requisito) {

                const elemento = contenedor.querySelector(
                    '[data-requisito="' + requisito + '"]'
                );

                elemento.classList.toggle(
                    'cumplido',
                    requisitos[requisito]
                );

                if (requisitos[requisito]) {
                    puntos++;
                }
            });

            barra.className = 'nivel-seguridad';
            texto.className = 'texto-seguridad';

            if (clave.length === 0) {

                texto.textContent = 'Seguridad de contraseña';

            } else if (clave.length < 8 || puntos <= 2) {

                barra.classList.add('debil');
                texto.classList.add('debil');
                texto.textContent = 'Contraseña débil';

            } else if (clave.length < 12 || puntos < 5) {

                barra.classList.add('regular');
                texto.classList.add('regular');
                texto.textContent = 'Contraseña regular';

            } else {

                barra.classList.add('fuerte');
                texto.classList.add('fuerte');
                texto.textContent = 'Contraseña fuerte';
            }
        }

        campo.addEventListener('input', evaluarClave);

        if (campo.form) {

            campo.form.addEventListener('reset', function () {
                setTimeout(evaluarClave, 0);
            });
        }

        evaluarClave();

    });

});