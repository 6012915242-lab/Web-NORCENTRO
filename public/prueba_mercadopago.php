<?php

header('Content-Type: text/plain; charset=utf-8');

$token = getenv('MP_ACCESS_TOKEN');

if ($token === false || trim($token) === '') {
    echo "ERROR: Access Token no configurado.";
} else {
    echo "CORRECTO: Access Token configurado.";
}

?>
