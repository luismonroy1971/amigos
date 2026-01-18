<?php

namespace App\Services;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TwilioService
{
    public function sendSms(string $to, string $body): bool
    {
        $sid = (string) config('services.twilio.account_sid', '');
        $token = (string) config('services.twilio.auth_token', '');
        $from = (string) config('services.twilio.from_sms', '');

        if (! $sid || ! $token || ! $from) {
            return false;
        }

        return $this->postMessage($sid, $token, $from, $to, $body)->successful();
    }

    public function sendWhatsApp(string $to, string $body): bool
    {
        $sid = (string) config('services.twilio.account_sid', '');
        $token = (string) config('services.twilio.auth_token', '');
        $from = (string) config('services.twilio.from_whatsapp', '');

        if (! $sid || ! $token || ! $from) {
            return false;
        }

        $normalizedTo = str_starts_with($to, 'whatsapp:') ? $to : 'whatsapp:'.$to;

        return $this->postMessage($sid, $token, $from, $normalizedTo, $body)->successful();
    }

    private function postMessage(string $sid, string $token, string $from, string $to, string $body): Response
    {
        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $to,
                'Body' => $body,
            ]);

        if ($response instanceof PromiseInterface) {
            $resolved = $response->wait();
            if (! $resolved instanceof Response) {
                throw new \RuntimeException('Respuesta inesperada al enviar mensaje');
            }

            return $resolved;
        }

        return $response;
    }
}
