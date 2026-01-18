<?php

namespace App\Console\Commands;

use App\Models\Amigo;
use App\Models\NotificacionEnviada;
use App\Services\TwilioService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class EnviarNotificacionesCumpleanos extends Command
{
    protected $signature = 'notificaciones:enviar-cumpleanos';

    protected $description = 'Envía felicitaciones y recordatorios de cumpleaños';

    public function handle(TwilioService $twilio): int
    {
        $today = Carbon::today();

        $amigos = Amigo::query()->get();

        foreach ($amigos as $amigo) {
            $birth = Carbon::parse($amigo->fecha_nacimiento);
            $next = Carbon::createFromDate($today->year, $birth->month, $birth->day);
            if ($next->isBefore($today)) {
                $next->addYear();
            }

            $diasFaltantes = $today->diffInDays($next);

            $tipoNotificacion = null;
            $mensaje = null;

            if ($diasFaltantes === 0) {
                $tipoNotificacion = 'felicitacion';
                $mensaje = '¡Feliz cumpleaños '.$amigo->nombre_completo.'! Que tengas un día maravilloso';
            } elseif (in_array($diasFaltantes, [1, 2, 3, 4, 5], true)) {
                $tipoNotificacion = 'recordatorio_'.$diasFaltantes;
                $mensaje = 'Recordatorio: El cumpleaños de '.$amigo->nombre_completo.' es en '.$diasFaltantes.' días ('.$birth->format('d/m').')';
            }

            if (! $tipoNotificacion || ! $mensaje) {
                continue;
            }

            $this->enviarPorCanales($amigo->id, $amigo->email, $amigo->celular, $amigo->whatsapp, $tipoNotificacion, $today, $mensaje, $twilio);
        }

        return self::SUCCESS;
    }

    private function enviarPorCanales(
        int $amigoId,
        ?string $email,
        ?string $celular,
        ?string $whatsapp,
        string $tipoNotificacion,
        Carbon $fechaEnvio,
        string $mensaje,
        TwilioService $twilio
    ): void {
        if ($email) {
            $this->enviarYRegistrar($amigoId, $tipoNotificacion, $fechaEnvio, 'email', function () use ($email, $mensaje): bool {
                try {
                    Mail::raw($mensaje, function ($mail) use ($email) {
                        $mail->to($email)->subject('Notificación de cumpleaños');
                    });

                    return true;
                } catch (\Throwable) {
                    return false;
                }
            });
        }

        if ($celular) {
            $this->enviarYRegistrar($amigoId, $tipoNotificacion, $fechaEnvio, 'sms', function () use ($celular, $mensaje, $twilio): bool {
                return $twilio->sendSms($celular, $mensaje);
            });
        }

        if ($whatsapp) {
            $this->enviarYRegistrar($amigoId, $tipoNotificacion, $fechaEnvio, 'whatsapp', function () use ($whatsapp, $mensaje, $twilio): bool {
                return $twilio->sendWhatsApp($whatsapp, $mensaje);
            });
        }
    }

    private function enviarYRegistrar(
        int $amigoId,
        string $tipoNotificacion,
        Carbon $fechaEnvio,
        string $canal,
        callable $send
    ): void {
        $yaEnviada = NotificacionEnviada::query()
            ->where('amigo_id', $amigoId)
            ->where('tipo_notificacion', $tipoNotificacion)
            ->whereDate('fecha_envio', $fechaEnvio->toDateString())
            ->where('canal', $canal)
            ->exists();

        if ($yaEnviada) {
            return;
        }

        $ok = false;
        try {
            $ok = (bool) $send();
        } catch (\Throwable) {
            $ok = false;
        }

        NotificacionEnviada::create([
            'amigo_id' => $amigoId,
            'tipo_notificacion' => $tipoNotificacion,
            'fecha_envio' => $fechaEnvio->toDateString(),
            'canal' => $canal,
            'estado' => $ok ? 'enviado' : 'fallido',
            'created_at' => now(),
        ]);
    }
}
