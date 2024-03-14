<?php

namespace Database\Seeders;

use App\Models\Users;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        Users::create([
            'EmpId' => '1348',
            'first_name' => 'Marvs',
            'middle_name' => '',
            'last_name' => 'Andres',
            'suffix' => '',
            'role' => 'admin',
            'status' => '1', //active
            'brcode' => '001',
        ]);

        Users::create([
            'EmpId' => '28',
            'first_name' => 'Alma',
            'middle_name' => 'Cubacub ',
            'last_name' => 'Cipres',
            'suffix' => '',
            'role' => 'admin',
            'status' => '1', //active
            'brcode' => '001',
        ]);
    }
}
