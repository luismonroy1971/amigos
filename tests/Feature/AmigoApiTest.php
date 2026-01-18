<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDO;
use Tests\TestCase;

class AmigoApiTest extends TestCase
{
    use RefreshDatabase;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        if (! extension_loaded('pdo_mysql')) {
            return;
        }

        $host = env('DB_HOST', '127.0.0.1');
        $port = env('DB_PORT', '3306');
        $user = env('DB_USERNAME', 'root');
        $pass = env('DB_PASSWORD', '');
        $db = env('DB_DATABASE', 'amigos_test');

        try {
            $pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (\Throwable) {
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql no está disponible en este entorno.');
        }
    }

    public function test_crea_amigo_y_devuelve_201(): void
    {
        Carbon::setTestNow('2026-01-10');

        $payload = [
            'tipo_documento' => '04',
            'numero_documento' => '123456789',
            'nombre_completo' => 'Juan Perez',
            'fecha_nacimiento' => '1990-01-11',
            'sexo' => 'M',
            'celular' => '999999999',
            'whatsapp' => '999999999',
            'email' => 'juan@example.com',
        ];

        $response = $this->postJson('/api/amigos', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('amigos', [
            'numero_documento' => '123456789',
            'nombre_completo' => 'Juan Perez',
            'sexo' => 'M',
        ]);
    }

    public function test_listado_omite_anio_y_ordena_por_proximidad(): void
    {
        Carbon::setTestNow('2026-01-10');

        $this->postJson('/api/amigos', [
            'tipo_documento' => '04',
            'numero_documento' => 'A1',
            'nombre_completo' => 'Cumple Hoy',
            'fecha_nacimiento' => '1980-01-10',
        ])->assertStatus(201);

        $this->postJson('/api/amigos', [
            'tipo_documento' => '04',
            'numero_documento' => 'A2',
            'nombre_completo' => 'Cumple Mañana',
            'fecha_nacimiento' => '1980-01-11',
        ])->assertStatus(201);

        $this->postJson('/api/amigos', [
            'tipo_documento' => '04',
            'numero_documento' => 'A3',
            'nombre_completo' => 'Cumple Ayer',
            'fecha_nacimiento' => '1980-01-09',
        ])->assertStatus(201);

        $res = $this->getJson('/api/amigos?per_page=10');
        $res->assertOk();

        $data = $res->json('data');
        $this->assertIsArray($data);
        $this->assertCount(3, $data);

        $this->assertSame('Cumple Hoy', $data[0]['nombre_completo']);
        $this->assertSame('10/01', $data[0]['cumple_ddmm']);

        $this->assertSame('Cumple Mañana', $data[1]['nombre_completo']);
        $this->assertSame('11/01', $data[1]['cumple_ddmm']);

        $this->assertSame('Cumple Ayer', $data[2]['nombre_completo']);
        $this->assertSame('09/01', $data[2]['cumple_ddmm']);

        foreach ($data as $row) {
            $this->assertMatchesRegularExpression('/^[0-9]{2}\/[0-9]{2}$/', $row['cumple_ddmm']);
            $this->assertStringNotContainsString('-', $row['cumple_ddmm']);
            $this->assertArrayNotHasKey('dias_faltantes', $row);
            $this->assertArrayNotHasKey('celular', $row);
            $this->assertArrayNotHasKey('whatsapp', $row);
            $this->assertArrayNotHasKey('email', $row);
        }
    }
}
