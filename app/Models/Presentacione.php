<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Presentacione extends Model
{
    use HasFactory;

    protected $table = 'presentaciones';

    protected $fillable = [
        'pre_nombre',
        'pre_descripcion',
        'pre_estado',
        'pre_fecha_reg',
    ];

    protected $casts = [
        'pre_fecha_reg' => 'date',
    ];

    protected $dates = [
        'pre_fecha_reg',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Producto
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'idpresentacione');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo presentaciones activas
     */
    public function scopeActivos($query)
    {
        return $query->where('pre_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener presentaciones no eliminadas
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('pre_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('pre_nombre', 'like', "%{$nombre}%");
    }

    // ========== MUTATORS ==========

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setPreNombreAttribute($value): void
    {
        $this->attributes['pre_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }
}
