<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas_guardadas', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->unsignedInteger('usuario_id');
            $tabla->string('termino', 100);
            $tabla->timestamp('creado_en')->useCurrent();
            $tabla->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
            $tabla->index(['usuario_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas_guardadas');
    }
};
