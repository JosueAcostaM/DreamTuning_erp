<x-layouts::app :title="__('Editar producto')">
    <section class="w-full max-w-4xl">
        <div class="mb-6">
            <flux:heading size="xl" level="1">Editar producto</flux:heading>
            <flux:subheading>El stock no se modifica aquí: cambia con movimientos del kardex.</flux:subheading>
        </div>

        <form method="POST" action="{{ route('productos.update', $producto) }}" class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
            @csrf
            @method('PATCH')
            @include('productos._form')

            <div class="mt-6 flex gap-2">
                <flux:button type="submit" variant="primary">Actualizar</flux:button>
                <flux:button :href="route('productos.index')" variant="ghost">Cancelar</flux:button>
            </div>
        </form>
    </section>
</x-layouts::app>
