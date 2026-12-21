<?php

namespace App\Http\Controllers;

use App\Helpers\ColombiaHelper;
use App\Models\Cliente;
use App\Services\AnulacionService;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nombres', 'like', "%{$s}%")
                    ->orWhere('apellidos', 'like', "%{$s}%")
                    ->orWhere('identificacion', 'like', "%{$s}%")
                    ->orWhere('movil', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        if ($request->filled('tipo_cliente')) {
            $query->where('tipo_cliente', $request->tipo_cliente);
        }

        $clientes = $query->orderBy('id', 'desc')->paginate(15);

        return view('clientes.index', compact('clientes'));
    }

    public function show(Cliente $cliente)
    {
        return redirect()->route('clientes.edit', $cliente);
    }

    public function create()
    {
        $departamentos = ColombiaHelper::departamentos();
        $tiposId = ColombiaHelper::tiposIdentificacion();

        return view('clientes.create', compact('departamentos', 'tiposId'));
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'nombres' => 'required|string|max:60',
            'apellidos' => 'required|string|max:80',
            'tipo_identificacion' => 'required|in:cedula_ciudadania,cedula_extranjeria,nit,pasaporte,tarjeta_identidad,rut',
            'identificacion' => 'required|string|max:30|unique:clientes',
            'genero' => 'required|in:masculino,femenino,indefinido',
            'tipo_cliente' => 'required|in:cliente,tecnico',
            'movil' => 'required|string|regex:/^[\d\+\-\s\(\)]+$/|min:7|max:30',
            'email' => 'nullable|email|max:100',
            'direccion' => 'nullable|string|max:500',
            'departamento' => 'nullable|string|max:60',
            'municipio' => 'nullable|string|max:80',
        ]);

        Cliente::create($validated);

        return redirect()->route('clientes.index')->with('success', 'Cliente registrado correctamente.');
    }

    public function edit(Cliente $cliente)
    {
        if (! $cliente->active) {
            return redirect()->route('clientes.index')->with('error', 'Por seguridad, no se puede editar un cliente que se encuentra anulado (inactivo).');
        }

        $departamentos = ColombiaHelper::departamentos();
        $tiposId = ColombiaHelper::tiposIdentificacion();
        $municipios = $cliente->departamento
            ? ColombiaHelper::municipiosDe($cliente->departamento)
            : [];

        return view('clientes.edit', compact('cliente', 'departamentos', 'tiposId', 'municipios'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        if (! $cliente->active) {
            return redirect()->route('clientes.index')->with('error', 'Por seguridad, no se puede editar un cliente que se encuentra anulado (inactivo).');
        }

        $validated = $request->validate([
            'nombres' => 'required|string|max:60',
            'apellidos' => 'required|string|max:80',
            'tipo_identificacion' => 'required|in:cedula_ciudadania,cedula_extranjeria,nit,pasaporte,tarjeta_identidad,rut',
            'identificacion' => 'required|string|max:30|unique:clientes,identificacion,'.$cliente->id,
            'genero' => 'required|in:masculino,femenino,indefinido',
            'tipo_cliente' => 'required|in:cliente,tecnico',
            'movil' => 'required|string|regex:/^[\d\+\-\s\(\)]+$/|min:7|max:30',
            'email' => 'nullable|email|max:100',
            'direccion' => 'nullable|string|max:500',
            'departamento' => 'nullable|string|max:60',
            'municipio' => 'nullable|string|max:80',
        ]);

        if (auth()->user()->isTecnico() && $validated['tipo_cliente'] !== $cliente->tipo_cliente) {
            if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
                return back()->withErrors(['admin_password' => $error])->withInput();
            }
        }

        $cliente->update($validated);

        return redirect()->route('clientes.index')->with('success', 'Cliente actualizado correctamente.');
    }

    public function anular(Request $request, Cliente $cliente)
    {
        if ($error = app(AnulacionService::class)->autorizarOperacionSensible($request)) {
            return redirect()->back()->with('error', $error)->withInput();
        }

        $servicio = app(AnulacionService::class);
        if ($error = $servicio->verificarIntencion($request, (bool) $cliente->active)) {
            return redirect()->back()->with('error', $error);
        }
        if ($cliente->active && ($bloqueo = $servicio->bloqueoPorOrdenesPendientes('equipo_id', $cliente->equipos()->pluck('id')->all(), 'el cliente'))) {
            return redirect()->back()->with('error', $bloqueo);
        }

        $cliente->active = ! $cliente->active;
        $cliente->save();

        $action = $cliente->active ? 'reactivado' : 'desactivado';

        return redirect()->back()->with('success', "El cliente ha sido {$action} exitosamente.");
    }

    /**
     * AJAX: retorna municipios de un departamento dado.
     */
    public function municipios(Request $request)
    {
        $dep = $request->get('departamento', '');

        // B-05: un arreglo (`departamento[]=x`) producía un TypeError.
        return response()->json(is_string($dep) ? ColombiaHelper::municipiosDe($dep) : []);
    }
}
