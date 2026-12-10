document.addEventListener('DOMContentLoaded', function () {

    const campos = document.querySelectorAll(
        'textarea[maxlength], input[type="text"][maxlength]'
    );

    let numeroContador = 0;

    campos.forEach(function (campo) {

        if (campo.readOnly || campo.disabled) {
            return;
        }

        const limite = campo.maxLength;

        if (limite <= 0) {
            return;
        }

        numeroContador++;

        campo.classList.add('con-contador');

        const contador = document.createElement('div');

        contador.className = 'contador-caracteres';
        contador.id = 'contador-caracteres-' + numeroContador;

        const cantidad = document.createElement('span');

        cantidad.className = 'cantidad';

        const separador = document.createElement('span');

        separador.textContent = '/';

        const maximo = document.createElement('span');

        maximo.className = 'limite';
        maximo.textContent = limite;

        const texto = document.createElement('span');

        texto.textContent = 'caracteres';

        contador.appendChild(cantidad);
        contador.appendChild(separador);
        contador.appendChild(maximo);
        contador.appendChild(texto);

        const mensaje = campo.nextElementSibling;

        if (mensaje && mensaje.classList.contains('mensaje-validacion')) {
            mensaje.insertAdjacentElement('afterend', contador);
        } else {
            campo.insertAdjacentElement('afterend', contador);
        }

        const descripcion = campo.getAttribute('aria-describedby');

        campo.setAttribute(
            'aria-describedby',
            descripcion ? descripcion + ' ' + contador.id : contador.id
        );

        function actualizarContador() {

            const caracteres = campo.value.length;
            const porcentaje = (caracteres / limite) * 100;

            cantidad.textContent = caracteres;

            contador.classList.remove('alerta', 'completo');

            if (porcentaje >= 100) {

                contador.classList.add('completo');

            } else if (porcentaje >= 80) {

                contador.classList.add('alerta');

            }
        }

        campo.addEventListener('input', actualizarContador);

        campo.addEventListener('change', actualizarContador);

        if (campo.form) {

            campo.form.addEventListener('reset', function () {
                setTimeout(actualizarContador, 0);
            });

        }

        actualizarContador();

    });

});