<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'cli_nombre',
        'cli_paterno',
        'cli_materno',
        'cli_ci',
        'cli_expedido',
        'cli_celular',
        'cli_estado',
        'cli_fecha_reg',
    ];

    protected $casts = [
        'cli_fecha_reg' => 'date',
    ];

    protected $dates = [
        'cli_fecha_reg',
    ];

    // ========== RELACIONES ==========

    /**
     * Relación con Compra
     */
    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class, 'idclientes');
    }

    // ========== SCOPES ==========

    /**
     * Scope para obtener solo clientes activos
     */
    public function scopeActivos($query)
    {
        return $query->where('cli_estado', 'ACTIVO');
    }

    /**
     * Scope para obtener clientes no eliminados
     */
    public function scopeNoEliminados($query)
    {
        return $query->where('cli_estado', '!=', 'ELIMINADO');
    }

    /**
     * Scope para buscar por nombre
     */
    public function scopePorNombre($query, $nombre)
    {
        return $query->where('cli_nombre', 'like', "%{$nombre}%")
            ->orWhere('cli_apellido', 'like', "%{$nombre}%");
    }

    /**
     * Scope para buscar por email
     */
    public function scopePorEmail($query, $email)
    {
        return $query->where('cli_email', $email);
    }

    // ========== ACCESSORS Y MUTATORS ==========

    /**
     * Obtener nombre completo del cliente
     */
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->cli_nombre} {$this->cli_apellido}";
    }

    /**
     * Convertir nombre a mayúsculas automáticamente
     */
    public function setCliNombreAttribute($value): void
    {
        $this->attributes['cli_nombre'] = mb_strtoupper($value ?? '', 'utf-8');
    }

    /**
     * Convertir apellido a mayúsculas automáticamente
     */
    public function setCliApellidoAttribute($value): void
    {
        $this->attributes['cli_apellido'] = mb_strtoupper($value ?? '', 'utf-8');
    }

    // ========== MÉTODOS ÚTILES ==========

    /**
     * Obtener total gastado por el cliente
     */
    public function getTotalGastadoAttribute(): float
    {
        return $this->compras()->sum('compr_total');
    }

    /**
     * Obtener cantidad de compras realizadas
     */
    public function getTotalComprasAttribute(): int
    {
        return $this->compras()->count();
    }
}
