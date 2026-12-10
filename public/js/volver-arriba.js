document.addEventListener('DOMContentLoaded', function () {

    const boton = document.getElementById('volver-arriba');

    if (!boton) {
        return;
    }

    function mostrarBoton() {
        if (window.scrollY > 300) {
            boton.classList.add('visible');
        } else {
            boton.classList.remove('visible');
        }
    }

    window.addEventListener('scroll', mostrarBoton, {
        passive: true
    });

    boton.addEventListener('click', function () {
        const reducirMovimiento = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;

        window.scrollTo({
            top: 0,
            behavior: reducirMovimiento ? 'auto' : 'smooth'
        });
    });

    mostrarBoton();
});