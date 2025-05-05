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
        // PABAGO NALANG PAR - KERBS
        Schema::connection('tfinance')
            ->create('finance_user_access_menu', function (Blueprint $table) {
                $table->integer('emp_id');
                $table->string('menu_id');
                $table->string('access_level')->nullable();
                $table->string('modified_by')->nullable();
                $table->string('created_at')->nullable();
                $table->string('updated_at')->nullable();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_user_access_menu');
    }
};
