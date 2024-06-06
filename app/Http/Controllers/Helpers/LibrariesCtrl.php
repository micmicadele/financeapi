<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class LibrariesCtrl extends Controller
{
    public function getBranchDetails(string $br_code)
    {

        $branch_details = LBBranch::find($br_code);

        return $branch_details;
    }

    public function getAccountDetails(string $account_code)
    {
        $account_details = LBCoa::find($account_code);

        return $account_details;
    }

    public function getEmployee($empid)
    {
        $employee = Employee::selectRaw("RTRIM(FName) + ' ' + SUBSTRING(Mname, 1, 1) + '. ' + RTRIM(LName) + ' ' + RTRIM(Suffix) AS cName, Positn")
            ->where('empid', $empid)->first();

        return $employee;
    }
}
