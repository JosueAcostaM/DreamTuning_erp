<?php

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Inventario')] class extends Component {
    use WithPagination;

    #[Url(as: 'q')]
    public string $buscar = '';

    #[Url]
    public string $categoria = '';

    #[Url]
    public string $tipo = '';

    #[Url]
    public string $estado = '';

    /**
     * Solo el administrador consulta el inventario (muestra costos).
     */
    public function mount(): void
    {
        abort_unless(auth()->user()->tieneRol('ADMIN'), 403);
    }

    // Al cambiar un filtro se vuelve a la primera página
    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    public function updatedCategoria(): void
    {
        $this->resetPage();
    }

    public function updatedTipo(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function categorias()
    {
        return Categoria::orderBy('nombre')->get();
    }

    /**
     * Cifras de las tarjetas (solo productos activos).
     */
    #[Computed]
    public function resumen(): array
    {
        $activos = fn () => Producto::where('activo', true);

        return [
            'total' => $activos()->count(),
            'venta' => $activos()->whereIn('tipo_producto', ['V', 'A'])->count(),
            'insumos' => $activos()->where('tipo_producto', 'I')->count(),
            'valor' => (float) $activos()->sum(DB::raw('stock_actual * precio_costo')),
            'agotados' => $activos()->where('stock_actual', '<=', 0)->count(),
            'bajos' => $activos()->where('stock_actual', '>', 0)
                ->whereColumn('stock_actual', '<=', 'stock_minimo')->count(),
        ];
    }

    #[Computed]
    public function productos()
    {
        return Producto::query()
            ->with('categoria')
            ->where('activo', true)
            ->when($this->buscar !== '', function ($query) {
                $texto = '%'.$this->buscar.'%';
                $query->where(fn ($q) => $q->where('nombre', 'ilike', $texto)->orWhere('codigo', 'ilike', $texto));
            })
            ->when($this->categoria !== '', fn ($query) => $query->where('id_inv_categoria', $this->categoria))
            ->when($this->tipo !== '', fn ($query) => $query->where('tipo_producto', $this->tipo))
            ->when($this->estado === 'agotado', fn ($query) => $query->where('stock_actual', '<=', 0))
            ->when($this->estado === 'bajo', fn ($query) => $query->where('stock_actual', '>', 0)->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->when($this->estado === 'disponible', fn ($query) => $query->whereColumn('stock_actual', '>', 'stock_minimo'))
            ->when($this->estado === 'alerta', fn ($query) => $query->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->orderBy('nombre')
            ->paginate(10);
    }
}; ?>

<section class="w-full">
    @php
        $r = $this->resumen;
        $estados = [
            'disponible' => ['green', 'Disponible', ''],
            'bajo' => ['amber', 'Stock bajo', 'text-amber-400'],
            'agotado' => ['red', 'Agotado', 'text-red-400'],
        ];
        $tipos = ['V' => 'Venta', 'I' => 'Insumo', 'A' => 'Venta e insumo'];
    @endphp

    <div class="mb-6">
        <flux:heading size="xl" level="1">Gestión de inventario</flux:heading>
        <flux:subheading>Consulta de los insumos de autolavado y accesorios de tuneo.</flux:subheading>
    </div>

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

    {{-- Aviso de alertas --}}
    @if ($r['bajos'] + $r['agotados'] > 0)
        <div class="mb-6 flex items-center justify-between gap-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300">
            <span>{{ $r['bajos'] }} con stock bajo y {{ $r['agotados'] }} agotados. Revise los niveles antes del próximo servicio.</span>
            <flux:button size="sm" variant="ghost" wire:click="$set('estado', 'alerta')">Ver</flux:button>
        </div>
    @endif

    {{-- Tabla de productos --}}
    <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <flux:input
                    wire:model.live.debounce.300ms="buscar"
                    icon="magnifying-glass"
                    placeholder="Buscar por nombre o código..."
                    clearable
                />
            </div>

            <flux:select wire:model.live="categoria">
                <flux:select.option value="">Todas las categorías</flux:select.option>
                @foreach ($this->categorias as $cat)
                    <flux:select.option value="{{ $cat->id_inv_categoria }}">{{ $cat->nombre }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model.live="tipo">
                <flux:select.option value="">Todos los tipos</flux:select.option>
                <flux:select.option value="V">Venta</flux:select.option>
                <flux:select.option value="I">Insumo</flux:select.option>
                <flux:select.option value="A">Venta e insumo</flux:select.option>
            </flux:select>

            <flux:select wire:model.live="estado">
                <flux:select.option value="">Todos los estados</flux:select.option>
                <flux:select.option value="disponible">Disponible</flux:select.option>
                <flux:select.option value="bajo">Stock bajo</flux:select.option>
                <flux:select.option value="agotado">Agotado</flux:select.option>
                <flux:select.option value="alerta">Bajo o agotado</flux:select.option>
            </flux:select>
        </div>

        <flux:table>
            <flux:table.columns>
                <flux:table.column>Producto</flux:table.column>
                <flux:table.column>Categoría</flux:table.column>
                <flux:table.column align="end">Disponible</flux:table.column>
                <flux:table.column align="end">Mínimo</flux:table.column>
                <flux:table.column align="end">Costo unit.</flux:table.column>
                <flux:table.column align="end">Precio venta</flux:table.column>
                <flux:table.column>Estado</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($this->productos as $producto)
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
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center text-zinc-500">
                            No se encontraron productos con esos filtros.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        <div class="mt-4 flex items-center justify-between gap-4">
            <flux:text size="sm">
                @if ($this->productos->total() > 0)
                    Mostrando {{ $this->productos->firstItem() }}–{{ $this->productos->lastItem() }} de {{ $this->productos->total() }} productos
                @endif
            </flux:text>

            <flux:pagination :paginator="$this->productos" />
        </div>
    </div>
</section>