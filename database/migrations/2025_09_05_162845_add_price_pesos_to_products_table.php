<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'price_pesos') && !Schema::hasColumn('products', 'price_pesos')) {
                $table->renameColumn('price_pesos', 'price_pesos');
            }
        });
    }
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'price_pesos')) {
                $table->renameColumn('price_pesos', 'price_pesos');
            }
        });
    }
};
