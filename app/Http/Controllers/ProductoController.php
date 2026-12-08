<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    /** Solo el administrador gestiona el inventario (muestra costos). */
    private function soloAdmin(): void
    {
        abort_unless(auth()->user()->tieneRol('ADMIN'), 403);
    }

    private function reglas(Request $request, ?Producto $producto = null): array
    {
        return [
            'codigo' => [
                'required', 'string', 'max:30',
                Rule::unique('inv_producto', 'codigo')->ignore($producto?->id_inv_producto, 'id_inv_producto'),
            ],
            'nombre' => ['required', 'string', 'max:120'],
            'id_inv_categoria' => ['required', Rule::exists('inv_categoria', 'id_inv_categoria')],
            'marca' => ['nullable', 'string', 'max:60'],
            'tipo_producto' => ['required', Rule::in(['V', 'I', 'A'])],
            'unidad' => ['required', Rule::exists('inv_unidad', 'codigo')],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'precio_costo' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            // Un insumo no se vende: su precio de venta es opcional (se guarda en 0)
            'precio_venta' => [
                Rule::requiredIf(fn () => $request->input('tipo_producto') !== 'I'),
                'nullable', 'numeric', 'min:0', 'max:99999999.99', 'gte:precio_costo',
            ],
            'stock_minimo' => ['required', 'numeric', 'min:0'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'numeric' => 'El campo :attribute debe ser un número.',
            'min' => 'El campo :attribute no puede ser menor a :min.',
            'max' => 'El campo :attribute es demasiado largo o grande.',
            'unique' => 'Ya existe un producto con ese :attribute.',
            'exists' => 'El valor de :attribute no es válido.',
            'in' => 'El valor de :attribute no es válido.',
            'gte' => 'El precio de venta no puede ser menor al costo.',
        ];
    }

    private function atributos(): array
    {
        return [
            'codigo' => 'código',
            'id_inv_categoria' => 'categoría',
            'tipo_producto' => 'tipo',
            'descripcion' => 'descripción',
            'precio_costo' => 'precio de costo',
            'precio_venta' => 'precio de venta',
            'stock_minimo' => 'stock mínimo',
            'stock_actual' => 'stock inicial',
        ];
    }

    private function datosFormulario(): array
    {
        return [
            'categorias' => Categoria::orderBy('nombre')->get(),
            'unidades' => DB::table('inv_unidad')->orderBy('nombre')->get(),
        ];
    }

    public function index(Request $request): View
    {
        $this->soloAdmin();

        $q = trim((string) $request->query('q', ''));
        $categoria = (string) $request->query('categoria', '');
        $tipo = (string) $request->query('tipo', '');
        $estado = (string) $request->query('estado', '');

        $productos = Producto::query()
            ->with('categoria')
            ->where('activo', true)
            ->when($q !== '', function ($query) use ($q) {
                $texto = '%'.$q.'%';
                $query->where(fn ($w) => $w->where('nombre', 'ilike', $texto)->orWhere('codigo', 'ilike', $texto));
            })
            ->when($categoria !== '', fn ($query) => $query->where('id_inv_categoria', $categoria))
            ->when($tipo !== '', fn ($query) => $query->where('tipo_producto', $tipo))
            ->when($estado === 'agotado', fn ($query) => $query->where('stock_actual', '<=', 0))
            ->when($estado === 'bajo', fn ($query) => $query->where('stock_actual', '>', 0)->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->when($estado === 'disponible', fn ($query) => $query->whereColumn('stock_actual', '>', 'stock_minimo'))
            ->when($estado === 'alerta', fn ($query) => $query->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        // Cifras de las tarjetas (solo productos activos)
        $activos = fn () => Producto::where('activo', true);
        $resumen = [
            'total' => $activos()->count(),
            'venta' => $activos()->whereIn('tipo_producto', ['V', 'A'])->count(),
            'insumos' => $activos()->where('tipo_producto', 'I')->count(),
            'valor' => (float) $activos()->sum(DB::raw('stock_actual * precio_costo')),
            'agotados' => $activos()->where('stock_actual', '<=', 0)->count(),
            'bajos' => $activos()->where('stock_actual', '>', 0)
                ->whereColumn('stock_actual', '<=', 'stock_minimo')->count(),
        ];

        $categorias = Categoria::orderBy('nombre')->get();

        return view('productos.index', compact('productos', 'resumen', 'categorias', 'q', 'categoria', 'tipo', 'estado'));
    }

    public function create(): View
    {
        $this->soloAdmin();

        return view('productos.create', $this->datosFormulario());
    }

    public function store(Request $request): RedirectResponse
    {
        $this->soloAdmin();

        $datos = $request->validate(
            $this->reglas($request) + ['stock_actual' => ['required', 'numeric', 'min:0']],
            $this->mensajes(),
            $this->atributos(),
        );

        if ($datos['tipo_producto'] === 'I') {
            $datos['precio_venta'] = 0;
        }
        // La BD no permite un insumo (I) visible en el catálogo
        $datos['visible_catalogo'] = $datos['tipo_producto'] !== 'I' && $request->boolean('visible_catalogo');
        $datos['activo'] = true;

        DB::transaction(function () use ($datos) {
            $producto = Producto::create($datos);

            // El stock inicial entra por el kardex para que no haya descuadre
            if ((float) $datos['stock_actual'] > 0) {
                DB::table('inv_movimiento')->insert([
                    'id_inv_producto' => $producto->id_inv_producto,
                    'tipo' => 'EN',
                    'cantidad' => $datos['stock_actual'],
                    'saldo' => $datos['stock_actual'],
                    'costo_unitario' => $datos['precio_costo'],
                    'motivo' => 'Stock inicial',
                    'id_seg_usuario' => auth()->id(),
                ]);
            }
        });

        return redirect()->route('productos.index')
            ->with('success', 'Producto creado correctamente.');
    }

    public function edit(Producto $producto): View
    {
        $this->soloAdmin();

        return view('productos.edit', ['producto' => $producto] + $this->datosFormulario());
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $this->soloAdmin();

        // El stock NO se edita aquí: solo cambia con movimientos del kardex
        $datos = $request->validate($this->reglas($request, $producto), $this->mensajes(), $this->atributos());

        if ($datos['tipo_producto'] === 'I') {
            $datos['precio_venta'] = 0;
        }
        $datos['visible_catalogo'] = $datos['tipo_producto'] !== 'I' && $request->boolean('visible_catalogo');
        $datos['activo'] = $request->boolean('activo');

        $producto->update($datos);

        return redirect()->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        $this->soloAdmin();

        // No se borra: tiene historial (ventas, kardex). Se desactiva.
        $producto->update(['activo' => false, 'visible_catalogo' => false]);

        return redirect()->route('productos.index')
            ->with('success', 'Producto desactivado.');
    }
}
