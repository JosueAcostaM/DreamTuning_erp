@php
    $p = $producto ?? null;
    $tipos = ['V' => 'Venta', 'I' => 'Insumo', 'A' => 'Venta e insumo'];
    $visible = session()->hasOldInput() ? (bool) old('visible_catalogo') : ($p?->visible_catalogo ?? true);
    $activo = session()->hasOldInput() ? (bool) old('activo') : ($p?->activo ?? true);
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <flux:input name="codigo" label="Código" :value="old('codigo', $p?->codigo)" required />
    <flux:input name="nombre" label="Nombre" :value="old('nombre', $p?->nombre)" required />

    <flux:select name="id_inv_categoria" label="Categoría">
        @foreach ($categorias as $c)
            <flux:select.option value="{{ $c->id_inv_categoria }}" :selected="(string) old('id_inv_categoria', $p?->id_inv_categoria) === (string) $c->id_inv_categoria">{{ $c->nombre }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="marca" label="Marca" :value="old('marca', $p?->marca)" />

    <flux:select name="tipo_producto" label="Tipo">
        @foreach ($tipos as $clave => $nombre)
            <flux:select.option value="{{ $clave }}" :selected="old('tipo_producto', $p?->tipo_producto ?? 'V') === $clave">{{ $nombre }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:select name="unidad" label="Unidad">
        @foreach ($unidades as $u)
            <flux:select.option value="{{ $u->codigo }}" :selected="old('unidad', $p?->unidad ?? 'UN') === $u->codigo">{{ $u->nombre }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="precio_costo" label="Precio de costo" type="number" step="0.01" min="0" :value="old('precio_costo', $p?->precio_costo)" required />
    <flux:input name="precio_venta" label="Precio de venta (no aplica a insumos)" type="number" step="0.01" min="0" :value="old('precio_venta', $p?->precio_venta)" />

    @unless ($p)
        <flux:input name="stock_actual" label="Stock inicial" type="number" step="0.001" min="0" :value="old('stock_actual', 0)" required />
    @endunless

    <flux:input name="stock_minimo" label="Stock mínimo" type="number" step="0.001" min="0" :value="old('stock_minimo', $p?->stock_minimo ?? 0)" required />
</div>

<div class="mt-4">
    <label for="descripcion" class="mb-1 block text-sm font-medium">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="3"
              class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-white/10 dark:bg-white/10">{{ old('descripcion', $p?->descripcion) }}</textarea>
    @error('descripcion') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
</div>

<div class="mt-4 flex flex-wrap gap-6">
    <flux:checkbox name="visible_catalogo" value="1" label="Visible en catálogo (no aplica a insumos)" :checked="$visible" />
    @if ($p)
        <flux:checkbox name="activo" value="1" label="Activo" :checked="$activo" />
    @endif
</div>
