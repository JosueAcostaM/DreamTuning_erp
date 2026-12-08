<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'seg_rol';

    protected $primaryKey = 'id_seg_rol';

    public $timestamps = false;
}