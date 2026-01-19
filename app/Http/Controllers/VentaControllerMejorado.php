<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompraRequest;
use App\Repositories\CompraRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\ProductoRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Codedge\Fpdf\Fpdf\Fpdf;

/**
 * VentaControllerMejorado
 * 
 * Controlador mejorado para gestión de ventas (compras)
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado, transacciones DB y reportes.
 */
class VentaControllerMejorado extends Controller
{
    protected CompraRepository $compraRepository;
    protected ClienteRepository $clienteRepository;
    protected ProductoRepository $productoRepository;
    protected Fpdf $fpdf;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(
        CompraRepository $compraRepository,
        ClienteRepository $clienteRepository,
        ProductoRepository $productoRepository
    ) {
        $this->compraRepository = $compraRepository;
        $this->clienteRepository = $clienteRepository;
        $this->productoRepository = $productoRepository;
        $this->fpdf = new Fpdf();
    }

    /**
     * Mostrar página de ventas con datos iniciales
     * 
     * GET /ventas
     * 
     * @return \Illuminate\View\View
     */
    public function ventaProductos()
    {
        try {
            // Obtener datos para los filtros
            $tipo_p = $this->obtenerPresentacionesActivas();
            $tipo_pro = $this->obtenerProveedoresActivos();
            $tipo_c = $this->obtenerCategoriasActivas();
            $tipo_l = $this->obtenerLaboratoriosActivos();
            $tipo_prod = $this->obtenerProductosActivos();

            // Obtener lista de ventas con todas las relaciones
            $listaVenta = $this->compraRepository->getAll([
                'estado' => 'ACTIVO'
            ]);

            Log::info('Página de ventas cargada', [
                'usuario' => auth()->user()->id ?? 'anonimo',
                'ventas_total' => count($listaVenta)
            ]);

            return view('ventas.ventaProductos_index', compact(
                'tipo_prod',
                'tipo_p',
                'tipo_pro',
                'tipo_c',
                'tipo_l',
                'listaVenta'
            ));
        } catch (\Exception $e) {
            Log::error('Error al cargar página de ventas', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al cargar ventas: ' . $e->getMessage());
        }
    }

    /**
     * Buscar cliente por carnet/CI
     * 
     * POST /ventas/buscar-cliente
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function buscarCarnet(Request $request)
    {
        try {
            $carnet = $request->post('carnet', '');

            if (empty($carnet)) {
                return response()->json([
                    'error' => 'Carnet es requerido'
                ], 400);
            }

            // Usar el método de buscar por CI del repositorio si existe
            $cliente = $this->clienteRepository->buscarPorCI($carnet);

            if (!$cliente) {
                Log::warning('Cliente no encontrado por CI', [
                    'carnet' => $carnet
                ]);

                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            Log::info('Cliente encontrado por CI', [
                'carnet' => $carnet,
                'cliente_id' => $cliente->id
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $cliente->id,
                    'nombre' => $cliente->nombre,
                    'paterno' => $cliente->paterno,
                    'materno' => $cliente->materno,
                    'celular' => $cliente->celular
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al buscar cliente por carnet', [
                'carnet' => $request->post('carnet'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error en búsqueda: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Buscar producto por nombre
     * 
     * GET /ventas/buscar-producto
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function buscarProducto(Request $request)
    {
        try {
            $nombre = $request->get('prod_nombre', '');

            if (empty($nombre)) {
                return response()->json([
                    'error' => 'Nombre del producto es requerido'
                ], 400);
            }

            // Usar el método de búsqueda del repositorio
            $producto = $this->productoRepository->buscarPorNombre($nombre);

            if (!$producto) {
                Log::warning('Producto no encontrado por nombre', [
                    'nombre' => $nombre
                ]);

                return response()->json([
                    'error' => 'Producto no encontrado'
                ], 404);
            }

            // Sanitizar output para prevenir XSS
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => (int) $producto->id,
                    'nombre' => htmlspecialchars($producto->nombre, ENT_QUOTES, 'UTF-8'),
                    'categoria' => htmlspecialchars($producto->categoria->nombre ?? '', ENT_QUOTES, 'UTF-8'),
                    'presentacion' => htmlspecialchars($producto->presentacion->nombre ?? '', ENT_QUOTES, 'UTF-8'),
                    'proveedor' => htmlspecialchars($producto->proveedor->nombre ?? '', ENT_QUOTES, 'UTF-8'),
                    'proveedor_email' => htmlspecialchars($producto->proveedor->email ?? '', ENT_QUOTES, 'UTF-8'),
                    'proveedor_direccion' => htmlspecialchars($producto->proveedor->direccion ?? '', ENT_QUOTES, 'UTF-8'),
                    'precio_venta' => (float) $producto->precio_venta,
                    'fecha_vencimiento' => $producto->fecha_vencimiento,
                    'cantidad_disponible' => (int) $producto->cantidad
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al buscar producto por nombre', [
                'nombre' => $request->get('prod_nombre'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error en búsqueda: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear nueva venta (compra)
     * 
     * POST /ventas
     * 
     * @param StoreCompraRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroVenta(StoreCompraRequest $request)
    {
        try {
            DB::beginTransaction();

            $idcliente = $request->post('idcliente');
            $idproducto = $request->post('idproducto');
            $cantidad = $request->post('co_cantidad', 1);

            // Validar IDs
            if (!is_numeric($idcliente) || !is_numeric($idproducto)) {
                throw new \InvalidArgumentException('IDs inválidos');
            }

            // Verificar que el cliente existe
            $cliente = $this->clienteRepository->getById($idcliente);
            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            // Verificar que el producto existe
            $producto = $this->productoRepository->getById($idproducto);
            if (!$producto) {
                return response()->json([
                    'error' => 'Producto no encontrado'
                ], 404);
            }

            // Verificar stock disponible
            if ($producto->cantidad < $cantidad) {
                return response()->json([
                    'error' => 'Stock insuficiente. Disponible: ' . $producto->cantidad
                ], 400);
            }

            // Calcular precio total
            $precioTotal = (float)$producto->precio_venta * (int)$cantidad;

            // Crear la compra
            $data = [
                'idcliente' => $idcliente,
                'idproductos' => $idproducto,
                'co_cantidad' => $cantidad,
                'co_precio_total' => $precioTotal,
                'estado' => 'ACTIVO',
                'fecha_hora' => now()->toDateString()
            ];

            $compra = $this->compraRepository->create($data);

            // Descontar del stock del producto
            $this->productoRepository->descontarStock($idproducto, $cantidad);

            DB::commit();

            Log::info('Nueva venta creada', [
                'compra_id' => $compra->id,
                'cliente_id' => $idcliente,
                'producto_id' => $idproducto,
                'cantidad' => $cantidad,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada exitosamente',
                'id' => $compra->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear venta', [
                'error' => $e->getMessage(),
                'datos' => $request->only(['idcliente', 'idproducto', 'co_cantidad'])
            ]);

            return response()->json([
                'error' => 'Error al registrar venta: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Generar reporte de ventas en Excel
     * 
     * GET /ventas/reporte/excel
     * 
     * @return void
     */
    public function reporteExcel()
    {
        try {
            // Obtener todas las ventas no eliminadas
            $listaVenta = $this->compraRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            Log::info('Reporte Excel de ventas generado', [
                'cantidad_ventas' => count($listaVenta),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            // Headers para Excel
            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=reporte_ventas_" . date('Y-m-d') . ".xls");
            header("Pragma: no-cache");
            header("Expires: 0");

            // BOM para UTF-8
            echo "\xEF\xBB\xBF";

            echo '<table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>CI CLIENTE</th>
                        <th>EXPEDIDO</th>
                        <th>NOMBRE</th>
                        <th>PATERNO</th>
                        <th>MATERNO</th>
                        <th>CELULAR</th>
                        <th>PRODUCTO</th>
                        <th>CANTIDAD</th>
                        <th>PRECIO TOTAL</th>
                        <th>CATEGORÍA</th>
                        <th>PRESENTACIÓN</th>
                        <th>PROVEEDOR</th>
                        <th>ESTADO</th>
                        <th>FECHA VENTA</th>
                    </tr>
                </thead>
                <tbody>';

            $con = 1;
            foreach ($listaVenta as $venta) {
                echo '<tr>
                    <td>' . htmlspecialchars($con++, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->ci ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->expedido ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->nombre ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->paterno ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->materno ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->cliente->celular ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->producto->nombre ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->co_cantidad, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->co_precio_total, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->producto->categoria->nombre ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->producto->presentacion->nombre ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->producto->proveedor->nombre ?? '', ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->estado, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($venta->fecha_hora, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>';
            }

            echo '</tbody></table>';
            exit;
        } catch (\Exception $e) {
            Log::error('Error al generar reporte Excel de ventas', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al generar reporte: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar reporte de ventas en PDF
     * 
     * GET /ventas/reporte/pdf
     * 
     * @return void
     */
    public function reportePDF()
    {
        try {
            $listaVenta = $this->compraRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            Log::info('Reporte PDF de ventas generado', [
                'cantidad_ventas' => count($listaVenta),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            // Crear PDF
            $this->fpdf->AddPage('L', ['216', '279']);
            
            // Encabezado
            if (file_exists(public_path('alert/encabezado_acta_color1.png'))) {
                $this->fpdf->Image(public_path('alert/encabezado_acta_color1.png'), 40, 5, 190, 30, 'png');
            }

            $this->fpdf->SetFont('Arial', 'B', 25);
            $this->fpdf->SetTextColor(0, 51, 102);
            $this->fpdf->ln(20);
            $this->fpdf->Cell(250, 10, "LISTA DE VENTAS", 0, 1, 'C');

            // Encabezados de tabla
            $this->fpdf->ln(2);
            $this->fpdf->SetFont('Arial', 'B', 7);
            $this->fpdf->Cell(10, 6, "#", 1, 0, 'C');
            $this->fpdf->Cell(15, 6, "CI", 1, 0, 'C');
            $this->fpdf->Cell(15, 6, "CLIENTE", 1, 0, 'C');
            $this->fpdf->Cell(20, 6, "PRODUCTO", 1, 0, 'C');
            $this->fpdf->Cell(10, 6, "CANT", 1, 0, 'C');
            $this->fpdf->Cell(15, 6, "PRECIO", 1, 0, 'C');
            $this->fpdf->Cell(20, 6, "CATEGORÍA", 1, 0, 'C');
            $this->fpdf->Cell(15, 6, "PROVEEDOR", 1, 0, 'C');
            $this->fpdf->Cell(15, 6, "ESTADO", 1, 0, 'C');
            $this->fpdf->Cell(20, 6, "FECHA", 1, 1, 'C');

            // Datos
            $con = 1;
            foreach ($listaVenta as $venta) {
                $this->fpdf->SetFont('Arial', '', 6);
                $this->fpdf->Cell(10, 6, $con++, 1, 0, 'C');
                $this->fpdf->Cell(15, 6, substr($venta->cliente->ci ?? '', 0, 10), 1, 0, 'C');
                $this->fpdf->Cell(15, 6, substr($venta->cliente->nombre ?? '', 0, 10), 1, 0, 'C');
                $this->fpdf->Cell(20, 6, substr($venta->producto->nombre ?? '', 0, 12), 1, 0, 'C');
                $this->fpdf->Cell(10, 6, $venta->co_cantidad, 1, 0, 'C');
                $this->fpdf->Cell(15, 6, $venta->co_precio_total, 1, 0, 'C');
                $this->fpdf->Cell(20, 6, substr($venta->producto->categoria->nombre ?? '', 0, 12), 1, 0, 'C');
                $this->fpdf->Cell(15, 6, substr($venta->producto->proveedor->nombre ?? '', 0, 10), 1, 0, 'C');
                $this->fpdf->Cell(15, 6, $venta->estado, 1, 0, 'C');
                $this->fpdf->Cell(20, 6, $venta->fecha_hora, 1, 1, 'C');
            }

            $this->fpdf->Output();
            exit;
        } catch (\Exception $e) {
            Log::error('Error al generar reporte PDF de ventas', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al generar reporte: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Métodos auxiliares privados
     */

    /**
     * Obtener presentaciones activas
     */
    private function obtenerPresentacionesActivas()
    {
        return DB::table('presentaciones')
            ->where('estado', '=', 'ACTIVO')
            ->get();
    }

    /**
     * Obtener proveedores activos
     */
    private function obtenerProveedoresActivos()
    {
        return DB::table('proveedores')
            ->where('estado', '=', 'ACTIVO')
            ->get();
    }

    /**
     * Obtener categorías activas
     */
    private function obtenerCategoriasActivas()
    {
        return DB::table('categorias')
            ->where('estado', '=', 'ACTIVO')
            ->get();
    }

    /**
     * Obtener laboratorios activos
     */
    private function obtenerLaboratoriosActivos()
    {
        return DB::table('laboratorios')
            ->where('estado', '=', 'ACTIVO')
            ->get();
    }

    /**
     * Obtener productos activos
     */
    private function obtenerProductosActivos()
    {
        return DB::table('productos')
            ->where('estado', '=', 'ACTIVO')
            ->get();
    }
}
