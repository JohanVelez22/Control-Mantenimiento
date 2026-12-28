@extends('layouts.app')

@section('content')

{{-- Botón modo oscuro --}}
<div class="absolute top-5 right-5 z-10">
 <button id="theme-toggle-login" type="button"
 class="theme-toggle-btn group"
 title="Cambiar tema" aria-label="Cambiar tema">
    <span class="dark:hidden inline-block transition-transform duration-200 group-hover:scale-110">☀️</span>
    <span class="hidden dark:inline inline-block transition-transform duration-200 group-hover:scale-110">🌙</span>
 </button>
</div>

{{-- pb-[104px] eleva el bloque para un balance visual óptimo desde el logo hasta la base --}}
<div class="w-full max-w-md px-4 sm:px-6 pb-[104px]">

 {{-- Logo WOLFCORE SYSTEM --}}
 <div class="flex justify-center mb-4 login-brand-title">
     <div class="text-[length:clamp(15px,5vw,24px)] font-black tracking-wider sm:tracking-widest font-logo flex items-center justify-center gap-2 whitespace-nowrap max-w-full">
         <span class="text-[#2563EB] dark:text-[#3B82F6]">WOLFCORE</span>
         <span class="text-slate-800 dark:text-white">SYSTEM</span>
     </div>
 </div>

 {{-- Encabezado con insignia oficial de WolfCore System --}}
 <div class="text-center mb-3">
 <div class="inline-flex items-center justify-center w-20 h-20 mb-2 hover:scale-105 transition-transform duration-300">
     <img src="{{ asset('images/wolfcore.png') }}" alt="WolfCore System" class="w-full h-full object-contain filter drop-shadow-[0_4px_10px_rgba(0,0,0,0.2)]">
 </div>
 <h1 class="text-xl font-black text-gray-900 dark:text-white">Iniciar Sesión</h1>
 </div>

@php
    $initialLockout = isset($lockoutSeconds) && $lockoutSeconds > 0 ? (int)$lockoutSeconds : (session('lockout_seconds') ? (int)session('lockout_seconds') : 0);
@endphp

 {{-- Card --}}
 <div class="glass-card px-6 pb-8 pt-2 md:px-8 md:pb-8 md:pt-2">

 <form method="POST" action="{{ route('login') }}" class="space-y-6">
 @csrf

 {{-- Usuario / Correo --}}
 <div>
 <label for="email" class="mb-1.5 flex items-center gap-1.5 text-sm font-bold text-slate-700 dark:text-slate-200" style="margin-bottom: 5px;">
 <span class="flex-shrink-0">📧</span>
 <span>Usuario o Correo Electrónico</span>
 </label>
 <input type="text" id="email" name="email" value="{{ old('email') }}"
 required autofocus placeholder="usuario o correo@..."
 class="glass-input w-full text-base py-3 px-4 focus:placeholder-transparent {{ $initialLockout > 0 ? 'opacity-60 cursor-not-allowed' : '' }}" autocomplete="username" {{ $initialLockout > 0 ? 'disabled' : '' }}>
 @error('email') <p id="email-error-msg" class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
 </div>

 {{-- Contraseña --}}
 <div>
 <label for="password" class="mb-1.5 flex items-center gap-1.5 text-sm font-bold text-slate-700 dark:text-slate-200" style="margin-bottom: 5px;">
 <span class="flex-shrink-0">🔑</span>
 <span>Contraseña</span>
 </label>
 <div class="ts-password-wrapper w-full login-password-wrapper" id="login-password-wrapper">
     <input type="password" id="password" name="password"
     required placeholder="••••••••"
     class="glass-input w-full text-base py-3 px-4 focus:placeholder-transparent {{ $initialLockout > 0 ? 'opacity-60 cursor-not-allowed' : '' }}" {{ $initialLockout > 0 ? 'disabled' : '' }}>
 </div>
 @error('password') <p class="text-red-500 text-xs font-bold mt-1">{{ $message }}</p> @enderror
 <div id="caps-lock-warning" class="hidden text-amber-600 dark:text-amber-400 text-xs font-bold mt-1 flex items-center gap-1 select-none" role="alert">
     <span class="select-none text-sm leading-none">⚠️</span>
     <span>Bloq Mayús está activado</span>
 </div>
 </div>

 {{-- Remember Me (checkbox circular estilo macOS) --}}
 <div class="flex items-center gap-2.5 cursor-pointer select-none">
 <input type="checkbox" id="remember" name="remember" class="login-remember-circle cursor-pointer shrink-0" {{ $initialLockout > 0 ? 'disabled' : '' }}>
 <label for="remember" class="text-sm font-medium text-gray-900 dark:text-gray-300 cursor-pointer select-none">Mantener sesión iniciada</label>
 </div>

 {{-- Submit --}}
 <div>
     <button type="submit" id="login-submit-btn" class="w-full btn-primary py-3 justify-center text-sm transition-all duration-200 {{ $initialLockout > 0 ? 'opacity-60 cursor-not-allowed' : '' }}" {{ $initialLockout > 0 ? 'disabled' : '' }}>
         <span id="login-btn-text">{{ $initialLockout > 0 ? '🔒 Bloqueado' : 'Entrar al Sistema →' }}</span>
     </button>
 </div>
 </form>

 </div>
