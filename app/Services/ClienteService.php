<?php

namespace App\Services;

use App\Repositories\ClienteRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ClienteService
 * 
 * Servicio para lógica de negocio de clientes
 * Contiene operaciones complejas como análisis de comportamiento,
 * estadísticas y segmentación de clientes
 */
class ClienteService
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
     * Crear cliente con validaciones
     * 
     * @param array $data Datos del cliente
     * @return object Cliente creado
     */
    public function crearCliente(array $data)
    {
        try {
            DB::beginTransaction();

            // Validar que CI sea único
            $clienteExistente = DB::table('clientes')
                ->where('ci', $data['ci'])
                ->where('expedido', $data['expedido'])
                ->first();

            if ($clienteExistente) {
                throw new \InvalidArgumentException('Cliente con este CI ya existe');
            }

            // Normalizar nombre y apellidos
            if (isset($data['nombre'])) {
                $data['nombre'] = mb_strtoupper($data['nombre'], 'utf-8');
            }
            if (isset($data['paterno'])) {
                $data['paterno'] = mb_strtoupper($data['paterno'], 'utf-8');
            }
            if (isset($data['materno'])) {
                $data['materno'] = mb_strtoupper($data['materno'], 'utf-8');
            }

            $data['estado'] = $data['estado'] ?? 'ACTIVO';
            $data['fecha_reg'] = now()->toDateString();

            $cliente = $this->clienteRepository->create($data);

            DB::commit();

            Log::info('Cliente creado en service', [
                'id' => $cliente->id,
                'ci' => $data['ci'],
                'nombre' => $cliente->nombreCompleto
            ]);

            return $cliente;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear cliente en service', [
                'error' => $e->getMessage(),
                'ci' => $data['ci'] ?? ''
            ]);
            throw $e;
        }
    }

    /**
     * Obtener información completa de cliente
     * 
     * @param int $idCliente ID del cliente
     * @return array Información completa
     */
    public function obtenerInformacionCompleta(int $idCliente)
    {
        try {
            $cliente = $this->clienteRepository->getById($idCliente);
            if (!$cliente) {
                throw new \InvalidArgumentException('Cliente no encontrado');
            }

            // Obtener estadísticas de compras
            $compras = $cliente->compras()->where('estado', '!=', 'ELIMINADO')->get();
            $totalGastado = (float)$compras->sum('co_precio_total');
            $totalCompras = count($compras);
            $promedio = $totalCompras > 0 ? $totalGastado / $totalCompras : 0;

            // Obtener productos favoritos
            $productoesFavoritos = DB::table('compras')
                ->selectRaw('idproductos, COUNT(*) as frecuencia, SUM(co_cantidad) as total_unidades')
                ->where('idcliente', $idCliente)
                ->where('estado', '!=', 'ELIMINADO')
                ->groupBy('idproductos')
                ->orderByDesc('frecuencia')
                ->limit(5)
                ->get();

            Log::info('Información completa de cliente consultada', [
                'cliente_id' => $idCliente,
                'total_compras' => $totalCompras,
                'gasto_total' => $totalGastado
            ]);

            return [
                'cliente' => $cliente,
                'estadisticas' => [
                    'total_compras' => $totalCompras,
                    'gasto_total' => $totalGastado,
                    'promedio_compra' => $promedio,
                    'ultima_compra' => $compras->last()->fecha_hora ?? null,
                    'primera_compra' => $compras->first()->fecha_hora ?? null
                ],
                'productos_favoritos' => $productoesFavoritos
            ];
        } catch (\Exception $e) {
            Log::error('Error al obtener información completa de cliente', [
                'cliente_id' => $idCliente,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Segmentar clientes por nivel de gasto
     * 
     * @return array Clientes segmentados
     */
    public function segmentarClientesPorGasto()
    {
        try {
            // Clientes VIP (gasto > 10000)
            $clientesVIP = DB::table('clientes')
                ->selectRaw('clientes.*, COALESCE(SUM(compras.co_precio_total), 0) as gasto_total')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->havingRaw('gasto_total > 10000')
                ->get();

            // Clientes Premium (gasto 5000-10000)
            $clientesPremium = DB::table('clientes')
                ->selectRaw('clientes.*, COALESCE(SUM(compras.co_precio_total), 0) as gasto_total')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->havingRaw('gasto_total BETWEEN 5000 AND 10000')
                ->get();

            // Clientes Regulares (gasto 1000-5000)
            $clientesRegulares = DB::table('clientes')
                ->selectRaw('clientes.*, COALESCE(SUM(compras.co_precio_total), 0) as gasto_total')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->havingRaw('gasto_total BETWEEN 1000 AND 5000')
                ->get();

            // Clientes Nuevos (gasto < 1000)
            $clientesNuevos = DB::table('clientes')
                ->selectRaw('clientes.*, COALESCE(SUM(compras.co_precio_total), 0) as gasto_total')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->havingRaw('gasto_total < 1000')
                ->get();

            Log::info('Segmentación de clientes realizada', [
                'vip' => count($clientesVIP),
                'premium' => count($clientesPremium),
                'regulares' => count($clientesRegulares),
                'nuevos' => count($clientesNuevos)
            ]);

            return [
                'vip' => $clientesVIP,
                'premium' => $clientesPremium,
                'regulares' => $clientesRegulares,
                'nuevos' => $clientesNuevos
            ];
        } catch (\Exception $e) {
            Log::error('Error al segmentar clientes', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Obtener clientes inactivos por período
     * 
     * @param int $diasSinCompra Días sin realizar compra
     * @return array Clientes inactivos
     */
    public function obtenerClientesInactivos(int $diasSinCompra = 90)
    {
        try {
            $fechaLimite = now()->subDays($diasSinCompra)->toDateString();

            $clientesInactivos = DB::table('clientes')
                ->selectRaw('clientes.*, MAX(compras.fecha_hora) as ultima_compra')
                ->leftJoin('compras', 'clientes.id', '=', 'compras.idcliente')
                ->where('clientes.estado', 'ACTIVO')
                ->groupBy('clientes.id')
                ->havingRaw('MAX(compras.fecha_hora) < ? OR MAX(compras.fecha_hora) IS NULL', [$fechaLimite])
                ->get();

            Log::info('Clientes inactivos consultados', [
                'dias_sin_compra' => $diasSinCompra,
                'clientes_encontrados' => count($clientesInactivos)
            ]);

            return $clientesInactivos;
        } catch (\Exception $e) {
            Log::error('Error al obtener clientes inactivos', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Validar cliente antes de venta
     * 
     * @param int $idCliente ID del cliente
     * @return bool True si cliente es válido para compra
     */
    public function validarClienteParaVenta(int $idCliente)
    {
        try {
            $cliente = $this->clienteRepository->getById($idCliente);
            if (!$cliente) {
                throw new \InvalidArgumentException('Cliente no encontrado');
            }

            if ($cliente->estado !== 'ACTIVO') {
                throw new \InvalidArgumentException('Cliente no está activo');
            }

            Log::info('Cliente validado para venta', [
                'cliente_id' => $idCliente,
                'estado' => $cliente->estado
            ]);

            return true;
        } catch (\Exception $e) {
            Log::warning('Validación de cliente falló', [
                'cliente_id' => $idCliente,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
