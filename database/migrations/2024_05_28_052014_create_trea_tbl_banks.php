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
        Schema::create('trea_tbl_banks', function (Blueprint $table) {
            $table->id('uid');
            $table->string('brcode')->nullable();
            $table->string('company')->nullable();
            $table->string('acctcode')->nullable();
            $table->string('acctname')->nullable();
            $table->string('acctnumber')->nullable();
            $table->integer('bankid')->nullable();
            $table->float('BegBal')->nullable();
            $table->string('accttype')->nullable();
            $table->string('bankbranch')->nullable();
            $table->date('begbalsetupdate')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trea_tbl_banks');
    }
};
