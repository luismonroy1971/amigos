<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amigos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo_documento', 2);
            $table->string('numero_documento', 20)->unique();
            $table->string('nombre_completo', 255);
            $table->date('fecha_nacimiento');
            $table->string('sexo', 20)->nullable();
            $table->string('celular', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->timestamps();

            $table->index('fecha_nacimiento');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE amigos ADD cumple_mes TINYINT UNSIGNED GENERATED ALWAYS AS (MONTH(fecha_nacimiento)) STORED');
            DB::statement('ALTER TABLE amigos ADD cumple_dia TINYINT UNSIGNED GENERATED ALWAYS AS (DAY(fecha_nacimiento)) STORED');
            DB::statement('CREATE INDEX idx_cumpleanos ON amigos (cumple_mes, cumple_dia)');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('amigos') && DB::getDriverName() === 'mysql') {
            DB::statement('DROP INDEX idx_cumpleanos ON amigos');
        }

        Schema::dropIfExists('amigos');
    }
};
