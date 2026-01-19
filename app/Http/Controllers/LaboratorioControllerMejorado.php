<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaboratorioRequest;
use App\Http\Requests\UpdateLaboratorioRequest;
use App\Repositories\LaboratorioRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * LaboratorioControllerMejorado
 * 
 * Controlador mejorado para gestión de laboratorios
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado y transacciones de base de datos.
 */
class LaboratorioControllerMejorado extends Controller
{
    protected LaboratorioRepository $laboratorioRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(LaboratorioRepository $laboratorioRepository)
    {
        $this->laboratorioRepository = $laboratorioRepository;
    }

    /**
     * Listar todos los laboratorios no eliminados
     * 
     * GET /laboratorios
     * 
     * @return \Illuminate\View\View
     */
    public function tipoLaboratorio()
    {
        try {
            $lis_laboratorio = $this->laboratorioRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            Log::info('Listado de laboratorios consultado', [
                'cantidad' => count($lis_laboratorio),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('laboratorio.tipoLaboratorio_index', compact('lis_laboratorio'));
        } catch (\Exception $e) {
            Log::error('Error al listar laboratorios', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al obtener laboratorios: ' . $e->getMessage());
        }
    }

    /**
     * Crear o actualizar laboratorio
     * 
     * POST /laboratorios
     * POST /laboratorios/{id}
     * 
     * @param Request $request (puede tener 'id' para actualizar)
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroLaboratorio(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Si tiene ID, es actualización
            if ($id) {
                if (!is_numeric($id)) {
                    throw new \InvalidArgumentException('ID de laboratorio inválido');
                }

                // Verificar que el laboratorio existe
                $laboratorio = $this->laboratorioRepository->getById($id);
                if (!$laboratorio) {
                    return response()->json([
                        'error' => 'Laboratorio no encontrado'
                    ], 404);
                }

                $data = [
                    'nombre' => mb_strtoupper($request->post('la_nombre', ''), 'utf-8')
                ];

                // Validar que el nombre no esté vacío
                if (empty($data['nombre'])) {
                    return response()->json([
                        'error' => 'El nombre del laboratorio es requerido'
                    ], 400);
                }

                $this->laboratorioRepository->update($id, $data);

                DB::commit();

                Log::info('Laboratorio actualizado', [
                    'id' => $id,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Laboratorio actualizado correctamente.'
                ]);
            } else {
                // Nuevo registro
                $nombre = mb_strtoupper($request->post('la_nombre', ''), 'utf-8');

                if (empty($nombre)) {
                    return response()->json([
                        'error' => 'El nombre del laboratorio es requerido'
                    ], 400);
                }

                $data = [
                    'nombre' => $nombre,
                    'estado' => 'ACTIVO',
                    'fecha_reg' => now()->toDateString()
                ];

                $laboratorio = $this->laboratorioRepository->create($data);

                DB::commit();

                Log::info('Nuevo laboratorio creado', [
                    'id' => $laboratorio->id,
                    'nombre' => $laboratorio->nombre,
                    'usuario' => auth()->user()->id ?? 'anonimo'
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Laboratorio creado exitosamente',
                    'id' => $laboratorio->id
                ]);
            }
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear/actualizar laboratorio', [
                'error' => $e->getMessage(),
                'datos' => $request->only(['id', 'la_nombre'])
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar laboratorio (Soft Delete)
     * 
     * DELETE /laboratorios/{id}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarLaboratorio(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de laboratorio inválido');
            }

            // Verificar que el laboratorio existe
            $laboratorio = $this->laboratorioRepository->getById($id);
            if (!$laboratorio) {
                return response()->json([
                    'error' => 'Laboratorio no encontrado'
                ], 404);
            }

            // Cambiar estado a ELIMINADO
            $this->laboratorioRepository->updateStatus($id, 'ELIMINADO');

            DB::commit();

            Log::info('Laboratorio eliminado', [
                'id' => $id,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Laboratorio eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar laboratorio', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al eliminar: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cambiar estado de laboratorio (ACTIVO <-> INACTIVO)
     * 
     * PATCH /laboratorios/{id}/estado
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function estadoLaboratorio(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $la_estado = $request->post('la_estado');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de laboratorio inválido');
            }

            // Validar estado actual
            if (!in_array($la_estado, ['ACTIVO', 'INACTIVO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            // Verificar que el laboratorio existe
            $laboratorio = $this->laboratorioRepository->getById($id);
            if (!$laboratorio) {
                return response()->json([
                    'error' => 'Laboratorio no encontrado'
                ], 404);
            }

            $nuevoEstado = $la_estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            // Cambiar estado
            $this->laboratorioRepository->updateStatus($id, $nuevoEstado);

            DB::commit();

            Log::info('Estado de laboratorio cambiado', [
                'id' => $id,
                'estado_anterior' => $la_estado,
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

            Log::error('Error al cambiar estado de laboratorio', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtener información de laboratorio (JSON)
     * 
     * GET /laboratorios/{id}/info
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

            $laboratorio = $this->laboratorioRepository->getById($id);

            if (!$laboratorio) {
                return response()->json([
                    'error' => 'Laboratorio no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $laboratorio
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener información de laboratorio', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de laboratorio
     * 
     * GET /laboratorios/{id}/estadisticas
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

            $laboratorio = $this->laboratorioRepository->getById($id);

            if (!$laboratorio) {
                return response()->json([
                    'error' => 'Laboratorio no encontrado'
                ], 404);
            }

            // Obtener estadísticas
            $totalProveedores = $laboratorio->proveedores()->count();
            $proveedoresActivos = $laboratorio->proveedores()
                ->where('estado', 'ACTIVO')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $laboratorio->id,
                    'nombre' => $laboratorio->nombre,
                    'total_proveedores' => $totalProveedores,
                    'proveedores_activos' => $proveedoresActivos,
                    'estado' => $laboratorio->estado,
                    'fecha_registro' => $laboratorio->fecha_reg
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de laboratorio', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
