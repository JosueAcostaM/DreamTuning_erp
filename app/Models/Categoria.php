<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    protected $table = 'inv_categoria';

    protected $primaryKey = 'id_inv_categoria';

    public $timestamps = false;
}