<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('tfinance')->create('trea_tbl_rfv_unposting_requests', function (Blueprint $table) {
            $table->id();
            $table->string('brcode', 10);
            $table->string('rfvnum', 30);
            $table->string('requested_by', 30);
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->string('processed_by', 30)->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['brcode', 'rfvnum', 'status'], 'rfv_unposting_lookup');
        });
        DB::connection('tfinance')->table('trea_lib_modules')->updateOrInsert(
            ['module_name' => 'RFV Unposting Requests'], []
        );
    }

    public function down(): void
    {
        Schema::connection('tfinance')->dropIfExists('trea_tbl_rfv_unposting_requests');
    }
};
