<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repositories\ProductoRepository;
use App\Repositories\CategoriaRepository;
use App\Repositories\PresentacionRepository;
use App\Repositories\LaboratorioRepository;
use App\Repositories\ProveedorRepository;
use Codedge\Fpdf\Fpdf\Fpdf;

class productoControllerNew extends Controller
{
    protected ProductoRepository $productoRepository;
    protected CategoriaRepository $categoriaRepository;
    protected PresentacionRepository $presentacionRepository;
    protected LaboratorioRepository $laboratorioRepository;
    protected ProveedorRepository $proveedorRepository;

    public function __construct(
        ProductoRepository $productoRepository,
        CategoriaRepository $categoriaRepository,
        PresentacionRepository $presentacionRepository,
        LaboratorioRepository $laboratorioRepository,
        ProveedorRepository $proveedorRepository
    ) {
        $this->productoRepository = $productoRepository;
        $this->categoriaRepository = $categoriaRepository;
        $this->presentacionRepository = $presentacionRepository;
        $this->laboratorioRepository = $laboratorioRepository;
        $this->proveedorRepository = $proveedorRepository;
    }

    public function listaProducto()
    {
        try {
            $tipo_p = $this->presentacionRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_pro = $this->proveedorRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_c = $this->categoriaRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_l = $this->laboratorioRepository->getAll(['estado' => 'ACTIVO']);

            $lis_producto = $this->productoRepository->getAll(['estado' => 'ACTIVO']);

            return view('productos.listaProducto_index', compact('tipo_p', 'tipo_pro', 'tipo_c', 'tipo_l', 'lis_producto'));
        } catch (\Exception $e) {
            return back()->with('error', 'Error al obtener productos: ' . $e->getMessage());
        }
    }

    public function buscarProveedores(Request $request)
    {
        try {
            $laboratorioId = $request->post('Laboratorio');
            $proveedores = $this->proveedorRepository->search(['laboratorio_id' => $laboratorioId]);

            if ($proveedores->count() > 0) {
                $proveedor = $proveedores->first();
                $data = [
                    'id' => $proveedor['id'],
                    'nombre' => $proveedor['nombre'],
                    'email' => $proveedor['email'],
                    'telefono' => $proveedor['telefono'],
                    'direccion' => $proveedor['direccion'],
                ];
            } else {
                $data = null;
            }

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function nuevoRegistroProducto(Request $request)
    {
        try {
            $idproveedore = $request->post('idproveedore');

            // Validar que exista el proveedor
            $proveedor = $this->proveedorRepository->getById($idproveedore);

            $data = [
                'nombre' => mb_strtoupper($request->post('prod_nombre'), 'utf-8'),
                'cantidad' => $request->post('prod_cantidad'),
                'precio_compra' => $request->post('prod_precio_compra'),
                'precio_venta' => $request->post('prod_precio_venta'),
                'estado' => 'ACTIVO',
                'fecha_registro' => date('Y-m-d'),
                'fecha_vencimiento' => $request->post('prod_fecha_vencimiento'),
                'categoria_id' => $request->post('Categoria'),
                'presentacion_id' => $request->post('Presentacion'),
                'proveedor_id' => $idproveedore,
            ];

            $this->productoRepository->create($data);
            return response()->json(['success' => true, 'message' => 'Producto creado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function editarProducto(Request $request)
    {
        try {
            $idproductos = $request->post('id');
            $obj = $this->productoRepository->getById($idproductos);

            $tipo_p = $this->presentacionRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_pro = $this->proveedorRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_c = $this->categoriaRepository->getAll(['estado' => 'ACTIVO']);
            $tipo_l = $this->laboratorioRepository->getAll(['estado' => 'ACTIVO']);

            return view('productos.editarProducto', compact('obj', 'tipo_p', 'tipo_pro', 'tipo_c', 'tipo_l'))->render();
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function editarRegistroProducto(Request $request)
    {
        try {
            $idproducto = $request->post('idproducto');
            $idproveedore = $request->post('idproveedore');

            // Validar que exista el proveedor
            $proveedor = $this->proveedorRepository->getById($idproveedore);

            $data = [
                'nombre' => mb_strtoupper($request->post('prod_nombre'), 'utf-8'),
                'cantidad' => $request->post('prod_cantidad'),
                'precio_compra' => $request->post('prod_precio_compra'),
                'precio_venta' => $request->post('prod_precio_venta'),
                'fecha_vencimiento' => $request->post('prod_fecha_vencimiento'),
                'categoria_id' => $request->post('Categoria'),
                'presentacion_id' => $request->post('Presentacion'),
                'proveedor_id' => $idproveedore,
            ];

            $this->productoRepository->update($idproducto, $data);
            return response()->json(['status' => 'success', 'message' => 'Producto actualizado correctamente']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    public function eliminarProducto(Request $request)
    {
        try {
            $idproducto = $request->post('id');
            $this->productoRepository->updateStatus($idproducto, 'ELIMINADO');
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function estadoProducto(Request $request)
    {
        try {
            $id = $request->post('id');
            $prodEstado = $request->post('prod_estado');
            $nuevoEstado = $prodEstado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            $this->productoRepository->updateStatus($id, $nuevoEstado);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function reporteExcel()
    {
        try {
            $lis_producto = $this->productoRepository->getAll();

            header("Content-Type: application/vnd.ms-excel; charset=utf-8");
            header("Content-Disposition: attachment; filename=reporte_productos.xls");
            header("Pragma: no-cache");
            header("Expires: 0");
            echo "\xEF\xBB\xBF";

            echo '<table class="table">
                <thead>
                  <tr>
                   <th>#</th>
                    <th>NOMBRE</th>
                    <th>STOCK</th>
                    <th>PRECIO COMPRA</th>
                    <th>PRECIO VENTA</th>
                    <th>CATEGORÍA</th>
                    <th>PRESENTACIÓN</th>
                    <th>PROVEEDOR</th>
                    <th>FECHA REGISTRO</th>
                    <th>FECHA VENCIMIENTO</th>
                  </tr>
                </thead>
                <tbody>';

            $i = 1;
            foreach ($lis_producto as $producto) {
                echo '<tr>
                    <td>' . $i . '</td>
                    <td>' . $producto['nombre'] ?? '' . '</td>
                    <td>' . $producto['cantidad'] ?? '' . '</td>
                    <td>' . $producto['precio_compra'] ?? '' . '</td>
                    <td>' . $producto['precio_venta'] ?? '' . '</td>
                    <td>' . $producto['categoria_nombre'] ?? '' . '</td>
                    <td>' . $producto['presentacion_nombre'] ?? '' . '</td>
                    <td>' . $producto['proveedor_nombre'] ?? '' . '</td>
                    <td>' . $producto['fecha_registro'] ?? '' . '</td>
                    <td>' . $producto['fecha_vencimiento'] ?? '' . '</td>
                  </tr>';
                $i++;
            }

            echo '</tbody></table>';
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
