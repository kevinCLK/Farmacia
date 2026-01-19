<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - VitalFarma
|--------------------------------------------------------------------------
|
| Rutas API con autenticación Sanctum y Rate Limiting implementado
| Todas las rutas requieren autenticación excepto login/registro
|
*/

// ============================================================================
// RUTAS PÚBLICAS (Sin autenticación)
// ============================================================================

Route::group(['prefix' => 'auth', 'middleware' => ['api', 'throttle:30,1']], function () {
    // 30 intentos por minuto para autenticación (previene fuerza bruta)
    Route::post('/login', 'AuthController@login');
    Route::post('/register', 'AuthController@register');
    Route::post('/forgot-password', 'AuthController@forgotPassword');
});

// ============================================================================
// RUTAS AUTENTICADAS - Rate Limiting General: 60 requests/minuto
// ============================================================================

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

    // User actual
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/logout', 'AuthController@logout');

    // ========================================================================
    // CLIENTES - CRUD Básico
    // ========================================================================
    Route::prefix('clientes')->group(function () {
        Route::get('/', 'ClienteControllerMejorado@listaCliente')
             ->middleware('can:viewAny,App\Models\Cliente');
        
        Route::get('/{id}', 'ClienteControllerMejorado@obtenerRegistroCliente')
             ->middleware('can:view,cliente');
        
        Route::post('/', 'ClienteControllerMejorado@nuevoRegistroCliente')
             ->middleware('can:create,App\Models\Cliente')
             ->name('clientes.store');
        
        Route::put('/{id}', 'ClienteControllerMejorado@editarRegistroCliente')
             ->middleware('can:update,cliente')
             ->name('clientes.update');
        
        Route::patch('/{id}/estado', 'ClienteControllerMejorado@cambiarEstadoCliente')
             ->middleware('can:update,cliente');
        
        Route::delete('/{id}', 'ClienteControllerMejorado@eliminarRegistroCliente')
             ->middleware('can:delete,cliente');

        // Búsquedas específicas
        Route::get('/buscar-ci/{ci}', 'ClienteControllerMejorado@buscarPorCI');
        
        // Información analítica
        Route::get('/{id}/estadisticas', 'ClienteControllerMejorado@obtenerEstadisticas')
             ->middleware('can:view,cliente');
    });

    // ========================================================================
    // PRODUCTOS - CRUD Básico
    // ========================================================================
    Route::prefix('productos')->group(function () {
        Route::get('/', 'ProductoControllerMejorado@listaProducto')
             ->middleware('can:viewAny,App\Models\Producto');
        
        Route::get('/{id}', 'ProductoControllerMejorado@obtenerRegistroProducto')
             ->middleware('can:view,producto');
        
        Route::post('/', 'ProductoControllerMejorado@nuevoRegistroProducto')
             ->middleware('can:create,App\Models\Producto')
             ->name('productos.store');
        
        Route::put('/{id}', 'ProductoControllerMejorado@editarRegistroProducto')
             ->middleware('can:update,producto')
             ->name('productos.update');
        
        Route::patch('/{id}/estado', 'ProductoControllerMejorado@cambiarEstadoProducto')
             ->middleware('can:update,producto');
        
        Route::delete('/{id}', 'ProductoControllerMejorado@eliminarRegistroProducto')
             ->middleware('can:delete,producto');

        // Búsquedas
        Route::get('/buscar/{id}', 'ProductoControllerMejorado@buscarProducto');

        // Información financiera
        Route::get('/{id}/resumen-financiero', 'ProductoControllerMejorado@obtenerResumenFinanciero')
             ->middleware('can:viewFinancial,producto');

        // Alertas de inventario
        Route::get('/alertas/bajo-stock', 'ProductoControllerMejorado@productosConBajoStock');
        Route::get('/alertas/proximo-vencimiento', 'ProductoControllerMejorado@productosProximosVencer');
    });

    // ========================================================================
    // VENTAS/COMPRAS - CRUD Básico
    // ========================================================================
    Route::prefix('compras')->group(function () {
        Route::get('/', 'VentaControllerMejorado@listaVenta')
             ->middleware('can:viewAny,App\Models\Compra');
        
        Route::get('/{id}', 'VentaControllerMejorado@obtenerRegistroVenta')
             ->middleware('can:view,venta');
        
        Route::post('/', 'VentaControllerMejorado@nuevoRegistroVenta')
             ->middleware('can:create,App\Models\Compra')
             ->name('compras.store');
        
        Route::patch('/{id}/anular', 'VentaControllerMejorado@anularVenta')
             ->middleware('can:delete,venta');

        // Reportes
        Route::get('/reportes/ventas', 'VentaControllerMejorado@reporteVentas')
             ->middleware('can:viewReport,App\Models\Compra');
        
        Route::get('/reportes/excel', 'VentaControllerMejorado@reporteExcel')
             ->middleware('can:viewReport,App\Models\Compra');
        
        Route::get('/reportes/pdf', 'VentaControllerMejorado@reportePDF')
             ->middleware('can:viewReport,App\Models\Compra');

        // Búsquedas
        Route::get('/cliente/buscar-carnet', 'VentaControllerMejorado@buscarCarnet');
        Route::get('/producto/buscar-producto', 'VentaControllerMejorado@buscarProducto');
    });

    // ========================================================================
    // PROVEEDORES - CRUD Básico
    // ========================================================================
    Route::prefix('proveedores')->group(function () {
        Route::get('/', 'ProveedorControllerMejorado@listaProveedor')
             ->middleware('can:viewAny,App\Models\Proveedore');
        
        Route::get('/{id}', 'ProveedorControllerMejorado@obtenerRegistroProveedor')
             ->middleware('can:view,proveedor');
        
        Route::post('/', 'ProveedorControllerMejorado@nuevoRegistroProveedor')
             ->middleware('can:create,App\Models\Proveedore')
             ->name('proveedores.store');
        
        Route::put('/{id}', 'ProveedorControllerMejorado@editarRegistroProveedor')
             ->middleware('can:update,proveedor')
             ->name('proveedores.update');
        
        Route::patch('/{id}/estado', 'ProveedorControllerMejorado@cambiarEstadoProveedor')
             ->middleware('can:update,proveedor');
        
        Route::delete('/{id}', 'ProveedorControllerMejorado@eliminarRegistroProveedor')
             ->middleware('can:delete,proveedor');

        // Filtros
        Route::get('/laboratorio/{laboratorio_id}', 'ProveedorControllerMejorado@obtenerPorLaboratorio');

        // Análisis
        Route::get('/{id}/desempeño', 'ProveedorControllerMejorado@obtenerDesempeño')
             ->middleware('can:viewPerformance,proveedor');
    });

    // ========================================================================
    // CATEGORÍAS - CRUD Básico
    // ========================================================================
    Route::prefix('categorias')->group(function () {
        Route::get('/', 'CategoriaControllerMejorado@listaCategoria');
        Route::get('/{id}', 'CategoriaControllerMejorado@obtenerRegistroCategoria');
        Route::post('/', 'CategoriaControllerMejorado@nuevoRegistroCategoria');
        Route::put('/{id}', 'CategoriaControllerMejorado@editarRegistroCategoria');
        Route::delete('/{id}', 'CategoriaControllerMejorado@eliminarRegistroCategoria');
    });

    // ========================================================================
    // LABORATORIOS - CRUD Básico
    // ========================================================================
    Route::prefix('laboratorios')->group(function () {
        Route::get('/', 'LaboratorioControllerMejorado@listaLaboratorio');
        Route::get('/{id}', 'LaboratorioControllerMejorado@obtenerRegistroLaboratorio');
        Route::post('/', 'LaboratorioControllerMejorado@nuevoRegistroLaboratorio');
        Route::put('/{id}', 'LaboratorioControllerMejorado@editarRegistroLaboratorio');
        Route::delete('/{id}', 'LaboratorioControllerMejorado@eliminarRegistroLaboratorio');
    });

    // ========================================================================
    // PRESENTACIONES - CRUD Básico
    // ========================================================================
    Route::prefix('presentaciones')->group(function () {
        Route::get('/', 'PresentacionControllerMejorado@listaPresentacion');
        Route::get('/{id}', 'PresentacionControllerMejorado@obtenerRegistroPresentacion');
        Route::post('/', 'PresentacionControllerMejorado@nuevoRegistroPresentacion');
        Route::put('/{id}', 'PresentacionControllerMejorado@editarRegistroPresentacion');
        Route::delete('/{id}', 'PresentacionControllerMejorado@eliminarRegistroPresentacion');
    });

    // ========================================================================
    // REPORTES Y DASHBOARDS - Solo para Gerentes y Admin
    // ========================================================================
    Route::prefix('reportes')->middleware(['role:admin,gerente'])->group(function () {
        // Dashboard principal
        Route::get('/dashboard', 'ReporteService@obtenerDashboard');

        // Reportes detallados
        Route::get('/ventas-periodo', 'ReporteService@reporteVentasPeriodo');
        Route::get('/inventario', 'ReporteService@reporteInventario');
        Route::get('/categorias', 'ReporteService@reporteCategorias');
        Route::get('/proveedores', 'ReporteService@reporteProveedores');
        Route::get('/clientes', 'ReporteService@reporteClientes');
        Route::get('/alertas', 'ReporteService@reporteAlertas');

        // Exportaciones
        Route::get('/exportar/excel', 'ReporteService@exportarExcel');
        Route::get('/exportar/pdf', 'ReporteService@exportarPDF');
    });

});

