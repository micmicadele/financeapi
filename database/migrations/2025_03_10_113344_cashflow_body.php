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
        Schema::create('tCashflowDetails', function (Blueprint $table) {
            $table->id('uid');
            $table->string('head_uid');
            $table->string('group');
            $table->string('account_name')->default('NOT DEFINED');
            $table->string('account_code');
            $table->float('dv')->default(0);
            $table->float('dv_prev')->default(0);
            $table->float('jv')->default(0);
            $table->float('jv_prev')->default(0);
            $table->float('crb')->default(0);
            $table->float('crb_prev')->default(0);
            $table->float('crj')->default(0);
            $table->float('crj_prev')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
        Schema::dropIfExists('tCashflowDetails');
    }
};
