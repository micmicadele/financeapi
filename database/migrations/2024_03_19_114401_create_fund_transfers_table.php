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
        Schema::connection('tfinance')->create('trea_tbl_fund_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('accountnumber_from');
            $table->string('accountnumber_to');
            $table->string('brcode_from');
            $table->string('brcode_to');
            $table->string('check_number');
            $table->float('check_amount');
            $table->date('check_date');
            $table->string('particulars');
            $table->string('status');
            $table->string('bankname_from');
            $table->string('bankname_to');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_transfers');
    }
};
