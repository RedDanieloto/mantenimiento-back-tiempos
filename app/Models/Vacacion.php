<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacacion extends Model
{
    protected $table = 'vacacions';

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_AUTORIZADA = 'autorizada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $fillable = [
        'employee_number',
        'fecha_inicio',
        'fecha_fin',
        'motivo',
        'autorizadas_por',
        'estado',
    ];

    protected $casts = [
        'employee_number' => 'integer',
        'fecha_inicio' => 'date:Y-m-d',
        'fecha_fin' => 'date:Y-m-d',
    ];

    // Relación con el empleado (User) mediante su número de empleado
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_number', 'employee_number');
    }

    // Alias para compatibilidad
    public function empleado(): BelongsTo
    {
        return $this->user();
    }

    public function esAutorizada(): bool
    {
        return $this->estado === self::ESTADO_AUTORIZADA;
    }

    public function esRechazada(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADA;
    }

    public function esNoAutorizada(): bool
    {
        return $this->esRechazada() || $this->estado === 'no autorizada';
    }

    public function esPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }
}
