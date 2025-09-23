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
use Illuminate\Support\Facades\DB;
use NumberFormatter;

class LibrariesCtrl extends Controller
{
    public function filterTaxPayers($search)
    {
        $atc_codes = [];

        $query = TaxPayers::select('RegName', 'TIN', 'atc_code');

        $tax_payers = $query->where('RegName', 'like', '%' . $search . '%')
            ->orWhere('TIN', 'like', '%' . $search . '%');

        $tax_payers = $tax_payers->where('Individual', '<=', 1)
            ->where('status', '=', 0)
            ->orderBy('RegName')
            ->orderBy('TIN')
            ->get()
            ->map(function ($item) {
                $item->RegName = trim($item->RegName);
                $item->TIN = trim($item->TIN);
                $item->atc_code = trim($item->atc_code) ?? "";
                $item->custom_value = $item->RegName . "|" . $item->TIN;
                return $item;
            });

        foreach ($tax_payers as &$tp) {

            $atc_details = explode(',', $tp->atc_code);

            //remove empty values in array and then return as array
            $tp->atc_code = array_values(array_filter($atc_details, function ($value) {
                return !is_null($value) && $value !== '';
            }));

            foreach ($atc_details as $code) {

                if (in_array(['atc_code' => $code], $atc_codes)) {
                    continue;
                }

                $atc_codes[] = ['atc_code' => $code];
            }
        }

        return response()->json(['tax_payers' => $tax_payers, 'atc_codes' => $atc_codes]);
    }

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
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', RTRIM(Mname), '|', EmpID, '|', PayCo) as custom_value,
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
            ->where('Company', '!=', 'CONSTRUCTION')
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

    public function getTaxPayers()
    {
        $data = TaxPayers::select('RegName', 'TIN')
            ->where('Individual', '<=', 1)
            ->where('status', '=', 0)
            ->orderBy('RegName', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function fetchBranchDetails($brcode)
    {
        if ($brcode == '002') {
            $brcode = '001';
        } else if ($brcode == '018' || $brcode == '019') {
            $brcode = '004';
        }

        $branchDetails = LBBranch::selectRaw("BusName as RegName, Add1 as Address, CONCAT(wtTin, wtbrcode) AS TIN")
            ->where('BrCode', '=', $brcode)
            ->first();

        if ($brcode == '004') {
            $secondaryDetails = LBBranch::selectRaw("Add1 as Address")
                ->where('BrCode', '=', '001')
                ->first();

            $branchDetails->Address = $secondaryDetails->Address;
        }

        return $branchDetails ?? (object) ['RegName' => '', 'Address' => '', 'TIN' => '', 'zipcode' => ''];
    }

    public function fetchTaxPayerDetails($tin)
    {
        $taxpayerDetails = TaxPayers::selectRaw("CONCAT(LastName,', ',FirstName,', ',MiddleName) as WNAME, RegName, CONCAT(Address1,' ',Address2) as Address, Individual, zipcode")
            ->where('TIN', '=', trim($tin))
            ->where('status', '=', 0)
            ->first();

        if (!empty($taxpayerDetails)) {
            if (intval($taxpayerDetails->Individual) === 1) {
                $taxpayerDetails->RegName = $taxpayerDetails->WNAME;
            } else {
                $registeredName = explode("[", $taxpayerDetails->RegName);
                $taxpayerDetails->RegName = trim($registeredName[0]);
            }
        }

        return $taxpayerDetails ?? (object) ['WNAME' => '', 'RegName' => '', 'Address' => '', 'Individual' => 0, 'zipcode' => ''];
    }

    public function getAccounts($brcode)
    {
        $branch = LBBranch::select('BrLoc', 'company', 'mydb')
            ->where('BrCode', '=', $brcode)
            ->first();

        if (empty($branch)) {
            return response()->json(['message' => 'Branch not found.'], 404);
        }

        $separator = $branch->company == 'KIA' || $branch->company == 'VENTURES' ? ' ' : ' - ';

        $br_split = explode($separator, $branch->BrLoc);
        $br_main = isset($br_split[1]) && ($branch->company != 'KIA') ? str_replace('.', '', trim($br_split[1])) : (($branch->company == 'KIA') ? str_replace('.', '', trim($br_split[0])) : '');

        $additional_queries = [
            'CONSTRUCTION' => "",
            'CREMATORY' => "acctname not like '%ECC - $br_main%' and acctname not like '%ECC $br_main%' and acctname not like '%CREMATORY - $br_main%' and acctname not like '%CREMATORY $br_main%'",
            'EGMPC' => "acctname not like '%EG - $br_main%' and acctname not like '%EGMPC - $br_main%' and acctname not like '%EGMPC $br_main%' and acctname not like '%EG $br_main%' and acctname not like '%ETERNAL GARDENS - $br_main%' and acctname not like '%ETERNAL GARDENS $br_main%'",
            'GARDEN PAWS' => "acctname not like '%Eternal Paw - $br_main%' and acctname not like '%Eternal Paw $br_main%'  and acctname not like '%GARDEN PAWS CORPORATION - $br_main%'  and acctname not like '%GARDEN PAWS CORPORATION $br_main%' and acctname not like '%PAW - $br_main%' and acctname not like '%PAW $br_main%'",
            'GARDEN SPRINGS' => "acctname not like '%Garden Springs - $br_main%' and acctname not like '%Garden Springs $br_main%' and acctname not like '%Springs - $br_main%' and acctname not like '%Springs $br_main%'",
            'KIA' => "acctname not like '%$br_main%'",
            'MORTUARY' => "acctname not like '%ECMC - $br_main%' and acctname not like '%ECMC $br_main%' and acctname not like '%MORTUARY - $br_main%' and acctname not like '%ECMC $br_main%' and acctname not like '%CHAPELS - $br_main%' and acctname not like '%CHAPELS $br_main%'",
            'VENTURES' => "acctname not like '%$br_main%'",
        ];

        $accounts = CentralCOA::select('acctcode', 'acctname', DB::raw("acctcode + ' - ' + acctname as custom_value"))
            ->where('eg_group', '=', $branch->company == 'EGMPC' ? 'GARDENS' : $branch->company)
            ->where(function ($query) use ($additional_queries, $branch) {
                if (isset($additional_queries[$branch->company])) {
                    $query->whereRaw($additional_queries[$branch->company]);
                }
            })
            ->orderBy('acctname', 'asc')
            ->get();

        return response()->json($accounts, 200);
    }
}
