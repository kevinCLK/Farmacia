<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProveedorRequest;
use App\Http\Requests\UpdateProveedorRequest;
use App\Repositories\ProveedorRepository;
use App\Repositories\LaboratorioRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ProveedorControllerMejorado
 * 
 * Controlador mejorado para gestión de proveedores
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado y transacciones de base de datos.
 */
class ProveedorControllerMejorado extends Controller
{
    protected ProveedorRepository $proveedorRepository;
    protected LaboratorioRepository $laboratorioRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(
        ProveedorRepository $proveedorRepository,
        LaboratorioRepository $laboratorioRepository
    ) {
        $this->proveedorRepository = $proveedorRepository;
        $this->laboratorioRepository = $laboratorioRepository;
    }

    /**
     * Listar todos los proveedores no eliminados
     * 
     * GET /proveedores
     * 
     * @return \Illuminate\View\View
     */
    public function listaProveedor()
    {
        try {
            $lis_proveedor = $this->proveedorRepository->getAll([
                'estado' => '!ELIMINADO'
            ]);

            // Obtener laboratorios para el formulario
            $tipo_l = $this->laboratorioRepository->getAll([
                'estado' => 'ACTIVO'
            ]);

            Log::info('Listado de proveedores consultado', [
                'cantidad' => count($lis_proveedor),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('proveedor.listaProveedor_index', compact('tipo_l', 'lis_proveedor'));
        } catch (\Exception $e) {
            Log::error('Error al listar proveedores', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al obtener proveedores: ' . $e->getMessage());
        }
    }

    /**
     * Crear nuevo proveedor
     * 
     * POST /proveedores
     * 
     * @param StoreProveedorRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroProveedor(StoreProveedorRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['estado'] = 'ACTIVO';

            // Crear proveedor
            $proveedor = $this->proveedorRepository->create($data);

            DB::commit();

            Log::info('Nuevo proveedor creado', [
                'id' => $proveedor->id,
                'nombre' => $proveedor->nombre,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Proveedor creado exitosamente',
                'id' => $proveedor->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear proveedor', [
                'error' => $e->getMessage(),
                'datos' => $request->validated()
            ]);

            return response()->json([
                'error' => 'Error al crear proveedor: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mostrar formulario de edición
     * 
     * GET /proveedores/{id}/editar
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function editarProveedor(Request $request)
    {
        try {
            $idProveedor = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($idProveedor)) {
                throw new \InvalidArgumentException('ID de proveedor inválido');
            }

            $obj = $this->proveedorRepository->getById($idProveedor);

            if (!$obj) {
                return back()->with('error', 'Proveedor no encontrado');
            }

            // Obtener laboratorios para el select
            $tipo_l = $this->laboratorioRepository->getAll([
                'estado' => 'ACTIVO'
            ]);

            Log::info('Formulario de edición de proveedor cargado', [
                'id' => $idProveedor,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('proveedor.editarProveedor', compact('obj', 'tipo_l'));
        } catch (\Exception $e) {
            Log::error('Error al obtener proveedor para editar', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return back()->with('error', 'Error al obtener proveedor: ' . $e->getMessage());
        }
    }

    /**
     * Actualizar proveedor
     * 
     * PUT /proveedores/{id}
     * 
     * @param UpdateProveedorRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function editarRegistroProveedor(UpdateProveedorRequest $request)
    {
        try {
            DB::beginTransaction();

            $idproveedores = $request->post('idproveedores');

            // Validar que el ID sea numérico
            if (!is_numeric($idproveedores)) {
                throw new \InvalidArgumentException('ID de proveedor inválido');
            }

            // Verificar que el proveedor existe
            $proveedor = $this->proveedorRepository->getById($idproveedores);
            if (!$proveedor) {
                return response()->json([
                    'error' => 'Proveedor no encontrado'
                ], 404);
            }

            $data = $request->validated();

            // Actualizar proveedor
            $this->proveedorRepository->update($idproveedores, $data);

            DB::commit();

            Log::info('Proveedor actualizado', [
                'id' => $idproveedores,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Proveedor actualizado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al actualizar proveedor', [
                'id' => $request->post('idproveedores'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al actualizar proveedor: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar proveedor (Soft Delete)
     * 
     * DELETE /proveedores/{id}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarProveedor(Request $request)
    {
        try {
            DB::beginTransaction();

            $idproveedores = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($idproveedores)) {
                throw new \InvalidArgumentException('ID de proveedor inválido');
            }

            // Verificar que el proveedor existe
            $proveedor = $this->proveedorRepository->getById($idproveedores);
            if (!$proveedor) {
                return response()->json([
                    'error' => 'Proveedor no encontrado'
                ], 404);
            }

            // Cambiar estado a ELIMINADO
            $this->proveedorRepository->updateStatus($idproveedores, 'ELIMINADO');

            DB::commit();

            Log::info('Proveedor eliminado', [
                'id' => $idproveedores,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Proveedor eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar proveedor', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al eliminar proveedor: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cambiar estado de proveedor (ACTIVO <-> INACTIVO)
     * 
     * PATCH /proveedores/{id}/estado
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function estadoProveedor(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $pro_estado = $request->post('pro_estado');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de proveedor inválido');
            }

            // Validar estado actual
            if (!in_array($pro_estado, ['ACTIVO', 'INACTIVO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            // Verificar que el proveedor existe
            $proveedor = $this->proveedorRepository->getById($id);
            if (!$proveedor) {
                return response()->json([
                    'error' => 'Proveedor no encontrado'
                ], 404);
            }

            $nuevoEstado = $pro_estado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            // Cambiar estado
            $this->proveedorRepository->updateStatus($id, $nuevoEstado);

            DB::commit();

            Log::info('Estado de proveedor cambiado', [
                'id' => $id,
                'estado_anterior' => $pro_estado,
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

            Log::error('Error al cambiar estado de proveedor', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Obtener información de proveedor (JSON)
     * 
     * GET /proveedores/{id}/info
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

            $proveedor = $this->proveedorRepository->getById($id);

            if (!$proveedor) {
                return response()->json([
                    'error' => 'Proveedor no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $proveedor
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener información de proveedor', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener proveedores por laboratorio
     * 
     * GET /proveedores/laboratorio/{id}
     * 
     * @param int $idLaboratorio
     * @return \Illuminate\Http\JsonResponse
     */
    public function obtenerPorLaboratorio($idLaboratorio)
    {
        try {
            if (!is_numeric($idLaboratorio)) {
                throw new \InvalidArgumentException('ID de laboratorio inválido');
            }

            $proveedores = $this->proveedorRepository->obtenerPorLaboratorio($idLaboratorio);

            Log::info('Proveedores por laboratorio consultados', [
                'laboratorio_id' => $idLaboratorio,
                'cantidad' => count($proveedores)
            ]);

            return response()->json([
                'success' => true,
                'data' => $proveedores
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener proveedores por laboratorio', [
                'laboratorio_id' => $idLaboratorio,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
