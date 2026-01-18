<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionEnviada extends Model
{
    protected $table = 'notificaciones_enviadas';

    public $timestamps = false;

    protected $fillable = [
        'amigo_id',
        'tipo_notificacion',
        'fecha_envio',
        'canal',
        'estado',
        'created_at',
    ];

    protected $casts = [
        'fecha_envio' => 'date:Y-m-d',
        'created_at' => 'datetime',
    ];

    public function amigo(): BelongsTo
    {
        return $this->belongsTo(Amigo::class, 'amigo_id');
    }
}
