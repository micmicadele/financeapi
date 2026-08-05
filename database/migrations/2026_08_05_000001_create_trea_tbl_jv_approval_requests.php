<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('tfinance')->create('trea_tbl_jv_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('brcode', 10);
            $table->string('branch')->nullable();
            $table->string('jvnumber', 30);
            $table->string('requested_by', 30);
            $table->text('reason');
            $table->string('requested_action', 20);
            $table->string('status', 20)->default('pending');
            $table->string('approved_by', 30)->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->string('disapproved_by', 30)->nullable();
            $table->dateTime('disapproved_at')->nullable();
            $table->text('disapproval_reason')->nullable();
            $table->timestamps();

            $table->index(['brcode', 'jvnumber', 'requested_action', 'status'], 'jv_approval_lookup');
            $table->index(['status', 'requested_action']);
        });
    }

    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('trea_tbl_jv_approval_requests');
    }
};
