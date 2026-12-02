<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HojaRutaDetalle extends Model
{
    protected $table = 'hoja_ruta_detalle';

    protected $fillable = [
        'hoja_ruta_id',
        'solicitud_id',
        'orden_visita',
        'llamada_confirmada',
        'fecha_confirmacion_llamada',
        'estado_visita',
        'observaciones_visita',
    ];

    protected function casts(): array
    {
        return [
            'orden_visita' => 'integer',
            'llamada_confirmada' => 'boolean',
            'fecha_confirmacion_llamada' => 'datetime',
        ];
    }

    public function hojaRuta(): BelongsTo
    {
        return $this->belongsTo(HojaRuta::class, 'hoja_ruta_id');
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(SolicitudEncuesta::class, 'solicitud_id');
    }
}
