<?php
http_response_code(404);

$rutaPublica = str_replace('\\', '/', __DIR__);
$raizServidor = rtrim(
    str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']),
    '/'
);

$rutaBase = '';

if (strpos($rutaPublica, $raizServidor . '/') === 0) {
    $rutaBase = substr($rutaPublica, strlen($raizServidor));
}

$rutaBase = htmlspecialchars(
    $rutaBase,
    ENT_QUOTES,
    'UTF-8'
);
?>

<!doctype html>
<html lang="es">
<head>

    <meta charset="utf-8">

    <meta name="viewport"
            content="width=device-width, initial-scale=1">

    <meta name="robots" content="noindex">

    <title>Página no encontrada | NORCENTRO</title>

    <link rel="stylesheet"
            href="<?= $rutaBase ?>/css/error-404.css?v=1">

    <link rel="icon"
            href="<?= $rutaBase ?>/img/brand/norcentro-emblema-32.png">

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #17191d;
        }

        .error-404 {
            min-height: 100vh;
            box-sizing: border-box;
        }
    </style>

</head>

<body>

    <main class="error-404">

        <div class="error-404-contenido">

            <img class="error-404-logo"
                src="<?= $rutaBase ?>/img/brand/norcentro_logo_completo.jpg"
                alt="NORCENTRO">

            <p class="error-404-numero">404</p>

            <h1 class="error-404-titulo">
                Página no encontrada
            </h1>

            <p class="error-404-texto">
                La página que estás buscando no existe,
                fue eliminada o cambió de dirección.
                Puedes regresar al inicio y continuar navegando.
            </p>

            <div class="error-404-botones">

                <a class="error-404-inicio"
                    href="<?= $rutaBase ?>/index.php?page=inicio">
                    Volver al inicio
                </a>

                <a class="error-404-catalogo"
                    href="<?= $rutaBase ?>/index.php?page=catalogo">
                    Ver catálogo
                </a>

            </div>

            <p class="error-404-ayuda">

                ¿Necesitas ayuda?

                <a href="<?= $rutaBase ?>/index.php?page=contacto">
                    Contáctanos
                </a>

            </p>

            <p class="error-404-ayuda">
                &copy; <?= date('Y') ?> Norcentro S.A.C.
            </p>

        </div>

    </main>

</body>
</html>