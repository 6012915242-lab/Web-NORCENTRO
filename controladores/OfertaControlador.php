<?php

declare(strict_types=1);

namespace App\Controladores;

use App\AccesoDatos\OfertaDAO;
use App\Configuracion\Herramientas;
use App\Servicios\GestionOfertasServicio;
use DomainException;
use PDOException;

/** Controlador delgado de ofertas: delega las reglas de precios y fechas en GestionOfertasServicio. */
final class OfertaControlador
{
    private GestionOfertasServicio $servicioComercial;

    public function __construct(
        private OfertaDAO $dao,
        ?GestionOfertasServicio $servicioComercial = null
    ) {
        $this->servicioComercial = $servicioComercial ?? new GestionOfertasServicio;
    }

    public function guardar(array $post): never
    {
        try {
            $this->servicioComercial->validarYGuardarOferta($this->dao, $post);
            Herramientas::mostrarAviso('success', 'Oferta registrada. El banner público se actualizará según sus fechas.');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062 || ! str_contains($error->getMessage(), 'uq_oferta_moto_titulo_inicio')) {
                throw $error;
            }
            Herramientas::mostrarAviso('error', 'Ya existe una oferta para esta moto con el mismo título y fecha de inicio. Edita la oferta existente o cambia el título o la fecha.');
        }

        Herramientas::redirigir('ofertas');
    }

    public function actualizar(int $id, array $post): never
    {
        try {
            $this->servicioComercial->validarYActualizarOferta($this->dao, $id, $post);
            Herramientas::mostrarAviso('success', 'Oferta actualizada correctamente.');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062 || ! str_contains($error->getMessage(), 'uq_oferta_moto_titulo_inicio')) {
                throw $error;
            }
            Herramientas::mostrarAviso('error', 'Ya existe una oferta para esta moto con el mismo título y fecha de inicio. Edita la oferta existente o cambia el título o la fecha.');
        }

        Herramientas::redirigir('ofertas');
    }

    public function desactivar(int $id): never
    {
        try {
            $this->servicioComercial->desactivarOferta($this->dao, $id);
            Herramientas::mostrarAviso('success', 'Oferta desactivada.');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
        }

        Herramientas::redirigir('ofertas');
    }
}
