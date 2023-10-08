<?php

namespace Database\Seeders;

use App\Models\MenuParent;
use Illuminate\Database\Seeder;

class MenuParentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        MenuParent::create([
            'parent_code' => '000',
            'parent_name' => 'Dashboard',
        ]);

        MenuParent::create([
            'parent_code' => '001',
            'parent_name' => 'Library',
        ]);

        MenuParent::create([
            'parent_code' => '002',
            'parent_name' => 'Transactions',
        ]);
    }
}