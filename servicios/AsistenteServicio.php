<?php

declare(strict_types=1);

namespace App\Servicios;

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;

/** Responde consultas frecuentes con información pública de Norcentro. */
final class AsistenteServicio
{
    public function __construct(private MotoDAO $motos, private OfertaDAO $ofertas) {}

    public function responderInteligente(string $mensaje, array $historial): array
    {
        // No enviar identificadores personales evidentes al proveedor externo.
        if (preg_match('/\b\d{8,}\b|[\w.+-]+@[\w.-]+\.[a-z]{2,}/i', $mensaje)) {
            return ['respuesta'=>'Por seguridad, no compartas DNI, teléfonos, correos ni datos bancarios aquí. Puedes consultar por modelos y precios sin datos personales.', 'modo'=>'local'];
        }
        try {
            $ofertas = (new OfertasCatalogoServicio)->agruparPorMoto($this->ofertas->activas());
            $catalogo = array_map(static function (array $moto) use ($ofertas): array {
                $oferta = $ofertas[(int)$moto['id']] ?? null;
                return [
                    'marca' => $moto['marca'],
                    'modelo' => $moto['modelo'],
                    'precio_soles' => (float) $moto['precio'],
                    'precio_oferta_soles' => $oferta ? (float) $oferta['precio_oferta'] : null,
                    'oferta_hasta' => $oferta['fecha_fin'] ?? null,
                    'disponibles' => (int) $moto['disponibles'],
                    'cilindrada_cc' => (int) $moto['cilindrada'],
                    'anio' => $moto['anio'] ?? null,
                    'descripcion' => mb_substr((string) ($moto['descripcion'] ?? ''), 0, 1200),
                ];
            }, $this->motos->listar());
            return ['respuesta'=>(new GeminiServicio())->responder($mensaje, $catalogo, $historial), 'modo'=>'gemini'];
        } catch (\Throwable $error) {
            $detalle = $error instanceof \RuntimeException && preg_match('/^Gemini HTTP \d+$/', $error->getMessage())
                ? $error->getMessage()
                : 'modo respaldo';
            error_log('Asistente Gemini: '.get_class($error).' '.$detalle);
            return ['respuesta'=>$this->responder($mensaje), 'modo'=>'local'];
        }
    }

