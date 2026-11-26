<?php
require __DIR__.'/../storage/stock/stock.php';
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GraficasController;
use App\Http\Controllers\ReporteManagementController;
use App\Http\Controllers\HerramentalStatsController;
use App\Http\Controllers\VacacionesController;


// [Dashboard de Reportes]
Route::get('/', [GraficasController::class, 'index'])->name('graficas.index');
Route::get('/graficas/export', [GraficasController::class, 'export'])->name('graficas.export');

// [Dashboard de estadísticas de herramentales]
Route::get('/herramentales', [HerramentalStatsController::class, 'dashboard'])->name('herramentales.stats');

// [Calendario y gestión de vacaciones]
Route::prefix('/vacaciones')->name('vacaciones.')->group(function () {
    Route::get('/', [VacacionesController::class, 'calendario'])->name('calendario');
    Route::post('/', [VacacionesController::class, 'crear_vacaciones'])->name('store');
    Route::post('/autorizar', [VacacionesController::class, 'autorizar_vacaciones'])->name('autorizar');
    Route::post('/rechazar', [VacacionesController::class, 'rechazar_vacaciones'])->name('rechazar');
    Route::post('/retirar', [VacacionesController::class, 'retirar_peticion'])->name('retirar');
});
