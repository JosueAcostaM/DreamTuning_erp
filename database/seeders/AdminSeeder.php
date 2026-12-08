<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Crea los roles (si faltan) y el usuario admin. Se puede ejecutar varias veces.
     * Usuario: admin · Clave: Admin123*  (cambiarla en producción)
     */
    public function run(): void
    {
        DB::table('seg_rol')->insertOrIgnore([
            ['nombre' => 'ADMIN'],
            ['nombre' => 'CAJERO'],
            ['nombre' => 'LAVADOR'],
        ]);

        User::updateOrCreate(
            ['codigo' => 'admin'],
            [
                'nombres' => 'Administrador',
                'correo' => 'admin@dreamtuning.com',
                'clave' => Hash::make('Admin123*'),
                'id_seg_rol' => Rol::where('nombre', 'ADMIN')->value('id_seg_rol'),
                'activo' => true,
            ],
        );
    }
}