    public function responder(string $mensaje): string
    {
        $texto = mb_strtolower(trim($mensaje), 'UTF-8');

        // Reconoce consultas de terreno sin asignar características que el catálogo no confirma.
        if ($this->contiene($texto, ['todoterreno', 'todo terreno', 'off road', 'off-road', 'trocha', 'tierra', 'campo'])
            || preg_match('/\b(?:troch|trocah|trohca)\b/u', $texto) === 1) {
            $catalogo = $this->motos->listar();
            $opciones = [];
            foreach ($catalogo as $moto) {
                $descripcion = mb_strtolower((string) ($moto['descripcion'] ?? ''), 'UTF-8');
                if ((int) $moto['disponibles'] > 0
                    && $this->contiene($descripcion, ['todoterreno', 'todo terreno', 'off road', 'off-road', 'doble propósito', 'doble proposito'])) {
                    $opciones[] = $moto['marca'].' '.$moto['modelo'];
                }
            }

            return $opciones
                ? 'Según las descripciones del catálogo, podrías consultar: '.implode(', ', array_slice($opciones, 0, 5)).'. Confirma con un asesor si son adecuadas para tu ruta.'
                : 'No encuentro una moto identificada como todoterreno en el catálogo actual. Consulta con un asesor por WhatsApp y cuéntale qué terreno recorrerás.';
        }
        if ($this->contiene($texto, ['horario', 'atienden', 'abren', 'cierran'])) {
            return 'Atendemos de lunes a sábado de 9:00 a 19:00.';
        }
        if ($this->contiene($texto, ['direccion', 'dirección', 'ubicacion', 'ubicación', 'donde estan', 'dónde están'])) {
            return 'Estamos en Jr. Héroes del Cenepa 1499, Bagua, Amazonas.';
        }
        if ($this->contiene($texto, ['contacto', 'whatsapp', 'telefono', 'teléfono', 'asesor'])) {
            return 'Puedes escribirnos o llamarnos al WhatsApp +51 900 286 035.';
        }
        if ($this->contiene($texto, ['credito', 'crédito', 'cuotas', 'financiamiento'])) {
            return 'Puedes solicitar una compra a crédito desde la ficha de una moto. El equipo revisará tu solicitud y confirmará las condiciones.';
        }
        if ($this->contiene($texto, ['envío', 'envio', 'entrega', 'delivery', 'despacho'])) {
            return 'Para conocer las opciones de entrega y su costo, consulta con el equipo de Norcentro por WhatsApp antes de realizar tu compra.';
        }
        if ($this->contiene($texto, ['garantía', 'garantia', 'servicio técnico', 'servicio tecnico', 'mantenimiento'])) {
            return 'La garantía de las motocicletas es de 2 años o 36 000 km. Consulta los términos y condiciones con un asesor de Norcentro.';
        }
        if ($this->contiene($texto, ['pago', 'pagar', 'contado', 'mercado pago'])) {
            return 'En la ficha puedes agregar la moto al carrito y continuar con la compra al contado. La disponibilidad del pago se confirma al procesar el pedido.';
        }

        $catalogo = $this->motos->listar();
        $ofertas = (new OfertasCatalogoServicio)->agruparPorMoto($this->ofertas->activas());
        if ($this->contiene($texto, ['presupuesto', 'menos de', 'hasta s/', 'hasta soles'])
            && preg_match('/(?:s\/\s*)?(\d[\d,.]*)/u', $texto, $coincidencia)) {
            $limite = (float) str_replace(',', '', $coincidencia[1]);
            $opciones = [];
            foreach ($catalogo as $moto) {
                $oferta = $ofertas[(int) $moto['id']] ?? null;
                $precio = (float) ($oferta['precio_oferta'] ?? $moto['precio']);
                if ((int) $moto['disponibles'] > 0 && $precio <= $limite) {
                    $opciones[] = $moto['marca'].' '.$moto['modelo'].' (S/ '.number_format($precio, 2, '.', ',').')';
                }
            }

            return $opciones
                ? 'Opciones dentro de tu presupuesto: '.implode(', ', array_slice($opciones, 0, 5)).'.'
                : 'No encontramos motos disponibles dentro de ese presupuesto. Consulta el catálogo o escríbenos por WhatsApp.';
        }
        foreach ($catalogo as $moto) {
            $modelo = mb_strtolower((string) $moto['modelo'], 'UTF-8');
            if ($modelo !== '' && str_contains($texto, $modelo)) {
                $oferta = $ofertas[(int) $moto['id']] ?? null;
                $precio = (float) ($oferta['precio_oferta'] ?? $moto['precio']);
                $disponibles = (int) $moto['disponibles'];

                return sprintf(
                    '%s %s: S/ %s%s. Unidades disponibles: %d. Consulta la ficha para ver colores y detalles.',
                    $moto['marca'],
                    $moto['modelo'],
                    number_format($precio, 2, '.', ','),
                    $oferta ? ' (oferta)' : '',
                    $disponibles
                );
            }
        }
        // Recomienda modelos disponibles basándose en la descripción registrada.
        $usos = [
            ['pregunta' => ['ciudad', 'urbano', 'urbana', 'trabajo', 'diario'], 'descripcion' => ['urbana', 'urbano', 'ciudad', 'uso diario'], 'nombre' => 'ciudad y uso diario'],
            ['pregunta' => ['deportiva', 'deportivo', 'deporte', 'carreras'], 'descripcion' => ['deportiva', 'deportivo'], 'nombre' => 'estilo deportivo'],
        ];
        foreach ($usos as $uso) {
            if (! $this->contiene($texto, $uso['pregunta'])) {
                continue;
            }
            $opciones = [];
            foreach ($catalogo as $moto) {
                $descripcion = mb_strtolower((string) ($moto['descripcion'] ?? ''), 'UTF-8');
                if ((int) $moto['disponibles'] > 0 && $this->contiene($descripcion, $uso['descripcion'])) {
                    $oferta = $ofertas[(int) $moto['id']] ?? null;
                    $precio = (float) ($oferta['precio_oferta'] ?? $moto['precio']);
                    $opciones[] = $moto['marca'].' '.$moto['modelo'].' (S/ '.number_format($precio, 2, '.', ',').')';
                }
            }

            return $opciones
                ? 'Para '.$uso['nombre'].', te sugiero revisar '.implode(', ', array_slice($opciones, 0, 3)).'. El catálogo describe estas motos para ese uso. También puedes escribir: presupuesto 10000.'
                : 'No encuentro modelos disponibles con esa descripción. Un asesor puede ayudarte a elegir por WhatsApp.';
        }
        if ($this->contiene($texto, ['recomienda', 'recomendaria', 'recomendaría', 'recomendacion', 'recomendación', 'cual elegir', 'cuál elegir', 'que moto', 'qué moto', 'cuál moto'])) {
            return 'Para recomendarte una moto, dime si la usarás en ciudad, buscas una deportiva o la necesitas para trocha, y cuánto deseas gastar.';
        }
        $coincidencias = [];
        foreach ($catalogo as $moto) {
            $marca = mb_strtolower((string) $moto['marca'], 'UTF-8');
            $cilindrada = (int) $moto['cilindrada'];
            $buscaCilindrada = preg_match('/\b'.preg_quote((string) $cilindrada, '/').'\s*cc\b/u', $texto);
            if ((int) $moto['disponibles'] > 0 && (($marca !== '' && str_contains($texto, $marca)) || $buscaCilindrada)) {
                $coincidencias[] = $moto['marca'].' '.$moto['modelo'].' ('.$cilindrada.' cc)';
            }
        }
        if ($coincidencias) {
            return 'Modelos disponibles: '.implode(', ', array_slice($coincidencias, 0, 5)).'. Escribe el nombre completo para consultar el precio.';
        }
        if ($this->contiene($texto, ['moto', 'catalogo', 'catálogo', 'modelos', 'disponibles', 'stock'])) {
            $disponibles = array_filter($catalogo, static fn (array $moto): bool => (int) $moto['disponibles'] > 0);
            $nombres = array_map(static fn (array $moto): string => $moto['marca'].' '.$moto['modelo'], array_slice($disponibles, 0, 5));

            return $nombres ? 'Algunos modelos disponibles son: '.implode(', ', $nombres).'. Escribe el nombre completo de un modelo para consultar su precio.' : 'Por el momento no hay motos disponibles. Puedes consultar con nuestro equipo por WhatsApp.';
        }
        if ($this->contiene($texto, ['hola', 'buenos dias', 'buenos días', 'buenas'])) {
            return '¡Hola! Puedo ayudarte con modelos, precios, disponibilidad, crédito, horarios y contacto.';
        }
        if ($this->contiene($texto, ['gracias', 'adios', 'adiós', 'chau'])) {
            return '¡Gracias por visitar Norcentro! Estamos para ayudarte.';
        }

        return 'Todavía no entiendo esa consulta. Pregúntame por un modelo, precio, crédito, horario o contacto, o comunícate con nuestro equipo por WhatsApp.';
    }

    private function contiene(string $texto, array $palabras): bool
    {
        foreach ($palabras as $palabra) {
            if (str_contains($texto, $palabra)) {
                return true;
            }
        }

        return false;
    }
}