// ============================================================================
// RUTAS CON RATE LIMITING ESTRICTO (10 requests/minuto)
// Para operaciones sensibles
// ============================================================================

Route::middleware(['auth:sanctum', 'throttle:10,1'])->group(function () {
    // Operaciones de eliminación permanente
    Route::delete('/productos/{id}/permanent', 'ProductoControllerMejorado@eliminarPermanente')
         ->middleware('role:admin');
    
    Route::delete('/clientes/{id}/permanent', 'ClienteControllerMejorado@eliminarPermanente')
         ->middleware('role:admin');

    // Operaciones financieras críticas
    Route::post('/compras/procesamiento-masivo', 'VentaControllerMejorado@procesarMasivo')
         ->middleware('role:admin,gerente');
});

// ============================================================================
// CONFIGURACIÓN DE THROTTLE PERSONALIZADO
// ============================================================================
/*
 * En config/throttle.php, puedes configurar rates personalizadas:
 * 
 * 'throttle' => [
 *     'default' => '60,1',          // 60 requests por minuto
 *     'strict' => '10,1',           // 10 requests por minuto (sensible)
 *     'auth' => '30,1',             // 30 requests por minuto (autenticación)
 *     'api' => '60,1',              // 60 requests por minuto (API general)
 * ],
 */
