<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    protected $table = 'inv_producto';

    protected $primaryKey = 'id_inv_producto';

    public $timestamps = false;

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_inv_categoria', 'id_inv_categoria');
    }

    /** agotado: sin existencias · bajo: en o bajo el mínimo · disponible: sobre el mínimo */
    public function estadoStock(): string
    {
        if ((float) $this->stock_actual <= 0) {
            return 'agotado';
        }

        if ((float) $this->stock_actual <= (float) $this->stock_minimo) {
            return 'bajo';
        }

        return 'disponible';
    }

    /** 20.000 -> "20" · 2.500 -> "2.5" */
    public static function cantidad(mixed $valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 3, '.', ''), '0'), '.');
    }
}