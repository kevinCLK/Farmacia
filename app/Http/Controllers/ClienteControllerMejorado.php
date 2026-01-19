<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Repositories\ClienteRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ClienteControllerMejorado
 * 
 * Controlador mejorado para gestión de clientes
 * Implementa Repository Pattern, validación con Form Requests,
 * manejo de errores estructurado y transacciones de base de datos.
 */
class ClienteControllerMejorado extends Controller
{
    protected ClienteRepository $clienteRepository;

    /**
     * Constructor con inyección de dependencias
     */
    public function __construct(ClienteRepository $clienteRepository)
    {
        $this->clienteRepository = $clienteRepository;
    }

    /**
     * Listar todos los clientes activos
     * 
     * GET /clientes
     * 
     * @return \Illuminate\View\View
     */
    public function listaCliente()
    {
        try {
            $cliente = $this->clienteRepository->getAll([
                'estado' => 'ACTIVO'
            ]);

            Log::info('Listado de clientes activos consultado', [
                'cantidad' => count($cliente),
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return view('listaCliente.listaCliente_index', compact('cliente'));
        } catch (\Exception $e) {
            Log::error('Error al listar clientes', [
                'error' => $e->getMessage(),
                'traza' => $e->getTraceAsString()
            ]);

            return back()->with('error', 'Error al obtener clientes: ' . $e->getMessage());
        }
    }

    /**
     * Crear nuevo cliente (Form)
     * 
     * GET /clientes/crear
     * 
     * @return \Illuminate\View\View
     */
    public function crearClienteForm()
    {
        try {
            return view('listaCliente.crearCliente');
        } catch (\Exception $e) {
            Log::error('Error al mostrar formulario de crear cliente', [
                'error' => $e->getMessage()
            ]);

            return back()->with('error', 'Error al cargar formulario');
        }
    }

    /**
     * Guardar nuevo cliente
     * 
     * POST /clientes
     * 
     * @param StoreClienteRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function nuevoRegistroCliente(StoreClienteRequest $request)
    {
        try {
            // Inicia transacción
            DB::beginTransaction();

            $data = $request->validated();
            $data['estado'] = 'ACTIVO';
            $data['fecha_reg'] = now()->toDateString();

            // Crear cliente
            $cliente = $this->clienteRepository->create($data);

            DB::commit();

            Log::info('Nuevo cliente creado', [
                'id' => $cliente->id,
                'nombre' => $cliente->nombre,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cliente creado exitosamente',
                'id' => $cliente->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al crear cliente', [
                'error' => $e->getMessage(),
                'datos' => $request->validated()
            ]);

            return response()->json([
                'error' => 'Error al crear cliente: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Mostrar formulario de edición
     * 
     * GET /clientes/{id}/editar
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function editarCliente(Request $request)
    {
        try {
            $idcliente = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($idcliente)) {
                throw new \InvalidArgumentException('ID de cliente inválido');
            }

            $obj = $this->clienteRepository->getById($idcliente);

            if (!$obj) {
                return back()->with('error', 'Cliente no encontrado');
            }

            return view('listaCliente.editarCliente', ['obj' => $obj]);
        } catch (\Exception $e) {
            Log::error('Error al obtener cliente para editar', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return back()->with('error', 'Error al obtener cliente: ' . $e->getMessage());
        }
    }

    /**
     * Actualizar cliente
     * 
     * PUT /clientes/{id}
     * 
     * @param UpdateClienteRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function editarRegistroCliente(UpdateClienteRequest $request)
    {
        try {
            DB::beginTransaction();

            $idcliente = $request->post('idcliente');

            // Validar que el ID sea numérico
            if (!is_numeric($idcliente)) {
                throw new \InvalidArgumentException('ID de cliente inválido');
            }

            // Verificar que el cliente existe
            $cliente = $this->clienteRepository->getById($idcliente);
            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            $data = $request->validated();

            // Actualizar cliente
            $this->clienteRepository->update($idcliente, $data);

            DB::commit();

            Log::info('Cliente actualizado', [
                'id' => $idcliente,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cliente actualizado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al actualizar cliente', [
                'id' => $request->post('idcliente'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al actualizar cliente: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Eliminar cliente (Soft Delete)
     * 
     * DELETE /clientes/{id}
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarCliente(Request $request)
    {
        try {
            DB::beginTransaction();

            $idcliente = $request->post('id');

            // Validar que el ID sea numérico
            if (!is_numeric($idcliente)) {
                throw new \InvalidArgumentException('ID de cliente inválido');
            }

            // Verificar que el cliente existe
            $cliente = $this->clienteRepository->getById($idcliente);
            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            // Cambiar estado a ELIMINADO
            $this->clienteRepository->updateStatus($idcliente, 'ELIMINADO');

            DB::commit();

            Log::info('Cliente eliminado', [
                'id' => $idcliente,
                'usuario' => auth()->user()->id ?? 'anonimo'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cliente eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al eliminar cliente', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al eliminar cliente: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cambiar estado de cliente (ACTIVO <-> INACTIVO)
     * 
     * PATCH /clientes/{id}/estado
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function estadoCambiar(Request $request)
    {
        try {
            DB::beginTransaction();

            $id = $request->post('id');
            $tipoEstado = $request->post('tipo_estado');

            // Validar que el ID sea numérico
            if (!is_numeric($id)) {
                throw new \InvalidArgumentException('ID de cliente inválido');
            }

            // Validar estado actual
            if (!in_array($tipoEstado, ['ACTIVO', 'INACTIVO'])) {
                throw new \InvalidArgumentException('Estado no válido');
            }

            // Verificar que el cliente existe
            $cliente = $this->clienteRepository->getById($id);
            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            $nuevoEstado = $tipoEstado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            // Cambiar estado
            $this->clienteRepository->updateStatus($id, $nuevoEstado);

            DB::commit();

            Log::info('Estado de cliente cambiado', [
                'id' => $id,
                'estado_anterior' => $tipoEstado,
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

            Log::error('Error al cambiar estado de cliente', [
                'id' => $request->post('id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Buscar cliente por CI
     * 
     * GET /clientes/buscar/ci
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function buscarPorCI(Request $request)
    {
        try {
            $ci = $request->get('ci', '');

            if (empty($ci)) {
                return response()->json([
                    'error' => 'CI es requerido'
                ], 400);
            }

            $cliente = $this->clienteRepository->buscarPorCI($ci);

            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            Log::info('Búsqueda de cliente por CI', [
                'ci' => $ci,
                'encontrado' => true
            ]);

            return response()->json([
                'success' => true,
                'data' => $cliente
            ]);
        } catch (\Exception $e) {
            Log::error('Error al buscar cliente por CI', [
                'ci' => $request->get('ci'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error en búsqueda: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener información de cliente (JSON)
     * 
     * GET /clientes/{id}/info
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

            $cliente = $this->clienteRepository->getById($id);

            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $cliente
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener información de cliente', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener estadísticas de cliente
     * 
     * GET /clientes/{id}/estadisticas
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

            $cliente = $this->clienteRepository->getById($id);

            if (!$cliente) {
                return response()->json([
                    'error' => 'Cliente no encontrado'
                ], 404);
            }

            // Obtener estadísticas
            $totalGastado = $cliente->getTotalGastado();
            $totalCompras = $cliente->getTotalCompras();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $cliente->id,
                    'nombre' => $cliente->nombreCompleto,
                    'total_gastado' => $totalGastado,
                    'total_compras' => $totalCompras,
                    'promedio_compra' => $totalCompras > 0 ? $totalGastado / $totalCompras : 0,
                    'estado' => $cliente->estado,
                    'fecha_registro' => $cliente->fecha_reg
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error al obtener estadísticas de cliente', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
