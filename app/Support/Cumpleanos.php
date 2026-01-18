<?php

namespace App\Support;

use Carbon\Carbon;

class Cumpleanos
{
    public static function cumpleDdMm(Carbon $fechaNacimiento): string
    {
        return $fechaNacimiento->format('d/m');
    }

    public static function diasFaltantes(Carbon $fechaNacimiento, Carbon $hoy): int
    {
        $next = Carbon::createFromDate($hoy->year, $fechaNacimiento->month, $fechaNacimiento->day);
        if ($next->isBefore($hoy)) {
            $next->addYear();
        }

        return $hoy->diffInDays($next);
    }
}
