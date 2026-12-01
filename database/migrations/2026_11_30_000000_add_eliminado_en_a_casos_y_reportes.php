<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eliminación de reportes falsos por el administrador: se marcan con la fecha y dejan de
     * mostrarse, sin borrar la fila ni el historial (RNF08). La API también la agrega si falta.
     */
    public function up(): void
    {
        foreach (['reportes', 'casos'] as $tabla) {
            if (! Schema::hasColumn($tabla, 'eliminado_en')) {
                Schema::table($tabla, fn (Blueprint $table) => $table->timestamp('eliminado_en')->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (['reportes', 'casos'] as $tabla) {
            Schema::table($tabla, fn (Blueprint $table) => $table->dropColumn('eliminado_en'));
        }
    }
};
