<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $db = DB::connection('tfinance');
        $db->transaction(function () use ($db) {
            $db->table('menu_child')->where('parent_code', '001')->where('child_code', '001-05')
                ->update(['child_name' => 'Approver Profiling']);
            $existing = $db->table('menu_child')->where('child_code', '001-06')->first();
            if ($existing && ($existing->parent_code !== '001' || $existing->child_name !== 'Module Approvers')) {
                throw new RuntimeException('Menu code 001-06 is already in use.');
            }
            $db->table('menu_child')->updateOrInsert(
                ['parent_code' => '001', 'child_code' => '001-06'],
                ['child_name' => 'Module Approvers']
            );
        });
    }

    public function down(): void
    {
        $db = DB::connection('tfinance');
        $db->table('menu_child')->where('parent_code', '001')->where('child_code', '001-06')
            ->where('child_name', 'Module Approvers')->delete();
        $db->table('menu_child')->where('parent_code', '001')->where('child_code', '001-05')
            ->where('child_name', 'Approver Profiling')->update(['child_name' => 'Approvers']);
    }
};
