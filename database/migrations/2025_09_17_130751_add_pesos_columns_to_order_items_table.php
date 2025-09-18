<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'unit_price_pesos')) $table->unsignedInteger('unit_price_pesos')->default(0)->after('product_name');
            if (!Schema::hasColumn('order_items', 'line_total_pesos')) $table->unsignedInteger('line_total_pesos')->default(0)->after('qty');
        });

        // Backfill desde *_cents si existen (redondeo al peso)
        if (Schema::hasColumn('order_items', 'unit_price_cents')) {
            DB::statement('UPDATE order_items SET unit_price_pesos = ROUND(unit_price_cents/100)');
        }
        if (Schema::hasColumn('order_items', 'line_total_cents')) {
            DB::statement('UPDATE order_items SET line_total_pesos = ROUND(line_total_cents/100)');
        }

        // Opcional: eliminar columnas en centavos
        /*
        Schema::table('order_items', function (Blueprint $table) {
            foreach (['unit_price_cents','line_total_cents'] as $col) {
                if (Schema::hasColumn('order_items',$col)) $table->dropColumn($col);
            }
        });
        */
    }

    public function down(): void
    {
        // No borramos *_pesos en down por seguridad.
    }
};
