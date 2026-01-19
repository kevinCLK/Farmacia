<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorio extends Model
{
    use HasFactory;

    protected $table = 'laboratorios';

    protected $fillable = [
        'la_nombre',
        'la_descripcion',
        'la_email',
        'la_telefono',
        'la_estado',
        'la_fecha_reg',
    ];

    protected $casts = [
        'la_fecha_reg' => 'date',
    ];

    protected $dates = [
        'la_fecha_reg',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Proveedore
     */
    public function proveedores(): HasMany
    {
        return $this->hasMany(Proveedore::class, 'laboratorios_id');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo laboratorios activos
     */
    public function scopeActivos($query)
    {
        return $query->where('la_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener laboratorios no eliminados
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('la_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('la_nombre', 'like', "%{$nombre}%");
    }

    // ========== MUTATORS ==========

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setLaNombreAttribute($value): void
    {
        $this->attributes['la_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }
}
