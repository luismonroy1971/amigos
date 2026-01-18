<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones_enviadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amigo_id')->constrained('amigos')->cascadeOnDelete();
            $table->string('tipo_notificacion', 30);
            $table->date('fecha_envio');
            $table->string('canal', 20);
            $table->string('estado', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['amigo_id', 'tipo_notificacion', 'fecha_envio', 'canal'], 'unique_notificacion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_enviadas');
    }
};
