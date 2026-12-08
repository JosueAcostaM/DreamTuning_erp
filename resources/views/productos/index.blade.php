<x-layouts::app :title="__('Inventario')">
    @php
        $r = $resumen;
        $estados = [
            'disponible' => ['green', 'Disponible', ''],
            'bajo' => ['amber', 'Stock bajo', 'text-amber-400'],
            'agotado' => ['red', 'Agotado', 'text-red-400'],
        ];
        $tipos = ['V' => 'Venta', 'I' => 'Insumo', 'A' => 'Venta e insumo'];
    @endphp

    <section class="w-full">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">Gestión de inventario</flux:heading>
                <flux:subheading>Insumos de autolavado y accesorios de tuneo.</flux:subheading>
            </div>
            <flux:button variant="primary" icon="plus" :href="route('productos.create')">Nuevo producto</flux:button>
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                {{ session('success') }}
            </div>
        @endif

        {{-- Tarjetas de resumen --}}
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">Productos registrados</flux:text>
                <div class="mt-1 text-3xl font-semibold">{{ $r['total'] }}</div>
                <flux:text size="sm" class="mt-1">{{ $r['venta'] }} para venta · {{ $r['insumos'] }} insumos</flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">Valor del inventario</flux:text>
                <div class="mt-1 text-3xl font-semibold">$ {{ number_format($r['valor'], 2) }}</div>
                <flux:text size="sm" class="mt-1">USD · a costo de compra</flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">Stock bajo</flux:text>
                <div class="mt-1 text-3xl font-semibold text-amber-400">{{ $r['bajos'] }}</div>
                <flux:text size="sm" class="mt-1">Productos por reponer</flux:text>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text size="sm">Agotados</flux:text>
                <div class="mt-1 text-3xl font-semibold text-red-400">{{ $r['agotados'] }}</div>
                <flux:text size="sm" class="mt-1">Requieren atención inmediata</flux:text>
            </div>
        </div>

        @if ($r['bajos'] + $r['agotados'] > 0)
            <div class="mb-6 flex items-center justify-between gap-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300">
                <span>{{ $r['bajos'] }} con stock bajo y {{ $r['agotados'] }} agotados. Revise los niveles antes del próximo servicio.</span>
                <flux:button size="sm" variant="ghost" :href="route('productos.index', ['estado' => 'alerta'])">Ver</flux:button>
            </div>
        @endif

        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
            {{-- Filtros (GET: la página se recarga con los parámetros en la URL) --}}
            <form method="GET" action="{{ route('productos.index') }}" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <flux:input name="q" :value="$q" icon="magnifying-glass" placeholder="Buscar por nombre o código..." />
                </div>

                <flux:select name="categoria">
                    <flux:select.option value="">Todas las categorías</flux:select.option>
                    @foreach ($categorias as $cat)
                        <flux:select.option value="{{ $cat->id_inv_categoria }}" :selected="(string) $cat->id_inv_categoria === $categoria">{{ $cat->nombre }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select name="tipo">
                    <flux:select.option value="">Todos los tipos</flux:select.option>
                    @foreach ($tipos as $clave => $nombre)
                        <flux:select.option value="{{ $clave }}" :selected="$tipo === $clave">{{ $nombre }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:select name="estado">
                    <flux:select.option value="">Todos los estados</flux:select.option>
                    <flux:select.option value="disponible" :selected="$estado === 'disponible'">Disponible</flux:select.option>
                    <flux:select.option value="bajo" :selected="$estado === 'bajo'">Stock bajo</flux:select.option>
                    <flux:select.option value="agotado" :selected="$estado === 'agotado'">Agotado</flux:select.option>
                    <flux:select.option value="alerta" :selected="$estado === 'alerta'">Bajo o agotado</flux:select.option>
                </flux:select>

                <div class="flex gap-2">
                    <flux:button type="submit" variant="filled">Filtrar</flux:button>
                    <flux:button :href="route('productos.index')" variant="ghost">Limpiar</flux:button>
                </div>
            </form>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Producto</flux:table.column>
                    <flux:table.column>Categoría</flux:table.column>
                    <flux:table.column align="end">Disponible</flux:table.column>
                    <flux:table.column align="end">Mínimo</flux:table.column>
                    <flux:table.column align="end">Costo unit.</flux:table.column>
                    <flux:table.column align="end">Precio venta</flux:table.column>
                    <flux:table.column>Estado</flux:table.column>
                    <flux:table.column align="end">Acciones</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($productos as $producto)
                        @php($info = $estados[$producto->estadoStock()])
                        <flux:table.row :key="$producto->id_inv_producto">
                            <flux:table.cell>
                                <div class="font-medium">{{ $producto->nombre }}</div>
                                <div class="text-xs text-zinc-500">{{ $producto->codigo }} · {{ $tipos[$producto->tipo_producto] }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $producto->categoria?->nombre }}</flux:table.cell>
                            <flux:table.cell align="end" class="font-semibold {{ $info[2] }}">
                                {{ \App\Models\Producto::cantidad($producto->stock_actual) }} {{ $producto->unidad }}
                            </flux:table.cell>
                            <flux:table.cell align="end">{{ \App\Models\Producto::cantidad($producto->stock_minimo) }}</flux:table.cell>
                            <flux:table.cell align="end">$ {{ number_format($producto->precio_costo, 2) }}</flux:table.cell>
                            <flux:table.cell align="end">
                                {{ $producto->tipo_producto === 'I' ? '—' : '$ '.number_format($producto->precio_venta, 2) }}
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$info[0]">{{ $info[1] }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex items-center justify-end gap-2">
                                    <flux:button size="sm" :href="route('productos.edit', $producto)">Editar</flux:button>

                                    <form method="POST" action="{{ route('productos.destroy', $producto) }}"
                                          onsubmit="return confirm('¿Desactivar este producto?')">
                                        @csrf
                                        @method('DELETE')
                                        <flux:button size="sm" variant="danger" type="submit">Desactivar</flux:button>
                                    </form>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-500">
                                No se encontraron productos con esos filtros.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            <div class="mt-4 flex items-center justify-between gap-4">
                <flux:text size="sm">
                    @if ($productos->total() > 0)
                        Mostrando {{ $productos->firstItem() }}–{{ $productos->lastItem() }} de {{ $productos->total() }} productos
                    @endif
                </flux:text>

                <flux:pagination :paginator="$productos" />
            </div>
        </div>
    </section>
</x-layouts::app>
