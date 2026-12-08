<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;


class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'seg_usuario';

    protected $primaryKey = 'id_seg_usuario';

    public $timestamps = false;

    protected $fillable = [
        'codigo', 'nombres', 'correo', 'clave', 'id_seg_rol', 'activo',
        'name', 'email', 'password', // alias que usan las vistas del starter kit
    ];

    protected $hidden = ['clave', 'remember_token'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'clave';
    }

    public function getAuthPassword(): string
    {
        return $this->clave;
    }

    /**
     * seg_usuario no tiene columna remember_token: sin esto, marcar
     * "Recordarme" en el login falla con un error SQL.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function id(): Attribute
    {
        return Attribute::get(fn () => $this->getKey());
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['nombres'] ?? '',
            set: fn ($value) => ['nombres' => $value],
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['correo'] ?? '',
            set: fn ($value) => ['correo' => $value],
        );
    }

    protected function password(): Attribute
    {
        return Attribute::set(fn ($value) => ['clave' => Hash::make($value)]);
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_seg_rol', 'id_seg_rol');
    }

    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol?->nombre, $roles, true);
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
