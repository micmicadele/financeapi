<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use NumberFormatter;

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
                EmpID,
                Positn,
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', RTRIM(Mname), '|', EmpID) as custom_value,
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', RTRIM(Mname)) as complete_name
            ")
            ->where('eRem', '=', 'Active')
            ->where('EmpID', '<', 4000)
            ->orderBy('Lname', 'asc')
            ->get();

        foreach ($employees as $emp) {
            $emp->wname = str_replace('ï¿½', 'Ñ', $emp->wname);
        }

        return response()->json($employees);
    }

    public function getAllBranch()
    {
        $util = new UtilitiesController;
        $branches = LBBranch::select('BrLoc', 'BranchID', 'BrCode', 'Company')
            ->get();
        return $util->resultChecker($branches);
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
    public function convertToWords($number)
    {
        $formatter = new NumberFormatter('en', NumberFormatter::SPELLOUT);
        $words = $formatter->format($number);

        $words = strtolower($words);
        $parts = explode(' ', $words);

        if (count($parts) > 2) {
            array_splice($parts, -1, 0, 'and');
        }

        $final = ucwords(implode(' ', $parts));

        return $final;
    }

    public function getEmployeeBranch($needle)
    {
        $initial_query = LBBranch::selectRaw("BrCode, BrLoc, Company")->join("temployee", "lbbranch.BrLoc", "=", "temployee.Division");
        $branch = gettype($needle) == "number" ? (clone $initial_query)->find(intval($needle)) : (clone $initial_query)->where("Wname", $needle)->first();
        return response()->json($branch);
    }

    public function getCOA()
    {
        $coa = LBCoa::orderBy('acctcode')
            ->orderBy('acctname')
            ->get();
        return response()->json($coa);
    }
    public function getQuarterRange($date): object
    {
        $carbon = Carbon::parse($date);

        // Quarter start month (1, 4, 7, 10)
        $quarterStartMonth = match (true) {
            $carbon->month <= 3 => 1,
            $carbon->month <= 6 => 4,
            $carbon->month <= 9 => 7,
            default => 10,
        };

        // Start of quarter
        $dateFromCarbon = Carbon::create($carbon->year, $quarterStartMonth, 1)->startOfDay();

        // End of quarter = +2 months, last day
        $dateToCarbon = (clone $dateFromCarbon)->addMonths(2)->endOfMonth();

        $date_from = (object) [
            'year' => $dateFromCarbon->format('Y'),
            'month' => $dateFromCarbon->format('m'),
            'day' => $dateFromCarbon->format('d'),
        ];

        $date_to = (object) [
            'year' => $dateToCarbon->format('Y'),
            'month' => $dateToCarbon->format('m'),
            'day' => $dateToCarbon->format('d'),
        ];

        return (object) [
            'date_from' => $date_from,
            'date_to' => $date_to,
            'quarter' => $carbon->quarter,
        ];
    }
}
