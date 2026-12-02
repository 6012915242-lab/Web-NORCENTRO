<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\AccesoDatos\ConsultaGuardadaDAO;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Permite guardar y consultar búsquedas del usuario autenticado. */
final class ConsultaGuardadaController extends Controller
{
    private function dao(): ConsultaGuardadaDAO
    {
        return new ConsultaGuardadaDAO(DB::connection()->getPdo());
    }

    public function index(Request $solicitud): JsonResponse
    {
        return response()->json(['data' => $this->dao()->listarDeUsuario((int) $solicitud->user()->getKey())]);
    }

    public function store(Request $solicitud): JsonResponse
    {
        $datos = $solicitud->validate(['termino' => ['required', 'string', 'max:100']]);
        $termino = trim($datos['termino']);
        if ($termino === '') {
            return response()->json(['message' => 'Escribe una búsqueda.'], 422);
        }

        $usuarioId = (int) $solicitud->user()->getKey();
        $dao = $this->dao();
        $id = $dao->crear($usuarioId, $termino);

        return response()->json(['data' => $dao->obtenerDeUsuario($id, $usuarioId)], 201);
    }

    public function show(Request $solicitud, int $id): JsonResponse
    {
        $consulta = $this->dao()->obtenerDeUsuario($id, (int) $solicitud->user()->getKey());

        return $consulta === null
            ? response()->json(['message' => 'Consulta no encontrada.'], 404)
            : response()->json(['data' => $consulta]);
    }

    public function destroy(Request $solicitud, int $id): JsonResponse
    {
        $eliminada = $this->dao()->eliminarDeUsuario($id, (int) $solicitud->user()->getKey());

        return $eliminada
            ? response()->json(['message' => 'Consulta eliminada.'])
            : response()->json(['message' => 'Consulta no encontrada.'], 404);
    }
}
