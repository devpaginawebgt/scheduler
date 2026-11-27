<x-guest-layout>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold text-gray-900">Iniciar sesión</h1>
        <p class="text-sm text-gray-500 mt-1">Ingresa tus credenciales para continuar</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                    required autofocus autocomplete="username"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent {{ $errors->has('email') ? 'border-red-400' : 'border-gray-300' }}">
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Contraseña</label>
                <input id="password" type="password" name="password"
                    required autocomplete="current-password"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-slate-500 focus:border-transparent {{ $errors->has('password') ? 'border-red-400' : 'border-gray-300' }}">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div class="flex items-center">
                <input id="remember_me" type="checkbox" name="remember"
                    class="rounded border-gray-300 text-slate-700 focus:ring-slate-500">
                <label for="remember_me" class="ml-2 text-sm text-gray-600">Recordarme</label>
            </div>
        </div>

        <button type="submit"
            class="w-full mt-6 bg-slate-900 text-white py-2.5 px-4 rounded-lg text-sm font-medium hover:bg-slate-800 transition-colors cursor-pointer">
            Iniciar sesión
        </button>
    </form>
</x-guest-layout>
