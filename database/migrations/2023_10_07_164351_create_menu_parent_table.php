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
        Schema::connection('tfinance')->create('menu_parent', function (Blueprint $table) {
            $table->id();
            $table->string('parent_code', 255);
            $table->string('parent_name', 255);
            $table->string('system_name', 255);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('menu_parent');
    }
};
