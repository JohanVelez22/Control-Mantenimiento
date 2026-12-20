<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Electronica;
use App\Models\Mantenimiento;
use App\Support\CodigoConsulta;
use App\Support\Esquema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GuestController extends Controller
{
    /**
     * Mostrar el panel dedicado para invitados
     *
     * @return View
     */
    public function dashboard()
    {
        $user = Auth::user();
        $esInvitadoGenerico = mb_strtolower((string) $user->email) === 'invitado@tecnisystemas.com';
        $cliente = $esInvitadoGenerico ? null : Cliente::where('email', $user->email)->first();

        $mantenimientos = collect();
        $electronicas = collect();

        if ($cliente) {
            $mantenimientos = Mantenimiento::with(['equipo', 'tecnico', 'stocks'])
                ->withSum(['abonos' => fn ($q) => $q->where('anulado', false)], 'monto')
                ->whereHas('equipo', function ($q) use ($cliente) {
                    $q->where('cliente_id', $cliente->id);
                })
                ->where('anulado', false)
                ->orderBy('created_at', 'desc')
                ->limit(100)
                ->get();

            $electronicas = Electronica::with(['equipo', 'tecnico', 'stocks'])
                ->withSum(['abonos' => fn ($q) => $q->where('anulado', false)], 'monto')
                ->whereHas('equipo', function ($q) use ($cliente) {
                    $q->where('cliente_id', $cliente->id);
                })
                ->where('anulado', false)
                ->orderBy('created_at', 'desc')
                ->limit(100)
                ->get();
        }

        $usaCodigo = Esquema::tiene('mantenimientos', 'codigo_consulta');
        // Llegando desde la consulta antigua de electrónica se abre la pestaña de electrónica.
        $tipo = request('tipo') === 'electronica' ? 'electronica' : 'mantenimiento';

        return view('guest.dashboard', compact('cliente', 'mantenimientos', 'electronicas', 'usaCodigo', 'tipo'));
    }

    /**
     * Búsqueda segura en el panel de invitado con doble factor (identificación + orden).
     * Evita que terceros sin el número de orden o sin la cédula puedan acceder a datos de otros clientes.
     *
     * @return View
     */
    public function search(Request $request)
    {
        // S-04: con el código de consulta (aleatorio, impreso en el recibo) la orden no se
        // puede adivinar recorriendo números consecutivos. Mientras no se haya ejecutado la
        // migración que crea los códigos, se mantiene la consulta por número de orden.
        $tablaConsulta = $request->input('tipo') === 'electronica' ? 'electronicas' : 'mantenimientos';
        if (Esquema::tiene($tablaConsulta, 'codigo_consulta')) {
            return $this->buscarPorCodigo($request);
        }

        $validated = $request->validate([
            'tipo' => 'required|in:mantenimiento,electronica',
            'identificacion' => 'required|string|min:3|max:30',
            'id_orden' => 'required|string|min:1|max:30',
        ], [
            'identificacion.required' => 'Debes digitar Cédula / NIT',
            'identificacion.min' => 'La identificación debe tener al menos 3 caracteres.',
            'id_orden.required' => 'Debes digitar la orden',
            'tipo.required' => 'El tipo de consulta es obligatorio.',
        ]);

        $tipo = $validated['tipo'];
        $identificacion = trim($validated['identificacion']);
        $cleanId = preg_replace('/[\s\-\.]/', '', $identificacion);

        $id_orden = trim($validated['id_orden']);
        $cleanOrden = strtoupper(preg_replace('/[\s\-\.]/', '', $id_orden));

        $es_numero = null;
        if (is_numeric($id_orden)) {
            $es_numero = (int) $id_orden;
        } else {
            if ($tipo === 'mantenimiento' && str_starts_with($cleanOrden, 'ORD')) {
                $es_numero = (int) preg_replace('/[^0-9]/', '', $id_orden);
            } elseif ($tipo === 'electronica' && (str_starts_with($cleanOrden, 'ELE') || str_starts_with($cleanOrden, 'ELC'))) {
                $es_numero = (int) preg_replace('/[^0-9]/', '', $id_orden);
            }
        }

        $mantenimientos = collect();
        $electronicas = collect();

        $clienteFilter = function ($sub) use ($identificacion, $cleanId) {
            // Solo la identificación del cliente (el celular no es un dato secreto)
            $sub->where('identificacion', $identificacion)
                ->orWhereRaw("REPLACE(REPLACE(REPLACE(identificacion, ' ', ''), '-', ''), '.', '') = ?", [$cleanId]);
        };

        $prefijo = $tipo === 'mantenimiento' ? 'ORD-' : 'ELC-';
        $ordenFilter = function ($q) use ($id_orden, $cleanOrden, $es_numero, $prefijo) {
            $q->where('id_orden', $id_orden)
                ->orWhereRaw("UPPER(REPLACE(REPLACE(REPLACE(id_orden, ' ', ''), '-', ''), '.', '')) = ?", [$cleanOrden]);
            if ($es_numero) {
                // Un número solo se interpreta como número de orden (ORD-15), nunca como id interno
                $q->orWhere('id_orden', $prefijo.$es_numero);
            }
        };

        if ($tipo === 'mantenimiento') {
            $mantenimientos = Mantenimiento::with(['equipo.cliente', 'tecnico', 'stocks'])
                ->where('anulado', false)
                ->whereHas('equipo.cliente', $clienteFilter)
                ->where($ordenFilter)
                ->get();

            if ($mantenimientos->isNotEmpty()) {
                $existentes = session('consultas_autorizadas', []);
                session(['consultas_autorizadas' => array_values(array_unique(array_merge($existentes, $mantenimientos->pluck('id')->all())))]);
            }
        } else {
            $electronicas = Electronica::with(['equipo.cliente', 'tecnico', 'stocks'])
                ->where('anulado', false)
                ->whereHas('equipo.cliente', $clienteFilter)
                ->where($ordenFilter)
                ->get();

            if ($electronicas->isNotEmpty()) {
                $existentes = session('consultas_autorizadas_elec', []);
                session(['consultas_autorizadas_elec' => array_values(array_unique(array_merge($existentes, $electronicas->pluck('id')->all())))]);
            }
        }

        $cliente = null;
        $searched = true;

        $usaCodigo = false;

        return view('guest.dashboard', compact('cliente', 'mantenimientos', 'electronicas', 'searched', 'identificacion', 'id_orden', 'tipo', 'usaCodigo'));
    }

    /** S-04: consulta con cédula o NIT del dueño y código de consulta de la orden. */
    private function buscarPorCodigo(Request $request)
    {
        $validated = $request->validate([
            'tipo' => 'required|in:mantenimiento,electronica',
            'identificacion' => 'required|string|min:3|max:30',
            'codigo' => 'required|string|min:4|max:20',
        ], [
            'identificacion.required' => 'Debes digitar Cédula / NIT',
            'identificacion.min' => 'La identificación debe tener al menos 3 caracteres.',
            'codigo.required' => 'Debes digitar el código de consulta que aparece en tu recibo',
            'tipo.required' => 'El tipo de consulta es obligatorio.',
        ]);

        $tipo = $validated['tipo'];
        $identificacion = trim($validated['identificacion']);
        $cleanId = preg_replace('/[\s\-\.]/', '', $identificacion);
        $codigo = CodigoConsulta::normalizar($validated['codigo']);

        $duenoFilter = function ($equipo) use ($identificacion, $cleanId) {
            $porIdentificacion = fn ($sub) => $sub->where('identificacion', $identificacion)
                ->orWhereRaw("REPLACE(REPLACE(REPLACE(identificacion, ' ', ''), '-', ''), '.', '') = ?", [$cleanId]);
            $equipo->whereHas('cliente', $porIdentificacion)->orWhereHas('proveedor', $porIdentificacion);
        };

        $modelo = $tipo === 'mantenimiento' ? Mantenimiento::class : Electronica::class;
        $ordenes = $modelo::with(['equipo.cliente', 'equipo.proveedor', 'tecnico', 'stocks'])
            ->where('anulado', false)
            ->where('codigo_consulta', $codigo)
            ->whereHas('equipo', $duenoFilter)
            ->get();

        $claveSesion = $tipo === 'mantenimiento' ? 'consultas_autorizadas' : 'consultas_autorizadas_elec';
        if ($ordenes->isNotEmpty()) {
            $existentes = session($claveSesion, []);
            session([$claveSesion => array_values(array_unique(array_merge($existentes, $ordenes->pluck('id')->all())))]);
        }

        $mantenimientos = $tipo === 'mantenimiento' ? $ordenes : collect();
        $electronicas = $tipo === 'electronica' ? $ordenes : collect();
        $cliente = null;
        $searched = true;
        $id_orden = $ordenes->first()->id_orden ?? CodigoConsulta::formatear($codigo);
        $usaCodigo = true;

        return view('guest.dashboard', compact('cliente', 'mantenimientos', 'electronicas', 'searched', 'identificacion', 'id_orden', 'tipo', 'usaCodigo'));
    }
}
