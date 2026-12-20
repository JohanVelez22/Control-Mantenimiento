<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AnulacionService;
use App\Support\PasswordsConocidas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        // ARQ-01: los permisos de usuarios salen de UserPolicy.
        if (auth()->user()->cannot('viewAny', User::class)) {
            abort(403, 'Acceso denegado. Solo administradores pueden gestionar la lista de usuarios.');
        }

        $query = User::query();

        // F-04: la búsqueda recorre todos los registros, no solo la página visible.
        if (request()->filled('search')) {
            $s = request('search');
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }

        $users = $query->orderBy('id', 'desc')->paginate(10);

        return view('usuarios.index', compact('users'));
    }

    public function show(User $usuario)
    {
        return redirect()->route('usuarios.edit', $usuario);
    }

    public function create()
    {
        if (auth()->user()->cannot('create', User::class)) {
            return redirect()->route('usuarios.index')->with('error', 'Solo el administrador puede crear usuarios.');
        }

        return view('usuarios.create');
    }

    public function store(Request $request)
    {
        if (auth()->user()->cannot('create', User::class)) {
            return redirect()->route('usuarios.index')->with('error', 'Solo el administrador puede crear usuarios.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => [
                'required',
                'string',
                Password::min(8)->mixedCase()->numbers(),
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (PasswordsConocidas::es((string) $value)) {
                        $fail('Esa contraseña es una clave predeterminada o conocida. Elija otra.');
                    }
                },
            ],
            'role' => 'required|in:admin,tecnico,invitado',
            'photo' => 'nullable|file|mimes:jpeg,png,jpg,webp|image|dimensions:max_width=4096,max_height=4096|max:5120',
        ], [
            'photo.mimes' => 'La foto debe ser un archivo en formato PNG, JPG, JPEG o WEBP.',
            'photo.max' => 'La foto no debe superar los 5 MB de tamaño.',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'active' => $request->boolean('active', true), // Activo por defecto al crear usuario
            // La contraseña la asignó el administrador: el usuario debe definir la suya al entrar
            'must_change_password' => true,
        ];

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        User::create($data);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario)
    {
        if (auth()->user()->cannot('update', $usuario)) {
            return redirect()->route('usuarios.index')->with('error', 'Solo puedes editar tu propio perfil.');
        }

        if (! $usuario->active) {
            return redirect()->route('usuarios.index')->with('error', 'Por seguridad, no se puede editar un usuario que se encuentra anulado (inactivo).');
        }

        return view('usuarios.edit', ['user' => $usuario]);
    }

    public function update(Request $request, User $usuario)
    {
        if (auth()->user()->cannot('update', $usuario)) {
            return redirect()->route('usuarios.index')->with('error', 'Solo puedes editar tu propio perfil.');
        }

        if (! $usuario->active) {
            return redirect()->route('usuarios.index')->with('error', 'Por seguridad, no se puede editar un usuario que se encuentra anulado (inactivo).');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$usuario->id,
            'role' => 'required|in:admin,tecnico,invitado',
            'photo' => 'nullable|file|mimes:jpeg,png,jpg,webp|image|dimensions:max_width=4096,max_height=4096|max:5120',
            'remove_photo' => 'nullable|in:0,1,true,false',
        ], [
            'photo.mimes' => 'La foto debe ser un archivo en formato PNG, JPG, JPEG o WEBP.',
            'photo.max' => 'La foto no debe superar los 5 MB de tamaño.',
        ]);

        // Cambiar el correo propio (que también sirve para iniciar sesión) exige la contraseña actual.
        if (auth()->id() === $usuario->id && mb_strtolower($request->email) !== mb_strtolower($usuario->email)) {
            $request->validate(['current_password' => ['required', 'current_password']], [
                'current_password.required' => 'Para cambiar tu correo debes ingresar tu contraseña actual.',
            ]);
        }

        // El administrador puede cambiar roles
        // B-12: el sistema nunca puede quedar sin un administrador activo
        if ($usuario->role === 'admin' && $request->role !== 'admin'
            && User::where('role', 'admin')->where('active', true)->where('id', '!=', $usuario->id)->doesntExist()) {
            return back()->withErrors(['role' => 'Este es el único administrador activo: asigne primero el rol de administrador a otro usuario.'])->withInput();
        }

        if (auth()->user()->can('promote-admin')) {
            $usuario->role = $request->role;
        }

        if ($request->filled('password') || $request->filled('password_confirmation')) {
            $rules = [
                'password' => [
                    'required',
                    'string',
                    Password::min(8)->mixedCase()->numbers(),
                    'confirmed',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (PasswordsConocidas::es((string) $value)) {
                            $fail('Esa contraseña es una clave predeterminada o conocida. Elija otra.');
                        }
                    },
                ],
            ];
            // Al editar tu propia cuenta se exige la contraseña actual (seguridad).
            // Un administrador editando a otro usuario no necesita conocer su contraseña.
            if (auth()->id() === $usuario->id) {
                $rules['current_password'] = ['required', 'current_password'];
            }
            $request->validate($rules);
            $usuario->password = Hash::make($request->password);
            $usuario->setRememberToken(Str::random(60));
            // Si un administrador asigna la contraseña de otro usuario, ese usuario debe cambiarla al entrar
            $usuario->must_change_password = auth()->id() !== $usuario->id;
            $passwordCambiada = true;
        }

        if ($request->hasFile('photo')) {
            if ($usuario->photo && Storage::disk('public')->exists($usuario->photo)) {
                Storage::disk('public')->delete($usuario->photo);
            }
            $usuario->photo = $request->file('photo')->store('users', 'public');
        } elseif ($request->boolean('remove_photo') || $request->input('remove_photo') === '1') {
            if ($usuario->photo && Storage::disk('public')->exists($usuario->photo)) {
                Storage::disk('public')->delete($usuario->photo);
            }
            $usuario->photo = null;
        }

        $usuario->name = $request->name;
        $usuario->email = $request->email;

        $usuario->save();

        // S-06: una contraseña nueva cierra las sesiones abiertas con la anterior en otros
        // equipos (la sesión actual se conserva si el usuario cambia la suya).
        if (! empty($passwordCambiada) && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        if (auth()->user()->cannot('viewAny', User::class)) {
            return redirect()->route('dashboard')->with('success', 'Perfil actualizado correctamente.');
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function anular(Request $request, User $usuario)
    {
        if (Auth::user()->cannot('manage-users')) {
            return back()->with('error', 'No tienes permisos para modificar el estado.');
        }

        if ($usuario->id === auth()->id()) {
            return back()->with('error', 'No puedes anular tu propio usuario.');
        }

        // Intención explícita ("anular" / "reactivar"): un doble clic no revierte la acción.
        if ($error = app(AnulacionService::class)->verificarIntencion($request, (bool) $usuario->active)) {
            return back()->with('error', $error);
        }

        $usuario->update(['active' => ! $usuario->active]);
        if (! $usuario->active && Schema::hasTable(config('session.table', 'sessions'))) {
            // Un usuario desactivado sale de inmediato de todas sus sesiones.
            DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
        }
        $action = $usuario->active ? 'reactivado' : 'desactivado (anulado)';

        return back()->with('success', "El usuario ha sido {$action} exitosamente.");
    }
}
