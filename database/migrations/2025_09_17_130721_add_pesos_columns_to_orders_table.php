<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'subtotal_pesos')) $table->unsignedInteger('subtotal_pesos')->default(0)->after('status');
            if (!Schema::hasColumn('orders', 'discount_pesos')) $table->unsignedInteger('discount_pesos')->default(0)->after('subtotal_pesos');
            if (!Schema::hasColumn('orders', 'tax_pesos'))      $table->unsignedInteger('tax_pesos')->default(0)->after('discount_pesos');
            if (!Schema::hasColumn('orders', 'total_pesos'))    $table->unsignedInteger('total_pesos')->default(0)->after('tax_pesos');
        });

        // Backfill desde *_cents si existen (redondeo al peso)
        if (Schema::hasColumn('orders', 'subtotal_cents')) {
            DB::statement('UPDATE orders SET subtotal_pesos = ROUND(subtotal_cents/100)');
        }
        if (Schema::hasColumn('orders', 'discount_cents')) {
            DB::statement('UPDATE orders SET discount_pesos = ROUND(discount_cents/100)');
        }
        if (Schema::hasColumn('orders', 'tax_cents')) {
            DB::statement('UPDATE orders SET tax_pesos = ROUND(tax_cents/100)');
        }
        if (Schema::hasColumn('orders', 'total_cents')) {
            DB::statement('UPDATE orders SET total_pesos = ROUND(total_cents/100)');
        }

        // Opcional: si quieres ELIMINAR las columnas en centavos, descomenta:
        /*
        Schema::table('orders', function (Blueprint $table) {
            foreach (['subtotal_cents','discount_cents','tax_cents','total_cents'] as $col) {
                if (Schema::hasColumn('orders',$col)) $table->dropColumn($col);
            }
        });
        */
    }

    public function down(): void
    {
        // No borramos *_pesos en down por seguridad.
    }
};
