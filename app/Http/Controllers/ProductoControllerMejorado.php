<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;
use App\Repositories\ProductoRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class ProductoControllerMejorado extends Controller
{
    protected ProductoRepository $productoRepository;

    public function __construct(ProductoRepository $productoRepository)
    {
        $this->productoRepository = $productoRepository;
    }

    /**
     * Listar todos los productos
     */
    public function listaProducto(Request $request)
    {
        try {
            $filters = [
                'estado' => $request->input('estado'),
                'categoria' => $request->input('categoria'),
                'proveedor' => $request->input('proveedor'),
                'nombre' => $request->input('nombre'),
                'con_stock' => $request->input('con_stock'),
                'paginate' => true,
            ];

            $productos = $this->productoRepository->getAll($filters);

            // Obtener datos complementarios para los filtros
            $categorias = DB::table('categorias')
                ->where('ca_estado', 'ACTIVO')
                ->get();
            
            $proveedores = DB::table('proveedores')
                ->where('pro_estado', 'ACTIVO')
                ->get();

            return view('productos.listaProducto_index', compact('productos', 'categorias', 'proveedores'));
        } catch (Exception $e) {
            Log::error('Error al listar productos: ' . $e->getMessage());
            
            return redirect()->route('productos.index')
                ->with('error', 'Error al cargar los productos. Por favor, intente más tarde.');
        }
    }

    /**
     * Buscar proveedores por laboratorio
     */
    public function buscarProveedores(Request $request)
    {
        try {
            $laboratorioId = $request->post('Laboratorio');

            $proveedor = DB::table("proveedores")
                ->where('laboratorios_id', '=', $laboratorioId)
                ->first();

            if ($proveedor) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'id' => $proveedor->id,
                        'nombre' => $proveedor->pro_nombre,
                        'email' => $proveedor->pro_email,
                        'telefono' => $proveedor->pro_telefono,
                        'direccion' => $proveedor->pro_direccion,
                    ]
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Proveedor no encontrado.'
            ], 404);
        } catch (Exception $e) {
            Log::error('Error al buscar proveedores: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al buscar proveedores.'
            ], 500);
        }
    }

    /**
     * Crear nuevo producto
     */
    public function nuevoRegistroProducto(StoreProductoRequest $request)
    {
        try {
            DB::beginTransaction();

            $producto = $this->productoRepository->create(array_merge(
                $request->validated(),
                [
                    'prod_estado' => 'ACTIVO',
                    'prod_fecha_reg' => now(),
                ]
            ));

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Producto creado exitosamente.',
                'data' => $producto
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al crear producto: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al crear el producto. Por favor, intente nuevamente.'
            ], 500);
        }
    }

    /**
     * Obtener producto para edición
     */
    public function editarProducto(Request $request)
    {
        try {
            $idproducto = $request->post('id') ?? $request->get('id');
            
            $producto = $this->productoRepository->getById($idproducto);

            $categorias = DB::table('categorias')
                ->where('ca_estado', 'ACTIVO')
                ->get();
            
            $proveedores = DB::table('proveedores')
                ->where('pro_estado', 'ACTIVO')
                ->get();
            
            $presentaciones = DB::table('presentaciones')
                ->where('pre_estado', 'ACTIVO')
                ->get();

            return view('productos.editarProducto', compact('producto', 'categorias', 'proveedores', 'presentaciones'))->render();
        } catch (Exception $e) {
            Log::error('Error al obtener producto para edición: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al obtener el producto.'
            ], 500);
        }
    }

    /**
     * Actualizar producto
     */
    public function editarRegistroProducto(UpdateProductoRequest $request)
    {
        try {
            DB::beginTransaction();

            $idproducto = $request->post('idproducto') ?? $request->input('id');
            
            $this->productoRepository->update($idproducto, $request->validated());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Producto actualizado correctamente.'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar producto: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el producto.'
            ], 500);
        }
    }

    /**
     * Eliminar (soft delete) producto
     */
    public function eliminarProducto(Request $request)
    {
        try {
            DB::beginTransaction();

            $idproducto = $request->post('id');
            $this->productoRepository->delete($idproducto);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Producto eliminado correctamente.'
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al eliminar producto: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el producto.'
            ], 500);
        }
    }

    /**
     * Cambiar estado del producto
     */
    public function estadoProducto(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $estadoActual = $request->post('prod_estado');
            $nuevoEstado = $estadoActual === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            $this->productoRepository->cambiarEstado($id, $nuevoEstado);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Producto pasado a estado {$nuevoEstado}.",
                'nuevo_estado' => $nuevoEstado
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al cambiar estado del producto: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar el estado del producto.'
            ], 500);
        }
    }

    /**
     * Generar reporte Excel
     */
    public function reporteExcel()
    {
        try {
            $productos = $this->productoRepository->getAll();

            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=reporte_productos.xls");
            header("Pragma: no-cache");
            header("Expires: 0");
            echo "\xEF\xBB\xBF";

            echo '<table border="1">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>NOMBRE</th>
                        <th>STOCK</th>
                        <th>PRECIO COMPRA</th>
                        <th>PRECIO VENTA</th>
                        <th>CATEGORIA</th>
                        <th>PRESENTACIÓN</th>
                        <th>LABORATORIO</th>
                        <th>PROVEEDOR</th>
                        <th>EMAIL</th>
                        <th>TELÉFONO</th>
                        <th>DIRECCIÓN</th>
                        <th>ESTADO</th>
                        <th>FECHA REG.</th>
                        <th>FECHA VENCIMIENTO</th>
                    </tr>
                </thead>
                <tbody>';

            $contador = 1;
            foreach ($productos as $producto) {
                echo '<tr>
                    <td>' . $contador++ . '</td>
                    <td>' . htmlspecialchars($producto->prod_nombre) . '</td>
                    <td>' . $producto->prod_cantidad . '</td>
                    <td>' . number_format($producto->prod_precio_compra, 2) . '</td>
                    <td>' . number_format($producto->prod_precio_venta, 2) . '</td>
                    <td>' . htmlspecialchars($producto->categoria?->ca_nombre ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->presentacion?->pre_nombre ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->proveedor?->laboratorio?->la_nombre ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->proveedor?->pro_nombre ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->proveedor?->pro_email ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->proveedor?->pro_telefono ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($producto->proveedor?->pro_direccion ?? 'N/A') . '</td>
                    <td>' . $producto->prod_estado . '</td>
                    <td>' . ($producto->prod_fecha_reg?->format('Y-m-d') ?? 'N/A') . '</td>
                    <td>' . ($producto->prod_fecha_vencimiento?->format('Y-m-d') ?? 'N/A') . '</td>
                </tr>';
            }

            echo '</tbody></table>';
            exit;
        } catch (Exception $e) {
            Log::error('Error al generar reporte Excel: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error al generar el reporte.'
            ], 500);
        }
    }

    /**
     * Generar reporte PDF
     */
    public function reportePDF()
    {
        try {
            $productos = $this->productoRepository->getAll();

            // Implementar generación de PDF
            // Ejemplo usando FPDF o Laravel-DOMPDF
            return response()->json([
                'message' => 'Reporte PDF en desarrollo'
            ]);
        } catch (Exception $e) {
            Log::error('Error al generar reporte PDF: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al generar el reporte PDF.'
            ], 500);
        }
    }
}
