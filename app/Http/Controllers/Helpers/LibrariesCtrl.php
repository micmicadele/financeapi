<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\UsersController;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class LibrariesCtrl extends Controller
{

    public function getBranches()
    {
        $branches = LBBranch::selectRaw('
        RTRIM(BrCode) as branch_code,
        RTRIM(BrLoc) as branch_location
        ')
            ->whereIn('company', ['EGMPC'])
            ->get();

        return response()->json($branches);
    }

    public function getBranchAccess(string $EmpID)
    {
        $userCtrl = new UsersController();

        $branch_access = $userCtrl->getAccountantAccess($EmpID)->getData();

        $branches = LBBranch::selectRaw('
        RTRIM(BrCode) as branch_code,
        RTRIM(BrLoc) as branch_location
        ')
            ->whereIn('company', ['EGMPC'])
            ->whereIn('BrCode', $branch_access)
            ->get();

        return response()->json($branches);
    }

    public function getEmployees()
    {
        $employees = Employee::selectRaw("
        CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', LEFT(Mname,1),'.') as wname,
        EmpID
        ")
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000)
            ->orderBy('Lname', 'asc')
            ->get();

        return response()->json($employees);
    }

    public function getBranchDetails(string $br_code)
    {
        $branch_details = LBBranch::find($br_code);

        return $branch_details;
    }

    public function getAccountDetails(string $account_code)
    {
        $account_details = LBCoa::find($account_code);

        return response()->json($account_details);
    }

    public function getEmployee($empid)
    {
        $employee = Employee::selectRaw("RTRIM(FName) + ' ' + SUBSTRING(Mname, 1, 1) + '. ' + RTRIM(LName) + ' ' + RTRIM(Suffix) AS cName, Positn")
            ->where('empid', $empid)->first();

        return response()->json($employee);
    }
}
