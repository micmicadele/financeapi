<?php

namespace Database\Seeders;

use App\Models\Libraries\Finance\HoAcct;
use App\Models\UserAccess;
use App\Models\Users;
use Illuminate\Database\Seeder;

class KiaMenuAccessSeeder extends Seeder
{
    /**
     * Seed KIA (PLMI) menu access for finance_user_access_menu.
     */
    public function run(): void
    {
        // Seed the finance_users profile for EmpId 1462
        Users::updateOrCreate(
            ['EmpId' => 1462],
            [
                'first_name'  => 'Kerby',
                'middle_name' => null,
                'last_name'   => 'Marcelino',
                'suffix'      => null,
                'role'        => 'finance',
                'status'      => 1,
                'brcode'      => '500',
            ]
        );

        // Seed tHoAcct branch access for EmpId 1462 (required by getAccountantAccess)
        // brcode must match lbBranch.BrCode for "KIA - Batangas"
        $kia_brcode = '500'; // TODO: confirm actual BrCode from lbBranch where BrLoc = 'KIA - Batangas'
        $existingHoAcct = HoAcct::where('empid', 1462)
            ->where('brcode', $kia_brcode)
            ->where('program', 'finance')
            ->first();

        if (!$existingHoAcct) {
            HoAcct::create([
                'empid'   => 1462,
                'brcode'  => $kia_brcode,
                'brname'  => 'KIA - Batangas',
                'remarks' => now()->toDateTimeString(),
                'program' => 'finance',
            ]);
        }

        // Seed PLMI (KIA) menu access for EmpId 1462
        UserAccess::updateOrCreate(
            [
                'emp_id'  => 1462,
                'program' => 'finance',
                'company' => 'PLMI',
            ],
            [
                'menu_id'      => '000-01,700-01,700-02,700-03,700-04',
                'brcodes'      => '500',
                'access_level' => null,
                'modified_by'  => 'seeder',
            ]
        );
    }
}
