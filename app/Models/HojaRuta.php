<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HojaRuta extends Model
{
    protected $table = 'hojas_ruta';

    protected $fillable = [
        'codigo_ruta',
        'enrutador_id',
        'encuestador_id',
        'punto_atencion_id',
        'zona',
        'total_encuestas',
        'fecha_creacion',
        'fecha_entrega_programada',
        'fecha_entrega_real',
        'entregado_por_ventanilla_id',
        'fecha_limite_minima',
        'estado',
        'observaciones_control',
    ];

    protected function casts(): array
    {
        return [
            'total_encuestas' => 'integer',
            'fecha_creacion' => 'datetime',
            'fecha_entrega_programada' => 'date',
            'fecha_entrega_real' => 'datetime',
            'fecha_limite_minima' => 'date',
        ];
    }

    public function enrutador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrutador_id');
    }

    public function encuestador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encuestador_id');
    }

    public function puntoAtencion(): BelongsTo
    {
        return $this->belongsTo(PuntoAtencion::class, 'punto_atencion_id');
    }

    public function entregadoPorVentanilla(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por_ventanilla_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(HojaRutaDetalle::class, 'hoja_ruta_id')->orderBy('orden_visita');
    }

    public function solicitudes(): BelongsToMany
    {
        return $this->belongsToMany(
            SolicitudEncuesta::class,
            'hoja_ruta_detalle',
            'hoja_ruta_id',
            'solicitud_id'
        )->withPivot([
            'id',
            'orden_visita',
            'llamada_confirmada',
            'fecha_confirmacion_llamada',
            'estado_visita',
            'observaciones_visita',
        ])->withTimestamps()->orderByPivot('orden_visita');
    }
}
