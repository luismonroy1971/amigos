<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Amigo extends Model
{
    protected $table = 'amigos';

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'nombre_completo',
        'fecha_nacimiento',
        'sexo',
        'celular',
        'whatsapp',
        'email',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date:Y-m-d',
    ];
}
