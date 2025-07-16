<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\UsersController;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class LibrariesCtrl extends Controller
{

    public function getBranchAccess(string $EmpID, $company)
    {
        $userCtrl = new UsersController();

        $branch_access = $userCtrl->getAccountantAccess($EmpID, $company)->getData();

        return response()->json($branch_access);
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

        return $branch_details ? $branch_details : ['BrLoc' => '', 'BrAddress' => ''];
    }

    public function getAccountDetails(string $account_code)
    {
        $account_details = LBCoa::find($account_code);

        return response()->json($account_details ? $account_details : (object) ['acctname' => '', 'acctcode' => '']);
    }

    public function getCOAList($company)
    {
        $accounts = CentralCOA::where('company', '=', $company)
            ->orderBy('acctcode', 'asc')
            ->get();

        return response()->json($accounts);
    }

    public function getEmployee($empid)
    {
        $emp_details = Employee::selectRaw("RTRIM(FName) + ' ' + SUBSTRING(Mname, 1, 1) + '. ' + RTRIM(LName) + ' ' + RTRIM(Suffix) AS cName, RTRIM(Positn) as Positn")
            ->where('empid', $empid)
            ->first();

        return response()->json($emp_details ? $emp_details : ['cName' => '', 'Positn' => '']);
    }
}
