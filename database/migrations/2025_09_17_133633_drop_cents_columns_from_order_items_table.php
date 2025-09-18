<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'unit_price_cents')) {
                $table->dropColumn('unit_price_cents');
            }
            if (Schema::hasColumn('order_items', 'line_total_cents')) {
                $table->dropColumn('line_total_cents');
            }
        });
    }

    public function down(): void
    {
        // Si necesitas rollback, vuelve a crearlas, pero ya no las usaremos.
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'unit_price_cents')) {
                $table->unsignedInteger('unit_price_cents')->after('unit_price_pesos');
            }
            if (!Schema::hasColumn('order_items', 'line_total_cents')) {
                $table->unsignedInteger('line_total_cents')->after('line_total_pesos');
            }
        });
    }
};
