<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('tfinance')->table('trea_approver_branches', function (Blueprint $table) {
            // Existing profiles originated in RFV; JV requires explicit assignment.
            $table->string('module', 10)->default('rfv');
            $table->dropUnique('rfv_approver_branch_unique');
            $table->unique(['module', 'employee_id', 'brcode'], 'module_approver_branch_unique');
        });
    }

    public function down(): void
    {
        if (DB::connection('tfinance')->table('trea_approver_branches')->where('module', '<>', 'rfv')->exists()) {
            throw new RuntimeException('Remove module-specific assignments before rolling back to RFV-only profiles.');
        }
        Schema::connection('tfinance')->table('trea_approver_branches', function (Blueprint $table) {
            $table->dropUnique('module_approver_branch_unique');
            $table->dropColumn('module');
            $table->unique(['employee_id', 'brcode'], 'rfv_approver_branch_unique');
        });
    }
};
