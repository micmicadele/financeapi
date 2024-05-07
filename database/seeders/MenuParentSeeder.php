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
        $data = [
            [
                'parent_code' => '000',
                'parent_name' => 'Dashboard',
                'system_name' => 'treasury',
            ],
            [
                'parent_code' => '001',
                'parent_name' => 'Library',
                'system_name' => 'treasury',
            ],
            [
                'parent_code' => '002',
                'parent_name' => 'Transactions',
                'system_name' => 'treasury',
            ],
            [
                'parent_code' => '100',
                'parent_name' => 'Advances To OE',
                'system_name' => 'finance',
            ],
            [
                'parent_code' => '101',
                'parent_name' => 'CRJ JS CRM',
                'system_name' => 'finance',
            ],

            [
                'parent_code' => '102',
                'parent_name' => 'Print',
                'system_name' => 'finance',
            ],
        ];

        foreach ($data as $item) {
            MenuParent::create($item);
        }
    }
}
