<?php

namespace Database\Seeders;

use App\Models\MenuChild;
use Illuminate\Database\Seeder;

class MenuChildSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        MenuChild::create([
            'parent_code' => '000',
            'child_name' => 'Dashboard',
            'child_code' => '000-01',
        ]);

        MenuChild::create([
            'parent_code' => '001',
            'child_name' => 'Bank Profiling',
            'child_code' => '001-01',
        ]);

        MenuChild::create([
            'parent_code' => '002',
            'child_name' => 'Branch Deposit',
            'child_code' => '002-01',
        ]);

    }
}