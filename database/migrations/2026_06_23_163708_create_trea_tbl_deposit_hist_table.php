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
        Schema::connection('tfinance')->create('trea_tbl_deposits_hist', function (Blueprint $table) {
            $table->id('uid');
            $table->string('brcode', 50);
            $table->string('acctcode', 50);
            $table->float('amount');
            $table->date('collectiondate');
            $table->date('depositdate');
            $table->string('remarks', 120)->nullable();
            $table->string('status', 200)->nullable();
            $table->string('deposit_id', 200)->nullable();
            $table->string('created_by', 200)->nullable();
            $table->string('approved_by', 200)->nullable();
            $table->date('approved_at')->nullable();
            $table->string('edited_by', 200)->nullable();
            $table->date('edit_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('trea_tbl_deposits_hist');
    }
};
