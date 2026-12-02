<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hojas_ruta', function (Blueprint $table) {
            $table->increments('id');
            $table->string('codigo_ruta', 35)->unique();
            $table->unsignedInteger('enrutador_id')->index();
            $table->unsignedInteger('encuestador_id')->index();
            $table->unsignedInteger('punto_atencion_id')->index();
            $table->enum('zona', ['URBANA', 'RURAL', 'MIXTA'])->default('URBANA')->index();
            $table->unsignedSmallInteger('total_encuestas')->default(20);
            $table->dateTime('fecha_creacion')->index();
            $table->date('fecha_entrega_programada')->index();
            $table->dateTime('fecha_entrega_real')->nullable();
            $table->unsignedInteger('entregado_por_ventanilla_id')->nullable()->index();
            $table->date('fecha_limite_minima')->nullable()->index();
            $table->enum('estado', [
                'GENERADA',
                'LISTA_EN_VENTANILLA',
                'ENTREGADA_ENCUESTADOR',
                'EN_CAMPO',
                'FINALIZADA',
            ])->default('LISTA_EN_VENTANILLA')->index();
            $table->text('observaciones_control')->nullable();
            $table->timestamps();

            $table->foreign('enrutador_id')
                ->references('id')
                ->on('usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('encuestador_id')
                ->references('id')
                ->on('usuarios')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('punto_atencion_id')
                ->references('id')
                ->on('puntos_atencion')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('entregado_por_ventanilla_id')
                ->references('id')
                ->on('usuarios')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('hoja_ruta_detalle', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('hoja_ruta_id')->index();
            $table->unsignedInteger('solicitud_id')->unique();
            $table->unsignedSmallInteger('orden_visita');
            $table->boolean('llamada_confirmada')->default(false);
            $table->dateTime('fecha_confirmacion_llamada')->nullable();
            $table->enum('estado_visita', [
                'PENDIENTE',
                'CONFIRMADA',
                'VISITADA',
                'REPROGRAMADA',
                'NO_LOCALIZADA',
            ])->default('PENDIENTE')->index();
            $table->text('observaciones_visita')->nullable();
            $table->timestamps();

            $table->foreign('hoja_ruta_id')
                ->references('id')
                ->on('hojas_ruta')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->foreign('solicitud_id')
                ->references('id')
                ->on('solicitudes_encuesta')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hoja_ruta_detalle');
        Schema::dropIfExists('hojas_ruta');
    }
};
