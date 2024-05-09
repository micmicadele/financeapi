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
        $data = [
            [
                'parent_code' => '000',
                'child_name' => 'Dashboard',
                'child_code' => '000-01',
            ],
            [
                'parent_code' => '001',
                'child_name' => 'Bank Profiling',
                'child_code' => '001-01',
            ],
            [
                'parent_code' => '002',
                'child_name' => 'Branch Deposit',
                'child_code' => '002-01',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Summary CRJ',
                'child_code' => '100-01',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Summary SJ',
                'child_code' => '100-02',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Forwarded Balance',
                'child_code' => '100-03',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Outstanding Balance',
                'child_code' => '100-04',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Working Paper',
                'child_code' => '100-05',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Cash Receipts Journal',
                'child_code' => '100-06',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Sales Journal',
                'child_code' => '100-07',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Contract Receivable Monitoring',
                'child_code' => '100-08',
            ],
            [
                'parent_code' => '100',
                'child_name' => 'Dashboard',
                'child_code' => '100-00',
            ],
            [
                'parent_code' => '000',
                'child_name' => 'Settings',
                'child_code' => '000-00',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Collection Forecast',
                'child_code' => '102-01',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'UGP Analysis',
                'child_code' => '102-02',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Trial Balance',
                'child_code' => '102-03',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Statement of Income',
                'child_code' => '102-04',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'State of Financial Position',
                'child_code' => '102-05',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'General Ledger Transaction',
                'child_code' => '102-06',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Annual General Ledger',
                'child_code' => '102-07',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Statement of Cash Flow',
                'child_code' => '102-08',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Schedule of Advances',
                'child_code' => '102-09',
            ],
            [
                'parent_code' => '102',
                'child_name' => 'Schedule of Advances',
                'child_code' => '102-10',
            ],
        ];

        foreach ($data as $item) {
            MenuChild::create($item);
        }
    }
}
