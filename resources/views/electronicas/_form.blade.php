@php
    $electronica = $electronica ?? null;
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">

    {{-- N° Orden (Consecutivo automático / ID readonly) --}}
    <div class="md:col-span-2">
        <label for="elec_id_orden" class="field-label flex items-center gap-2"><span>N° Orden</span></label>
        <input type="text" id="elec_id_orden" name="id_orden" value="{{ old('id_orden', $electronica->id_orden ?? ($nextOrden ?? '')) }}" readonly
            class="glass-input mt-1 bg-gray-200/50 dark:bg-gray-800/50 cursor-not-allowed text-gray-500 dark:text-gray-400 font-bold font-mono"
            title="El consecutivo se genera automáticamente">
    </div>

    {{-- Equipo --}}
    <div class="md:col-span-2 min-w-0">
        <label for="elec_equipo_id" class="field-label flex items-center gap-1.5 font-bold">Seleccionar Dispositivo / Equipo <span class="text-red-500 font-bold">*</span></label>
        <select id="elec_equipo_id" name="equipo_id" required class="glass-input text-sm font-bold mt-1" data-placeholder="Buscar equipo o cliente...">
            <option value="">Buscar equipo o cliente...</option>
            @foreach($equipos as $equipo)
                <option value="{{ $equipo->id }}" {{ (old('equipo_id', $electronica->equipo_id ?? '') == $equipo->id) ? 'selected' : '' }}>
                    {{ $equipo->nombre }} ({{ $equipo->marca }} {{ $equipo->modelo }}) • S/N: {{ $equipo->serie }} • {{ $equipo->propietario_label }}
                </option>
            @endforeach
        </select>
        @error('equipo_id') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Técnico --}}
    <div class="min-w-0">
        <label for="elec_tecnico_id" class="field-label flex items-center gap-2">Técnico Asignado <span class="text-red-500 font-bold">*</span></label>
        <select id="elec_tecnico_id" name="tecnico_id" required class="glass-input mt-1" data-placeholder="Seleccione un técnico...">
            <option value="">Seleccione un técnico...</option>
            @foreach($tecnicos as $t)
                <option value="{{ $t->id }}" {{ (old('tecnico_id', $electronica->tecnico_id ?? '') == $t->id) ? 'selected' : '' }}>
                    {{ $t->nombre }} ({{ $t->identificacion }})
                </option>
            @endforeach
        </select>
        @error('tecnico_id') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Estado --}}
    <div>
        <label for="elec_estado" class="field-label flex items-center gap-2">Estado <span class="text-red-500 font-bold">*</span></label>
        <select id="elec_estado" name="estado" required class="glass-input mt-1 font-bold {{ old('estado', $electronica->estado ?? 'pendiente') === 'terminado' ? 'text-emerald-600 dark:text-emerald-400' : 'text-yellow-600 dark:text-yellow-400' }}">
            <option value="pendiente" {{ old('estado', $electronica->estado ?? 'pendiente') === 'pendiente' ? 'selected' : '' }} class="text-yellow-600">⏳ Pendiente</option>
            <option value="terminado" {{ old('estado', $electronica->estado ?? '') === 'terminado' ? 'selected' : '' }} class="text-emerald-600">✅ Terminado</option>
        </select>
    </div>

    {{-- Fechas --}}
    <div class="grid grid-cols-2 gap-3 md:col-span-2">
        <div>
            <label for="elec_fecha_entrada" class="field-label">Fecha de Entrada <span class="text-red-500 font-bold">*</span></label>
            <input type="date" id="elec_fecha_entrada" name="fecha_entrada" required value="{{ old('fecha_entrada', isset($electronica->fecha_entrada) ? \Carbon\Carbon::parse($electronica->fecha_entrada)->format('Y-m-d') : date('Y-m-d')) }}" class="glass-input mt-1">
            @error('fecha_entrada') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="elec_fecha_salida" class="field-label flex justify-between">
                <span>Fecha de Salida</span>
                <span class="text-[10px] font-normal text-gray-400 normal-case">(obligatoria al terminar)</span>
            </label>
            <input type="date" id="elec_fecha_salida" name="fecha_salida" value="{{ old('fecha_salida', isset($electronica->fecha_salida) ? \Carbon\Carbon::parse($electronica->fecha_salida)->format('Y-m-d') : '') }}" class="glass-input mt-1">
            @error('fecha_salida') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    @include('partials.orden-cierre', ['orden' => $electronica])

    {{-- Tipo Trabajo --}}
    <div>
        <label class="field-label">Tipo de Trabajo <span class="text-red-500 font-bold">*</span></label>
        <div class="flex gap-3 mt-1">
            <label class="flex-1 ts-select-card hover-emerald {{ old('tipo', $electronica->tipo ?? 'preventivo') === 'preventivo' ? 'active-emerald' : '' }}" id="lbl_prev_elec">
                <input type="radio" name="tipo" value="preventivo" {{ old('tipo', $electronica->tipo ?? 'preventivo') === 'preventivo' ? 'checked' : '' }} class="ts-radio-dot">
                <span>🛡️ Preventivo</span>
            </label>
            <label class="flex-1 ts-select-card hover-orange {{ old('tipo', $electronica->tipo ?? '') === 'correctivo' ? 'active-orange' : '' }}" id="lbl_corr_elec">
                <input type="radio" name="tipo" value="correctivo" {{ old('tipo', $electronica->tipo ?? '') === 'correctivo' ? 'checked' : '' }} class="ts-radio-dot">
                <span>🛠️ Correctivo</span>
            </label>
        </div>
    </div>

    {{-- Tipo Reparación --}}
    <div>
        <label class="field-label">Tipo de Reparación <span class="text-red-500 font-bold">*</span></label>
        <div class="flex gap-3 mt-1">
            <label class="flex-1 ts-select-card hover-indigo {{ old('reparacion', $electronica->reparacion ?? 'software') === 'software' ? 'active-indigo' : '' }}" id="lbl_soft_elec">
                <input type="radio" name="reparacion" value="software" {{ old('reparacion', $electronica->reparacion ?? 'software') === 'software' ? 'checked' : '' }} class="ts-radio-dot">
                <span>💻 Software</span>
            </label>
            <label class="flex-1 ts-select-card hover-rose {{ old('reparacion', $electronica->reparacion ?? '') === 'hardware' ? 'active-rose' : '' }}" id="lbl_hard_elec">
                <input type="radio" name="reparacion" value="hardware" {{ old('reparacion', $electronica->reparacion ?? '') === 'hardware' ? 'checked' : '' }} class="ts-radio-dot">
                <span>🔩 Hardware</span>
            </label>
        </div>
    </div>

    {{-- Descripción --}}
    <div class="md:col-span-2">
        <label for="elec_descripcion" class="field-label">Descripción del problema / trabajo <span class="text-red-500 font-bold">*</span></label>
        <textarea id="elec_descripcion" name="descripcion_problema" required rows="3" placeholder="Detalla los síntomas o las tareas a realizar..." class="glass-input mt-1 resize-y @error('descripcion_problema') border-red-500 @enderror">{{ old('descripcion_problema', $electronica->descripcion_problema ?? '') }}</textarea>
        @error('descripcion_problema') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
    </div>

    {{-- Costo --}}
    <div class="md:col-span-2 mt-2">
        <label for="costo_visual" class="field-label text-center mb-2 block text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Costo Estimado / Final <span class="text-red-500 font-bold">*</span></label>
        <input type="text" name="costo_visual" id="costo_visual" value="{{ is_numeric(old('costo', $electronica->costo ?? null)) ? number_format((float) old('costo', $electronica->costo ?? 0), 0, ',', '.') : '' }}" placeholder="0" required class="glass-input text-3xl font-black text-center py-3 text-emerald-600 dark:text-emerald-400 shadow-sm transition-all focus:ring-4 focus:ring-emerald-500/20">
        <input type="hidden" name="costo" id="costo_real" value="{{ old('costo', $electronica->costo ?? '') }}">
        @error('costo') <p class="text-red-500 text-xs font-bold mt-2 text-center">{{ $message }}</p> @enderror
    </div>

    @if(isset($electronica) && auth()->user()->isTecnico())
    <div class="md:col-span-2 mt-4">
        <label for="elec_admin_password" class="field-label flex items-center gap-2"><span>🔐</span> Contraseña de Administrador <span class="text-red-500 font-bold">*</span></label>
        <input type="password" id="elec_admin_password" name="admin_password" class="glass-input mt-1" placeholder="Requerida para guardar cambios" autocomplete="off">
        <p class="text-xs text-gray-400 mt-1">Como técnico, debes confirmar con la contraseña de un administrador para editar.</p>
    </div>
    @endif

    <div class="md:col-span-2 flex flex-col md:flex-row items-center justify-end gap-3 mt-0 pt-0">
        <a href="{{ route('electronicas.index') }}" class="btn-cancel"><span>✕</span><span>Cancelar</span></a>
        <button type="submit" class="btn-save">{{ isset($electronica) ? '🔄 Actualizar Registro' : '💾 Guardar Registro' }}</button>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Formateador de monto
        const inputVisual = document.getElementById('costo_visual');
        const inputReal = document.getElementById('costo_real');

        if(inputVisual && inputReal) {
            if (inputReal.value) {
                inputVisual.value = new Intl.NumberFormat('es-CO').format(inputReal.value);
            }

            inputVisual.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, "");
                if (value.length > 12) {
                    value = value.substring(0, 12);
                }
                if (value !== "") {
                    inputReal.value = value;
                    e.target.value = new Intl.NumberFormat('es-CO').format(value);
                } else {
                    inputReal.value = "";
                }
            });
            
            const form = inputVisual.closest('form');
            if (form) {
                form.addEventListener('submit', function() {
                    if(inputReal.value === "") inputReal.value = 0;
                });
            }
        }

        // Manejo visual de radio buttons (Tipo Electrónica)
        document.querySelectorAll('input[name="tipo"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const lblCorr = document.getElementById('lbl_corr_elec');
                const lblPrev = document.getElementById('lbl_prev_elec');
                if(!lblCorr || !lblPrev) return;
                
                lblCorr.classList.remove('active-orange');
                lblPrev.classList.remove('active-emerald');
                
                if (this.value === 'correctivo') {
                    lblCorr.classList.add('active-orange');
                } else {
                    lblPrev.classList.add('active-emerald');
                }
            });
        });

        // Manejo visual de radio buttons (Tipo Reparación)
        document.querySelectorAll('input[name="reparacion"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const lblHard = document.getElementById('lbl_hard_elec');
                const lblSoft = document.getElementById('lbl_soft_elec');
                if (!lblHard || !lblSoft) return;

                lblHard.classList.remove('active-rose');
                lblSoft.classList.remove('active-indigo');
                
                if (this.value === 'hardware') {
                    lblHard.classList.add('active-rose');
                } else {
                    lblSoft.classList.add('active-indigo');
                }
            });
        });

        // Colorear select de estado dinámicamente
        const estadoSelect = document.querySelector('select[name="estado"]');
        if (estadoSelect) {
            estadoSelect.addEventListener('change', function() {
                if(this.value === 'terminado') {
                    this.classList.remove('text-yellow-600', 'dark:text-yellow-400');
                    this.classList.add('text-emerald-600', 'dark:text-emerald-400');
                } else {
                    this.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                    this.classList.add('text-yellow-600', 'dark:text-yellow-400');
                }
            });
        }
    });
</script>
