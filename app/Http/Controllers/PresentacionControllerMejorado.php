<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePresentacionRequest;
use App\Http\Requests\UpdatePresentacionRequest;
use App\Repositories\PresentacionRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PresentacionControllerMejorado
 * 
 * Controlador mejorado para gestión de presentaciones de productos
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado y transacciones de base de datos.
 */
class PresentacionControllerMejorado extends Controller
{
    protected PresentacionRepository $presentacionRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(PresentacionRepository $presentacionRepository)
    {
        $this->presentacionRepository = $presentacionRepository;
    }

    /**
     * Listar todas las presentaciones no eliminadas
     * 
     * GET /presentaciones
     * 
     * @return \Illuminate\View\View
     */
    public function tipoPresentacion()
    {
        try {
            $lis_presentacion = $this->presentacionRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            Log::info('Listado de presentaciones consultado', [
                'cantidad' => count($lis_presentacion),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('presentacione.tipoPresentacion_index', compact('lis_presentacion'));
        } catch (\Exception $e) {
            Log::error('Error al listar presentaciones', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al obtener presentaciones: ' . $e->getMessage());
        }
    }

    /**
     * Crear o actualizar presentación
     * 
     * POST /presentaciones
     * POST /presentaciones/{id}
     * 
     * @param Request $request (puede tener 'id' para actualizar)
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroPresentacion(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Si tiene ID, es actualización
            if ($id) {
                if (!is_numeric($id)) {
                    throw new \InvalidArgumentException('ID de presentación inválido');
                }

                // Verificar que la presentación existe
                $presentacion = $this->presentacionRepository->getById($id);
                if (!$presentacion) {
                    return response()->json([
                        'error' => 'Presentación no encontrada'
                    ], 404);
                }

                $data = [
                    'nombre' => mb_strtoupper($request->post('pre_nombre', ''), 'utf-8')
                ];

                // Validar que el nombre no esté vacío
                if (empty($data['nombre'])) {
                    return response()->json([
                        'error' => 'El nombre de la presentación es requerido'
                    ], 400);
                }

                $this->presentacionRepository->update($id, $data);

                DB::commit();

                Log::info('Presentación actualizada', [
                    'id' => $id,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Presentación actualizada correctamente.'
                ]);
            } else {
                // Nuevo registro
                $nombre = mb_strtoupper($request->post('pre_nombre', ''), 'utf-8');

                if (empty($nombre)) {
                    return response()->json([
                        'error' => 'El nombre de la presentación es requerido'
                    ], 400);
                }

                $data = [
                    'nombre' => $nombre,
                    'estado' => 'ACTIVO',
                    'fecha_reg' => now()->toDateString()
                ];

                $presentacion = $this->presentacionRepository->create($data);

                DB::commit();

                Log::info('Nueva presentación creada', [
                    'id' => $presentacion->id,
                    'nombre' => $presentacion->nombre,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Presentación creada exitosamente',
                    'id' => $presentacion->id
                ]);
            }
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear/actualizar presentación', [
                'error' => $e->getMessage(),
                'datos' => $request->only(['id', 'pre_nombre'])
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar presentación (Soft Delete)
     * 
     * DELETE /presentaciones/{id}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarPresentacion(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de presentación inválido');
            }

            // Verificar que la presentación existe
            $presentacion = $this->presentacionRepository->getById($id);
            if (!$presentacion) {
                return response()->json([
                    'error' => 'Presentación no encontrada'
                ], 404);
            }

            // Cambiar estado a ELIMINADO
            $this->presentacionRepository->updateStatus($id, 'ELIMINADO');

            DB::commit();

            Log::info('Presentación eliminada', [
                'id' => $id,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Presentación eliminada exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar presentación', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al eliminar: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cambiar estado de presentación (ACTIVO <-> INACTIVO)
     * 
     * PATCH /presentaciones/{id}/estado
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function estadoPresentacion(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $pre_estado = $request->post('pre_estado');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de presentación inválido');
            }

            // Validar estado actual
            if (!in_array($pre_estado, ['ACTIVO', 'INACTIVO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            // Verificar que la presentación existe
            $presentacion = $this->presentacionRepository->getById($id);
            if (!$presentacion) {
                return response()->json([
                    'error' => 'Presentación no encontrada'
                ], 404);
            }

            $nuevoEstado = $pre_estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            // Cambiar estado
            $this->presentacionRepository->updateStatus($id, $nuevoEstado);

            DB::commit();

            Log::info('Estado de presentación cambiado', [
                'id' => $id,
                'estado_anterior' => $pre_estado,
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

            Log::error('Error al cambiar estado de presentación', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtener información de presentación (JSON)
     * 
     * GET /presentaciones/{id}/info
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

            $presentacion = $this->presentacionRepository->getById($id);

            if (!$presentacion) {
                return response()->json([
                    'error' => 'Presentación no encontrada'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $presentacion
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener información de presentación', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de presentación
     * 
     * GET /presentaciones/{id}/estadisticas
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

            $presentacion = $this->presentacionRepository->getById($id);

            if (!$presentacion) {
                return response()->json([
                    'error' => 'Presentación no encontrada'
                ], 404);
            }

            // Obtener cantidad de productos con esta presentación
            $totalProductos = $presentacion->productos()->count();
            $productosActivos = $presentacion->productos()
                ->where('estado', 'ACTIVO')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $presentacion->id,
                    'nombre' => $presentacion->nombre,
                    'total_productos' => $totalProductos,
                    'productos_activos' => $productosActivos,
                    'estado' => $presentacion->estado,
                    'fecha_registro' => $presentacion->fecha_reg
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de presentación', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
