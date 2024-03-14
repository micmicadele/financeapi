<?php

namespace Database\Seeders;

use App\Models\MenuUser;
use Illuminate\Database\Seeder;

class MenuUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        MenuUser::create([
            'EmpId' => 1348,
            'child_code' => '000-01',
        ]);

        MenuUser::create([
            'EmpId' => 1348,
            'child_code' => '001-01',
        ]);
        MenuUser::create([
            'EmpId' => 1348,
            'child_code' => '002-01',
        ]);

        MenuUser::create([
            'EmpId' => 28,
            'child_code' => '000-01',
        ]);

        MenuUser::create([
            'EmpId' => 28,
            'child_code' => '001-01',
        ]);
        MenuUser::create([
            'EmpId' => 28,
            'child_code' => '002-01',
        ]);
    }
}
