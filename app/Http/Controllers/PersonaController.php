<?php

namespace App\Http\Controllers;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class PersonaController extends Controller
{
    public function show(string $dni): JsonResponse
    {
        if (! preg_match('/^[0-9]{8}$/', $dni)) {
            return response()->json(['message' => 'DNI inválido'], 422);
        }

        $token = (string) config('services.facturalahoy.token', '');
        if (! $token) {
            return response()->json(['message' => 'Falta FACTURALAHOY_TOKEN en el .env'], 503);
        }

        try {
            $response = $this->requestPersona($dni, $token);
            $response->throw();
        } catch (ConnectionException $e) {
            $payload = ['message' => 'No se pudo conectar con el servicio de consulta'];
            if (config('app.debug')) {
                $payload['details'] = $e->getMessage();
            }

            return response()->json($payload, 502);
        } catch (RequestException $e) {
            $status = $e->response?->status() ?? 502;

            $payload = ['message' => 'No se pudo consultar el DNI'];
            if (config('app.debug')) {
                $payload['details'] = $e->getMessage();
            }

            return response()->json($payload, $status);
        } catch (\Throwable $e) {
            $payload = ['message' => 'Error inesperado al consultar el DNI'];
            if (config('app.debug')) {
                $payload['details'] = $e->getMessage();
            }

            return response()->json($payload, 502);
        }

        return response()->json($response->json());
    }

    private function requestPersona(string $dni, string $token): Response
    {
        $verify = (bool) config('services.facturalahoy.verify_ssl', true);

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withUserAgent('Amigos/1.0')
                ->withOptions(['verify' => $verify])
                ->get("https://facturalahoy.com/api/persona/{$dni}/{$token}");
        } catch (ConnectionException $e) {
            $message = $e->getMessage();
            $sslError = str_contains($message, 'SSL') || str_contains($message, 'certificate') || str_contains($message, 'cURL error 60');
            $shouldRetry = config('app.debug') && $verify && $sslError;

            if (! $shouldRetry) {
                throw $e;
            }

            $response = Http::timeout(10)
                ->acceptJson()
                ->withUserAgent('Amigos/1.0')
                ->withOptions(['verify' => false])
                ->get("https://facturalahoy.com/api/persona/{$dni}/{$token}");
        }

        if ($response instanceof PromiseInterface) {
            $resolved = $response->wait();
            if (! $resolved instanceof Response) {
                throw new \RuntimeException('Respuesta inesperada al consultar DNI');
            }

            return $resolved;
        }

        return $response;
    }
}
