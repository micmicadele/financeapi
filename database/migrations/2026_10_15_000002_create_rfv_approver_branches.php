<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('tfinance')->create('trea_rfv_approver_branches', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id', 30);
            $table->string('brcode', 10);
            $table->timestamps();
            $table->unique(['employee_id', 'brcode'], 'rfv_approver_branch_unique');
        });
    }

    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('trea_rfv_approver_branches');
    }
};
