<x-layouts::auth title="Iniciar sesión">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Dream Tuning ERP" description="Ingrese su código de usuario y su clave" />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="codigo"
                label="Código de usuario"
                :value="old('codigo')"
                type="text"
                required
                autofocus
                autocomplete="username"
                placeholder="admin"
            />

            <flux:input
                name="password"
                label="Clave"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Clave"
                viewable
            />

            <flux:checkbox name="remember" label="Recordarme" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    Iniciar sesión
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>