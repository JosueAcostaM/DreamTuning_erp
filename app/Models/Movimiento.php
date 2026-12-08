<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movimiento extends Model
{
    protected $table = 'inv_movimiento';

    protected $primaryKey = 'id_inv_movimiento';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_inv_producto', 'id_inv_producto');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_seg_usuario', 'id_seg_usuario');
    }
}