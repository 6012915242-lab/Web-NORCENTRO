
<?php

use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\ConsultaDniController;
use App\Http\Controllers\Api\ConsultaGuardadaController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\OfertaController;
use App\Http\Controllers\Api\SolicitudesCreditoController;
use App\Http\Controllers\Api\VentasController;
use App\Http\Middleware\ExigirSesionApi;
use App\Http\Middleware\VerificarPermiso;
use Illuminate\Support\Facades\Route;

Route::get('/motos', [CatalogoController::class, 'index'])->middleware('throttle:120,1')->name('api.motos.index');
Route::get('/motos/{id}', [CatalogoController::class, 'show'])->whereNumber('id')->middleware('throttle:120,1')->name('api.motos.show');

Route::middleware(['web', 'throttle:120,1', ExigirSesionApi::class])->group(function (): void {
    Route::get('/consultas-guardadas', [ConsultaGuardadaController::class, 'index']);
    Route::post('/consultas-guardadas', [ConsultaGuardadaController::class, 'store']);
    Route::get('/consultas-guardadas/{id}', [ConsultaGuardadaController::class, 'show'])->whereNumber('id');
    Route::delete('/consultas-guardadas/{id}', [ConsultaGuardadaController::class, 'destroy'])->whereNumber('id');
    Route::middleware(VerificarPermiso::class.':ventas.registrar')->group(function (): void {
        Route::get('/ventas', [VentasController::class, 'index']);
        Route::get('/ventas/{id}', [VentasController::class, 'show'])->whereNumber('id');
        Route::post('/ventas', [VentasController::class, 'store']);
    });

    Route::middleware(VerificarPermiso::class.':creditos.revisar')->group(function (): void {
        Route::get('/solicitudes-credito', [SolicitudesCreditoController::class, 'index']);
        Route::post('/solicitudes-credito/{id}/evaluacion', [SolicitudesCreditoController::class, 'evaluar'])
            ->whereNumber('id');
        Route::get('/creditos', [VentasController::class, 'creditos']);
        Route::get('/creditos/{id}/cuotas', [VentasController::class, 'cuotas'])->whereNumber('id');
        Route::post('/creditos/pagos', [VentasController::class, 'pagar']);
    });

    Route::middleware(VerificarPermiso::class.':ofertas.gestionar')->group(function (): void {
        Route::get('/ofertas', [OfertaController::class, 'index']);
        Route::post('/ofertas', [OfertaController::class, 'store']);
        Route::put('/ofertas/{id}', [OfertaController::class, 'update'])->whereNumber('id');
        Route::delete('/ofertas/{id}', [OfertaController::class, 'destroy'])->whereNumber('id');
    });

    Route::middleware(VerificarPermiso::class.':inventario.gestionar')->group(function (): void {
        Route::get('/inventario', [InventarioController::class, 'index']);
        Route::post('/inventario', [InventarioController::class, 'store']);
    });

    Route::middleware(VerificarPermiso::class.':clientes.gestionar')->group(function (): void {
        Route::post('/consulta-dni', [ConsultaDniController::class, 'consultar'])
            ->middleware('throttle:10,1');
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::get('/clientes/{id}', [ClienteController::class, 'show'])->whereNumber('id');
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::put('/clientes/{id}', [ClienteController::class, 'update'])->whereNumber('id');
    });

    Route::delete('/clientes/{id}', [ClienteController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware(VerificarPermiso::class.':clientes.desactivar');
});
