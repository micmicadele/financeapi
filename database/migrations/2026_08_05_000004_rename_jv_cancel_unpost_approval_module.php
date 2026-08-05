<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::connection('tfinance')
            ->table('trea_lib_modules')
            ->whereIn('module_name', [
                'JV Cancel/Unpost/Delete Requests',
                'JV Unpost/Cancel/Delete Requests',
                'JV Unpost/Cancel Requests',
            ])
            ->update(['module_name' => 'JV Unpost/Delete Requests']);
    }

    public function down(): void
    {
        DB::connection('tfinance')
            ->table('trea_lib_modules')
            ->where('module_name', 'JV Unpost/Delete Requests')
            ->update(['module_name' => 'JV Unpost/Delete Requests']);
    }
};
