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

        $data = [
            [
                'EmpId' => 28,
                'child_code' => '002-01',
            ],
            [
                'EmpId' => 28,
                'child_code' => '001-01',
            ],
            [
                'EmpId' => 28,
                'child_code' => '000-01',
            ],

            [
                'EmpId' => 1348,
                'child_code' => '000-01',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '001-01',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '002-01',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-03',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-04',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-05',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-06',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-07',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-08',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '100-00',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '000-00',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '102-02',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '102-03',
            ],

            [
                'EmpId' => 1348,
                'child_code' => '102-04',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '102-06',
            ],
            [
                'EmpId' => 1348,
                'child_code' => '102-08',
            ],
            1,
        ];

        // Insert data into MenuUser table
        foreach ($data as $row) {
            MenuUser::create($row);
        }

    }
}
