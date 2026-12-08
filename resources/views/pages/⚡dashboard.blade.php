<?php

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Inicio')] class extends Component {
    #[Computed]
    public function esAdmin(): bool
    {
        return auth()->user()->tieneRol('ADMIN');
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
            'movimientos' => Movimiento::where('fecha', '>=', now()->subDays(30))->count(),
            'usuarios' => User::where('activo', true)->count(),
        ];
    }

    /** Productos que están en o bajo el mínimo (primero los agotados). */
    #[Computed]
    public function alertas()
    {
        return Producto::query()
            ->with('categoria')
            ->where('activo', true)
            ->whereColumn('stock_actual', '<=', 'stock_minimo')
            ->orderBy('stock_actual')
            ->orderBy('nombre')
            ->limit(8)
            ->get();
    }

    /** Cantidad de productos activos por categoría. */
    #[Computed]
    public function porCategoria()
    {
        return DB::table('inv_categoria as c')
            ->leftJoin('inv_producto as p', function ($join) {
                $join->on('p.id_inv_categoria', '=', 'c.id_inv_categoria')
                    ->where('p.activo', true);
            })
            ->groupBy('c.id_inv_categoria', 'c.nombre')
            ->selectRaw('c.nombre, count(p.id_inv_producto) as total')
            ->orderByDesc('total')
            ->orderBy('c.nombre')
            ->get();
    }

    /** Usuarios activos por rol (solo se muestra al administrador). */
    #[Computed]
    public function usuariosPorRol()
    {
        return DB::table('seg_rol as r')
            ->leftJoin('seg_usuario as u', function ($join) {
                $join->on('u.id_seg_rol', '=', 'r.id_seg_rol')
                    ->where('u.activo', true);
            })
            ->groupBy('r.id_seg_rol', 'r.nombre')
            ->selectRaw('r.nombre, count(u.id_seg_usuario) as total')
            ->orderBy('r.id_seg_rol')
            ->get();
    }
}; ?>

<section class="w-full">
    @php
        $r = $this->resumen;
        $maxCategoria = max(1, (int) $this->porCategoria->max('total'));
        $panel = 'rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900';
    @endphp

    <div class="mb-6">
        <flux:heading size="xl" level="1">Inicio</flux:heading>
        <flux:subheading>Resumen general de Dream Tuning.</flux:subheading>
    </div>

    {{-- Tarjetas de resumen --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="{{ $panel }}">
            <flux:text size="sm">Productos activos</flux:text>
            <div class="mt-1 text-3xl font-semibold">{{ $r['total'] }}</div>
            <flux:text size="sm" class="mt-1">{{ $r['venta'] }} para venta · {{ $r['insumos'] }} insumos</flux:text>
        </div>

        @if ($this->esAdmin)
            <div class="{{ $panel }}">
                <flux:text size="sm">Valor del inventario</flux:text>
                <div class="mt-1 text-3xl font-semibold">$ {{ number_format($r['valor'], 2) }}</div>
                <flux:text size="sm" class="mt-1">USD · a costo de compra</flux:text>
            </div>
        @endif

        <div class="{{ $panel }}">
            <flux:text size="sm">Stock bajo</flux:text>
            <div class="mt-1 text-3xl font-semibold text-amber-400">{{ $r['bajos'] }}</div>
            <flux:text size="sm" class="mt-1">Productos por reponer</flux:text>
        </div>

        <div class="{{ $panel }}">
            <flux:text size="sm">Agotados</flux:text>
            <div class="mt-1 text-3xl font-semibold text-red-400">{{ $r['agotados'] }}</div>
            <flux:text size="sm" class="mt-1">Requieren atención inmediata</flux:text>
        </div>

        <div class="{{ $panel }}">
            <flux:text size="sm">Movimientos de inventario</flux:text>
            <div class="mt-1 text-3xl font-semibold">{{ $r['movimientos'] }}</div>
            <flux:text size="sm" class="mt-1">En los últimos 30 días</flux:text>
        </div>

        @if ($this->esAdmin)
            <div class="{{ $panel }}">
                <flux:text size="sm">Usuarios activos</flux:text>
                <div class="mt-1 text-3xl font-semibold">{{ $r['usuarios'] }}</div>
                <flux:text size="sm" class="mt-1">Con acceso al sistema</flux:text>
            </div>
        @endif
    </div>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        {{-- Alertas de stock --}}
        <div class="{{ $panel }}">
            <div class="mb-3 flex items-center justify-between gap-4">
                <flux:heading size="lg">Alertas de stock</flux:heading>
                @if ($this->esAdmin)
                    <flux:button size="sm" variant="ghost" :href="route('productos.index', ['estado' => 'alerta'])">Ver inventario</flux:button>
                @endif
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($this->alertas as $producto)
                    @php($agotado = (float) $producto->stock_actual <= 0)
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <div class="truncate font-medium">{{ $producto->nombre }}</div>
                            <div class="text-xs text-zinc-500">{{ $producto->codigo }} · {{ $producto->categoria?->nombre }}</div>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <div class="text-end text-sm">
                                <span class="font-semibold {{ $agotado ? 'text-red-400' : 'text-amber-400' }}">
                                    {{ \App\Models\Producto::cantidad($producto->stock_actual) }} {{ $producto->unidad }}
                                </span>
                                <div class="text-xs text-zinc-500">mín. {{ \App\Models\Producto::cantidad($producto->stock_minimo) }}</div>
                            </div>
                            <flux:badge size="sm" :color="$agotado ? 'red' : 'amber'">{{ $agotado ? 'Agotado' : 'Stock bajo' }}</flux:badge>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-zinc-500">Todo el inventario está sobre el mínimo.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            {{-- Productos por categoría --}}
            <div class="{{ $panel }}">
                <flux:heading size="lg" class="mb-3">Productos por categoría</flux:heading>

                <div class="space-y-3">
                    @forelse ($this->porCategoria as $cat)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span>{{ $cat->nombre }}</span>
                                <span class="font-semibold">{{ $cat->total }}</span>
                            </div>
                            <div class="h-2 rounded-full bg-zinc-200 dark:bg-zinc-800">
                                <div class="h-2 rounded-full bg-red-600" style="width: {{ round($cat->total / $maxCategoria * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-sm text-zinc-500">Aún no hay categorías.</div>
                    @endforelse
                </div>
            </div>

            {{-- Usuarios por rol (solo administrador) --}}
            @if ($this->esAdmin)
                <div class="{{ $panel }}">
                    <flux:heading size="lg" class="mb-3">Usuarios por rol</flux:heading>

                    <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($this->usuariosPorRol as $rol)
                            <div class="flex items-center justify-between py-2.5">
                                <span>{{ ucfirst(strtolower($rol->nombre)) }}</span>
                                <flux:badge size="sm" color="zinc">{{ $rol->total }}</flux:badge>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>