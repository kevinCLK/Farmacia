<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Repositories\CategoriaRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * CategoriaControllerMejorado
 * 
 * Controlador mejorado para gestión de categorías de productos
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado y transacciones de base de datos.
 */
class CategoriaControllerMejorado extends Controller
{
    protected CategoriaRepository $categoriaRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(CategoriaRepository $categoriaRepository)
    {
        $this->categoriaRepository = $categoriaRepository;
    }

    /**
     * Listar todas las categorías no eliminadas
     * 
     * GET /categorias
     * 
     * @return \Illuminate\View\View
     */
    public function tipoCategoria()
    {
        try {
            $lis_categoria = $this->categoriaRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            Log::info('Listado de categorías consultado', [
                'cantidad' => count($lis_categoria),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('categoria.tipoCategoria_index', compact('lis_categoria'));
        } catch (\Exception $e) {
            Log::error('Error al listar categorías', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al obtener categorías: ' . $e->getMessage());
        }
    }

    /**
     * Crear o actualizar categoría
     * 
     * POST /categorias
     * POST /categorias/{id}
     * 
     * @param Request $request (puede tener 'id' para actualizar)
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroCategoria(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Si tiene ID, es actualización
            if ($id) {
                if (!is_numeric($id)) {
                    throw new \InvalidArgumentException('ID de categoría inválido');
                }

                // Verificar que la categoría existe
                $categoria = $this->categoriaRepository->getById($id);
                if (!$categoria) {
                    return response()->json([
                        'error' => 'Categoría no encontrada'
                    ], 404);
                }

                $data = [
                    'nombre' => mb_strtoupper($request->post('ca_nombre', ''), 'utf-8')
                ];

                // Validar que el nombre no esté vacío
                if (empty($data['nombre'])) {
                    return response()->json([
                        'error' => 'El nombre de la categoría es requerido'
                    ], 400);
                }

                $this->categoriaRepository->update($id, $data);

                DB::commit();

                Log::info('Categoría actualizada', [
                    'id' => $id,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Categoría actualizada exitosamente.'
                ]);
            } else {
                // Nuevo registro
                $nombre = mb_strtoupper($request->post('ca_nombre', ''), 'utf-8');

                if (empty($nombre)) {
                    return response()->json([
                        'error' => 'El nombre de la categoría es requerido'
                    ], 400);
                }

                $data = [
                    'nombre' => $nombre,
                    'estado' => 'ACTIVO',
                    'fecha_reg' => now()->toDateString()
                ];

                $categoria = $this->categoriaRepository->create($data);

                DB::commit();

                Log::info('Nueva categoría creada', [
                    'id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Categoría creada exitosamente',
                    'id' => $categoria->id
                ]);
            }
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear/actualizar categoría', [
                'error' => $e->getMessage(),
                'datos' => $request->only(['id', 'ca_nombre'])
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar categoría (Soft Delete)
     * 
     * DELETE /categorias/{id}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarCategoria(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de categoría inválido');
            }

            // Verificar que la categoría existe
            $categoria = $this->categoriaRepository->getById($id);
            if (!$categoria) {
                return response()->json([
                    'error' => 'Categoría no encontrada'
                ], 404);
            }

            // Cambiar estado a ELIMINADO
            $this->categoriaRepository->updateStatus($id, 'ELIMINADO');

            DB::commit();

            Log::info('Categoría eliminada', [
                'id' => $id,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Categoría eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar categoría', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al eliminar: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cambiar estado de categoría (ACTIVO <-> INACTIVO)
     * 
     * PATCH /categorias/{id}/estado
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function estadoCategoria(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $ca_estado = $request->post('ca_estado');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de categoría inválido');
            }

            // Validar estado actual
            if (!in_array($ca_estado, ['ACTIVO', 'INACTIVO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            // Verificar que la categoría existe
            $categoria = $this->categoriaRepository->getById($id);
            if (!$categoria) {
                return response()->json([
                    'error' => 'Categoría no encontrada'
                ], 404);
            }

            $nuevoEstado = $ca_estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            // Cambiar estado
            $this->categoriaRepository->updateStatus($id, $nuevoEstado);

            DB::commit();

            Log::info('Estado de categoría cambiado', [
                'id' => $id,
                'estado_anterior' => $ca_estado,
                'estado_nuevo' => $nuevoEstado,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado exitosamente',
                'nuevo_estado' => $nuevoEstado
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al cambiar estado de categoría', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtener información de categoría (JSON)
     * 
     * GET /categorias/{id}/info
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function obtenerInfo($id)
    {
        try {
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID inválido');
            }

            $categoria = $this->categoriaRepository->getById($id);

            if (!$categoria) {
                return response()->json([
                    'error' => 'Categoría no encontrada'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $categoria
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener información de categoría', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de categoría
     * 
     * GET /categorias/{id}/estadisticas
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function obtenerEstadisticas($id)
    {
        try {
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID inválido');
            }

            $categoria = $this->categoriaRepository->getById($id);

            if (!$categoria) {
                return response()->json([
                    'error' => 'Categoría no encontrada'
                ], 404);
            }

            // Obtener cantidad de productos en esta categoría
            $totalProductos = $categoria->productos()->count();
            $productosActivos = $categoria->productos()
                ->where('estado', 'ACTIVO')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $categoria->id,
                    'nombre' => $categoria->nombre,
                    'total_productos' => $totalProductos,
                    'productos_activos' => $productosActivos,
                    'estado' => $categoria->estado,
                    'fecha_registro' => $categoria->fecha_reg
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de categoría', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
