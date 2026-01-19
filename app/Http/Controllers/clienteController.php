<?php

namespace App\Http\Controllers;

use App\Repositories\ClienteRepository;
use Illuminate\Http\Request;

class clienteController extends Controller
{
    protected ClienteRepository $clienteRepository;

    public function __construct(ClienteRepository $clienteRepository)
    {
        $this->clienteRepository = $clienteRepository;
    }

    public function listaCliente()
    {
        try {
            $cliente = $this->clienteRepository->getAll(['estado' => 'ACTIVO']);
            return view('listaCliente.listaCliente_index', compact('cliente'));
        } catch (\Exception $e) {
            return back()->with('error', 'Error al obtener clientes: ' . $e->getMessage());
        }
    }

    public function nuevoRegistroCliente(Request $request)
    {
        try {
            $data = [
                'ci' => $request->post('ci'),
                'expedido' => $request->post('expedido'),
                'nombre' => mb_strtoupper($request->post('nombre'), 'utf-8'),
                'paterno' => mb_strtoupper($request->post('paterno'), 'utf-8'),
                'materno' => mb_strtoupper($request->post('materno'), 'utf-8'),
                'celular' => $request->post('celular'),
                'estado' => 'ACTIVO',
                'fecha_reg' => date('Y-m-d'),
            ];

            $this->clienteRepository->create($data);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function editarCliente(Request $request)
    {
        try {
            $idcliente = $request->post('id');
            $obj = $this->clienteRepository->getById($idcliente);
            return view('listaCliente.editarCliente', ['obj' => $obj]);
        } catch (\Exception $e) {
            return back()->with('error', 'Error al obtener cliente: ' . $e->getMessage());
        }
    }

    public function editarRegistroCliente(Request $request)
    {
        try {
            $idcliente = $request->post('idcliente');
            $data = [
                'ci' => $request->post('ci'),
                'expedido' => $request->post('expedido'),
                'nombre' => mb_strtoupper($request->post('nombre'), 'utf-8'),
                'paterno' => mb_strtoupper($request->post('paterno'), 'utf-8'),
                'materno' => mb_strtoupper($request->post('materno'), 'utf-8'),
                'celular' => $request->post('celular'),
            ];

            $this->clienteRepository->update($idcliente, $data);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function eliminarCliente(Request $request)
    {
        try {
            $idcliente = $request->post('id');
            $this->clienteRepository->updateStatus($idcliente, 'ELIMINADO');
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function estadoCambiar(Request $request)
    {
        try {
            $id = $request->post('id');
            $tipoEstado = $request->post('tipo_estado');
            $nuevoEstado = $tipoEstado === 'ACTIVO' ? 'INACTIVO' : 'ACTIVO';

            $this->clienteRepository->updateStatus($id, $nuevoEstado);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }




    }