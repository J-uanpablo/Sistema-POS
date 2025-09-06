<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration {
    public function up(): void
    {
        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // "Mesa 1", "Mesa 2" ...
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->string('area')->nullable(); // Terraza, Salón, etc.
            $table->enum('status', ['available', 'occupied', 'reserved', 'cleaning'])
                ->default('available');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};
