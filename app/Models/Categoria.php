<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'ca_nombre',
        'ca_descripcion',
        'ca_estado',
        'ca_fecha_reg',
    ];

    protected $casts = [
        'ca_fecha_reg' => 'date',
    ];

    protected $dates = [
        'ca_fecha_reg',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Producto
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'idcategoria');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo categorías activas
     */
    public function scopeActivos($query)
    {
        return $query->where('ca_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener categorías no eliminadas
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('ca_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('ca_nombre', 'like', "%{$nombre}%");
    }

    // ========== MUTATORS ==========

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setCaNombreAttribute($value): void
    {
        $this->attributes['ca_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }
}
