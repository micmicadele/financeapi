<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('tfinance')->rename('trea_rfv_approver_branches', 'trea_approver_branches');
    }

    public function down(): void
    {
        Schema::connection('tfinance')->rename('trea_approver_branches', 'trea_rfv_approver_branches');
    }
};
