<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MODULE_NAME = 'JV Unpost/Delete Requests';

    public function up(): void
    {
        $exists = DB::connection('tfinance')
            ->table('trea_lib_modules')
            ->where('module_name', self::MODULE_NAME)
            ->exists();

        if (!$exists) {
            DB::connection('tfinance')
                ->table('trea_lib_modules')
                ->insert(['module_name' => self::MODULE_NAME]);
        }
    }

    public function down(): void
    {
        DB::connection('tfinance')
            ->table('trea_lib_modules')
            ->where('module_name', self::MODULE_NAME)
            ->delete();
    }
};