</div>

<style>
.glass-input:focus::placeholder,
.glass-input:focus::-webkit-input-placeholder,
.glass-input:focus::-moz-placeholder,
.glass-input:focus:-ms-input-placeholder {
  color: transparent !important;
  opacity: 0 !important;
}
#remember:focus:not(:focus-visible) {
  outline: none !important;
  box-shadow: none !important;
}
.login-remember-circle {
  -webkit-appearance: none;
  appearance: none;
  width: 18px;
  height: 18px;
  border-radius: 9999px;
  border: 1.5px solid rgba(148, 163, 184, 0.75);
  background: rgba(255, 255, 255, 0.85);
  display: inline-grid;
  place-content: center;
  transition: background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
html.dark .login-remember-circle {
  background: rgba(30, 41, 59, 0.85);
  border-color: rgba(148, 163, 184, 0.45);
}
.login-remember-circle:checked {
  background-color: #2563EB;
  border-color: #2563EB;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}
.login-remember-circle:checked::after {
  content: "";
  width: 10px;
  height: 10px;
  background-repeat: no-repeat;
  background-position: center;
  background-size: contain;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='%23ffffff' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M3.5 8.5L6.5 11.5L12.5 4.5'/%3E%3C/svg%3E");
}
/* Ocultar el icono del ojo en el login inicialmente hasta hacer clic o interactuar con el campo */
.login-password-wrapper .ts-password-toggle {
  opacity: 0 !important;
  visibility: hidden !important;
  pointer-events: none !important;
  transform: translateY(-50%) scale(0.85) !important;
  transition: opacity 0.22s ease, transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.22s ease !important;
}

.login-password-wrapper:focus-within .ts-password-toggle,
.login-password-wrapper.has-value .ts-password-toggle,
.login-password-wrapper.is-active .ts-password-toggle {
  opacity: 1 !important;
  visibility: visible !important;
  pointer-events: auto !important;
  transform: translateY(-50%) scale(1) !important;
}
@media (max-width: 639px) {
  .login-brand-title {
    margin-top: 3.5rem !important;
  }
}
</style>

<script>
(function(){
  // Ocultar placeholder inmediatamente al hacer clic / focus
  document.querySelectorAll('.glass-input').forEach(function(input) {
    var originalPlaceholder = input.getAttribute('placeholder') || '';
    input.addEventListener('focus', function() {
      this.setAttribute('placeholder', '');
    });
    input.addEventListener('blur', function() {
      this.setAttribute('placeholder', originalPlaceholder);
    });
  });

 if (localStorage.getItem('color-theme') === 'dark' ||
 (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
 document.documentElement.classList.add('dark');
 } else {
 document.documentElement.classList.remove('dark');
 }
 var btn = document.getElementById('theme-toggle-login');
 if (btn) {
 var isToggling = false;
 btn.addEventListener('click', function(e) {
 e.preventDefault();
 if (isToggling) return;
 isToggling = true;
 setTimeout(function() { isToggling = false; }, 320);
 var htmlEl = document.documentElement;
 var applySwitch = function() {
   htmlEl.classList.add('preload');
   htmlEl.classList.toggle('dark');
   localStorage.setItem('color-theme', htmlEl.classList.contains('dark') ? 'dark' : 'light');
   void htmlEl.offsetHeight;
 };
 if (typeof document.startViewTransition === 'function' && (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
   var vt = document.startViewTransition(applySwitch);
   vt.ready.then(function() {
     requestAnimationFrame(function() { htmlEl.classList.remove('preload'); });
   }).catch(function() {
     htmlEl.classList.remove('preload');
   });
 } else {
   htmlEl.classList.add('theme-transition');
   htmlEl.classList.toggle('dark');
   localStorage.setItem('color-theme', htmlEl.classList.contains('dark') ? 'dark' : 'light');
   setTimeout(function() { htmlEl.classList.remove('theme-transition'); }, 280);
 }
 btn.blur();
 });
 }

  // Detección en tiempo real de Bloq Mayús (Caps Lock) en campo contraseña
  var passwordInput = document.getElementById('password');
  var capsWarning = document.getElementById('caps-lock-warning');
  if (passwordInput && capsWarning) {
    var isCapsActive = false;

    function setCapsWarningVisible(show) {
      if (show) {
        capsWarning.classList.remove('hidden');
      } else {
        capsWarning.classList.add('hidden');
      }
    }

    function handleCapsCheck(e) {
      if (e && typeof e.getModifierState === 'function') {
        isCapsActive = e.getModifierState('CapsLock');
        if (document.activeElement === passwordInput || e.target === passwordInput) {
          setCapsWarningVisible(isCapsActive);
        }
      }
    }

    // Monitoreo de teclas global y en el campo para mantener actualizado el estado
    window.addEventListener('keydown', handleCapsCheck);
    window.addEventListener('keyup', handleCapsCheck);
    passwordInput.addEventListener('keydown', handleCapsCheck);
    passwordInput.addEventListener('keyup', handleCapsCheck);
    passwordInput.addEventListener('click', handleCapsCheck);
    passwordInput.addEventListener('mousedown', handleCapsCheck);

    passwordInput.addEventListener('focus', function() {
      if (isCapsActive) {
        setCapsWarningVisible(true);
      }
    });

    passwordInput.addEventListener('blur', function() {
      setCapsWarningVisible(false);
    });
  }

  // Control de visibilidad del icono del ojo: no aparece hasta hacer clic / interactuar en el campo
  var loginPwdInput = document.getElementById('password');
  var loginPwdWrapper = document.getElementById('login-password-wrapper');
  if (loginPwdInput && loginPwdWrapper) {
    function syncEyeToggle() {
      if (loginPwdInput.value && loginPwdInput.value.length > 0) {
        loginPwdWrapper.classList.add('has-value');
      } else {
        loginPwdWrapper.classList.remove('has-value');
      }
    }

    function activateEyeToggle() {
      loginPwdWrapper.classList.add('is-active');
      syncEyeToggle();
    }

    loginPwdInput.addEventListener('focus', activateEyeToggle);
    loginPwdInput.addEventListener('click', activateEyeToggle);
    loginPwdInput.addEventListener('mousedown', activateEyeToggle);
    loginPwdInput.addEventListener('input', syncEyeToggle);
    loginPwdInput.addEventListener('change', syncEyeToggle);

    loginPwdInput.addEventListener('blur', function() {
      syncEyeToggle();
      if (!loginPwdInput.value || loginPwdInput.value.length === 0) {
        loginPwdWrapper.classList.remove('is-active');
      }
    });

    // Asegurar que al interactuar con el botón del ojo no se pierda el foco ni se oculte
    loginPwdWrapper.addEventListener('mousedown', function(e) {
      if (e.target.closest('.ts-password-toggle')) {
        e.preventDefault();
        loginPwdWrapper.classList.add('is-active');
      }
    });
  }

  // Temporizador interactivo de cuenta regresiva de bloqueo en botón
  var initialSeconds = {{ $initialLockout }};
  if (initialSeconds > 0) {
    var emailInput = document.getElementById('email');
    var passwordInput = document.getElementById('password');
    var submitBtn = document.getElementById('login-submit-btn');
    var btnText = document.getElementById('login-btn-text');
    var errorMsg = document.getElementById('email-error-msg');

    function formatTime(s) {
      var m = Math.floor(s / 60);
      var rem = s % 60;
      return (m < 10 ? '0' : '') + m + ':' + (rem < 10 ? '0' : '') + rem;
    }

    function lockUI(seconds) {
      if (emailInput) {
        emailInput.disabled = true;
        emailInput.classList.add('opacity-60', 'cursor-not-allowed');
      }
      if (passwordInput) {
        passwordInput.disabled = true;
        passwordInput.classList.add('opacity-60', 'cursor-not-allowed');
      }
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
      }
      if (btnText) btnText.textContent = '🔒 Bloqueado (' + formatTime(seconds) + ')';
    }

    function unlockUI() {
      if (emailInput) {
        emailInput.disabled = false;
        emailInput.classList.remove('opacity-60', 'cursor-not-allowed');
        emailInput.focus();
      }
      if (passwordInput) {
        passwordInput.disabled = false;
        passwordInput.classList.remove('opacity-60', 'cursor-not-allowed');
      }
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');
      }
      if (btnText) btnText.textContent = 'Entrar al Sistema →';
      if (!errorMsg && emailInput) {
        errorMsg = document.createElement('div');
        errorMsg.id = 'email-error-msg';
        emailInput.parentNode.appendChild(errorMsg);
      }
      if (errorMsg) {
        errorMsg.className = 'text-emerald-500 text-xs font-bold mt-1.5 flex items-start gap-1.5 leading-5';
        errorMsg.innerHTML = '<span class="flex-shrink-0 inline-flex items-center justify-center h-5 select-none">✅</span><span class="leading-5">Bloqueo finalizado. Ya puedes ingresar tus credenciales.</span>';
      }
    }

    var remaining = initialSeconds;
    lockUI(remaining);

    var interval = setInterval(function() {
      remaining--;
      if (remaining <= 0) {
        clearInterval(interval);
        unlockUI();
      } else {
        lockUI(remaining);
      }
    }, 1000);
  }
})();
</script>

@endsection
