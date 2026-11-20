<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Finance\JvDvHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class LibrariesCtrl extends Controller
{

    public function getOptions()
    {
        $data = LBBranch::select('company', 'mydb')
            ->where('company', '!=', 'CONSTRUCTION')
            ->distinct('company')
            ->orderBy('company', 'asc')
            ->get();

        return response()->json($data);
    }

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

    // Same PIS source as getEmployees(), without the EmpID<4000 cutoff —
    // Kia/PLMI staff can fall outside that range. Used by the Kia Menu
    // Creator's employee picker.
    public function getKiaEmployees()
    {
        $employees = Employee::selectRaw("
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', LEFT(Mname,1),'.') as wname,
                EmpID,
                Positn
            ")
            ->where('eRem', '=', 'Active')
            ->orderBy('Lname', 'asc')
            ->get();

        foreach ($employees as $emp) {
            $emp->wname = str_replace('ï¿½', 'Ñ', $emp->wname);
        }

        return response()->json($employees);
    }
    public function getVenturesEmployees()
    {
        $employees = Employee::selectRaw("
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', LEFT(Mname,1),'.') as wname,
                EmpID,
                Positn
            ")
            ->where('eRem', '=', 'Active')
            ->orderBy('Lname', 'asc')
            ->get();

        foreach ($employees as $emp) {
            $emp->wname = str_replace('ï¿½', 'Ñ', $emp->wname);
        }

        return response()->json($employees);
    }
    // Single-employee display-name lookup, e.g. to show who is granting access.
    public function getEmployeeById($empid)
    {
        if (!is_numeric($empid)) {
            return response()->json(['EmpID' => $empid, 'wname' => '', 'Positn' => '']);
        }

        $employee = Employee::selectRaw("
                CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ', LEFT(Mname,1),'.') as wname,
                EmpID,
                Positn
            ")
            ->where('EmpID', '=', $empid)
            ->first();

        if (!$employee) {
            return response()->json(['EmpID' => $empid, 'wname' => '', 'Positn' => '']);
        }

        $employee->wname = str_replace('ï¿½', 'Ñ', $employee->wname);

        return response()->json($employee);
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

        return $branch_details ? $branch_details : ['BrLoc' => '', 'BrAddress' => '', 'Company' => ''];
    }

    public function getPayTo()
    {
        $employees = Employee::selectRaw("CONCAT(Fname, ' ', Lname, ' ', Suffix) as PayTo")
            ->where("eRem", "Active")
            ->where('EmpID', '<', 4000)
            ->orderBy("Fname")
            ->orderBy("Lname")
            ->get();

        foreach ($employees as $emp) {
            $emp->PayTo = str_replace('ï¿½', 'Ñ', $emp->PayTo);
        }

        return response()->json($employees);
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


    public function padAMT($amt)
    {
        $BAD = "INVALID AMOUNT:'$amt'";
        $amt = rtrim($amt);

        if (strrpos($amt, ' ') or strrpos($amt, ',')) {
            echo "Invalid amount: '$amt'<br>";
            exit();
        }

        $rm_len = strlen($amt);
        if ($rm_len == 0) {
            return '0.00';
        }

        // Check for invalid characters in $amt
        $dot = 0;
        for ($i = 0; $i < $rm_len; $i++) {
            if (!(strrpos($amt, '-') == 0 or $amt[$i] == '.' or $amt[$i] >= 0 and $amt[$i] <= 9)) {
                return $BAD;
            }
            if ($amt[$i] == '.') {
                $dot++;
            }
        }

        if ($dot > 1) {
            return $BAD;
        }

        // Pad with zeros as necessary: .1 => 0.10 etc..
        $copy = $amt;
        $left = strtok($copy, '.');
        $right = strtok('.');

        // Handle inputs like ".10" and "10."
        if (($pos = strrpos($copy, '.')) and !$pos) {
            if (!$right) {
                $right = $left;
            }
            if (!$left) {
                $left = $right;
            }
        }

        // d( "left + right : $left + $right<br>");
        $lenr = strlen($right);
        $lenl = strlen($left);

        if ($lenr > 2) {
            return $BAD;
        }
        if ($lenl == 0) {
            $left = '0';
        }
        if ($lenr == 0) {
            $right = '00';
        }
        if ($lenr == 1) {
            $right .= '0';
        }
        if ($amt[0] == '.') {
            $amt = '0' . $amt;
        } else {
            $amt = $left . '.' . $right;
        }
        $pos_dot = strrpos($amt, '.');

        // if $amt = 34201.00:
        $dotdd = substr($amt, $pos_dot); // .00 and
        $no_commas = substr($amt, 0, $pos_dot); // 34201
        $with_commas = '';
        $pos = strlen($no_commas);
        $cdigit = 0; // count digit

        if ($pos > 3) {
            while ($pos > 0) {
                $pos--;
                $cdigit++;
                if ($cdigit == 3 and $pos) {
                    $cdigit = 0;
                    $with_commas = ',' . substr($no_commas, $pos, 3) . $with_commas;
                }
            }
            $with_commas = $with_commas . $dotdd;
            if ($cdigit) {
                $with_commas = substr($amt, 0, $cdigit) . $with_commas;
            }
        } else {
            $with_commas = $no_commas . $dotdd;
        }
        return $with_commas;
    }

    // Accepts 3-character length string amount and convert it
    public function words($amount, $order = '', $and = '')
    {
        $word = '';
        $N1 = (array) ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE'];
        $N2 = (array) ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
        $Nt = (array) [
            'TEN',
            'ELEVEN',
            'TWELVE',
            'THIRTEEN',
            'FOURTEEN',
            'FIFTEEN',
            'SIXTEEN',
            'SEVENTEEN',
            'EIGHTEEN',
            'NINETEEN',
        ];

        if (strlen($amount) != 3) {
            $amount = str_pad($amount, 3, '0', STR_PAD_LEFT);
        }
        $a = $amount[0];
        $b = $amount[1];
        $c = $amount[2];

        if ($a != 0) {
            $word .= $N1[$a] . ' HUNDRED';
        }

        if ($and and ($b or $c)) {
            $word .= $word ? ' ' : '';
            $word .= 'AND';
        }

        if ($b > 1) {
            $word .= ($word ? ' ' : '') . $N2[$b];
            $word .= ($word ? ' ' : '') . $N1[$c];
        } elseif ($b == 1) {
            $word .= ($word ? ' ' : '') . $Nt[$c];
        } elseif ($b == 0) {
            if ($c != 0) {
                $word .= ($word ? ' ' : '') . $N1[$c];
            }
        }
        return $word . ($word ? $order : '');
    }

    public function convertToWords($amount)
    {
        $part = '';
        $CENTS = '';

        $POWER = (array) ['', 'THOUSAND', 'MILLION', 'BILLION'];

        // $amount should be the amount, with no commas
        $withcomma = $this->padAMT($amount);

        // $withcomma must look like 3,204.00, padAMT() must ensure this.
        $len = strlen($withcomma);
        assert($len);

        // 999,999,999,999.00 max: BILLION (18)
        // 999,999,999.00 max: MILLION (14)

        if ($len > 18) {
            return $withcomma;
        }

        $c = 0;
        for ($i = 0; $i < $len; $i++) {
            if ($withcomma[$i] == ',' or $withcomma[$i] == '.') {
                $c++;
            }
        }

        $triples_count = $c - 1;
        $comma = strtok($withcomma, '.');
        $cent = strtok('.');
        $triples = strtok($comma, ',');

        while ($triples) {
            $c--;
            if ($c == 0 and $cent == '00' and $len > 5) {
                // len > strlen('23.00')
                $part = $part . $this->words($triples, ' ' . $POWER[$c] . '', 'AND');
            } else {
                $part = $part . $this->words($triples, ' ' . $POWER[$c] . ' ');
            }
            $triples = strtok(',');
        }

        $part = rtrim($part);
        $part = ucwords(strtolower($part));
        if ($CENTS = $this->words($cent)) {
            return $part .= ($part ? ' Pesos and ' : '') . number_format($cent) . '/100';
        } else {
            return $part .= $part ? ' Pesos' : '';
        }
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

        $branchDetails = LBBranch::selectRaw("BusName as RegName, Add1 as Address, CONCAT(wtTin, wtbrcode) AS TIN, Company")
            ->where('BrCode', '=', $brcode)
            ->first();

        if ($brcode == '004') {
            $secondaryDetails = LBBranch::selectRaw("Add1 as Address")
                ->where('BrCode', '=', '001')
                ->first();

            $branchDetails->Address = $secondaryDetails->Address;
        }

        return $branchDetails ?? (object) ['RegName' => '', 'Address' => '', 'TIN' => '', 'zipcode' => '', 'Company' => ''];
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
        return $this->fetchAccounts($brcode);
    }

    public function getJvAccounts(Request $request, $brcode)
    {
        $validated = $request->validate([
            'bookdate' => 'nullable|date',
            'chksharing' => 'sometimes|array|max:500',
            'chksharing.*' => 'required|string|max:100',
        ]);

        $sharingNumbers = array_values(array_unique(array_map('trim', $validated['chksharing'] ?? [])));
        if (!empty($validated['bookdate'])) {
            $period = Carbon::parse($validated['bookdate'])->format('Y-m');
            $sharingNumbers[] = $period . '-04';
            $sharingNumbers[] = $period . '-05';
        }

        return $this->fetchAccounts($brcode, $sharingNumbers);
    }

    private function fetchAccounts($brcode, ?array $sharingNumbers = null)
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
            ->when($sharingNumbers !== null && $branch->company == 'EGMPC', function ($query) use ($brcode, $sharingNumbers) {
                // Check the selected period's 04/05 JVs as well as explicit legacy sharing numbers.
                if ($sharingNumbers !== [] && JvDvHead::where('brcode', $brcode)
                    ->whereIn('jvnumber', $sharingNumbers)->exists()) {
                    $query->whereRaw("LEFT(acctcode, 2) NOT IN ('90')")
                        ->whereRaw("LEFT(acctcode, 4) NOT IN ('1000', '1100')");
                }
            })
            ->when(trim((string) $brcode) === '003', function ($query) {
                // Allow advances to EGMPC MAIN for LIPA only.
                $query->where(function ($query) {
                    $query->where('acctcode', '100 900-01')
                        ->orWhere(function ($query) {
                            $query->where('acctname', 'not like', '% MAIN %')
                                ->where('acctname', 'not like', 'MAIN %')
                                ->where('acctname', 'not like', '% MAIN')
                                ->where('acctname', '<>', 'MAIN');
                        });
                });
            })
            ->when($branch->company === 'EGMPC', function ($query) use ($brcode) {
                // Read branch assignments from the legacy COA, retaining NULL and unmatched accounts.
                $query->whereNotExists(function ($subquery) use ($brcode) {
                    $subquery->selectRaw('1')
                        ->from('lbCoA as legacy_coa')
                        ->whereColumn('legacy_coa.acctcode', 'lb_central_coa.acctcode')
                        ->where('legacy_coa.bookcode', trim((string) $brcode));
                });
            })
            ->distinct()
            ->orderBy('acctname', 'asc')
            ->get();

        return response()->json($accounts, 200);
    }

    public function databaseEquivalentOfCompany($brcode)
    {
        $db_map = [
            '001' => 'TFINANCE',
            '200' => 'BCGT',
            '400' => 'TFINANCE',
            '500' => 'KIA',
            '600' => 'PAWSEG',
            '601' => 'PAWSEG',
            '602' => 'PAWSEG',
            '603' => 'PAWSEG',
            '604' => 'PAWSEG',
            '700' => 'MORTUARY',
            '701' => 'MORTUARY',
            '702' => 'MORTUARY',
            '703' => 'MORTUARY',
            '704' => 'MORTUARY',
            '705' => 'MORTUARY',
            '706' => 'MORTUARY',
            '707' => 'MORTUARY',
            '901' => 'CREMATORY',
            '902' => 'CREMATORY',
            '903' => 'CREMATORY',
            '904' => 'CREMATORY',
            '905' => 'CREMATORY',
            '906' => 'CREMATORY',
            '907' => 'CREMATORY',
            // the rest is IARS_brcode
            '000' => 'IARS_000',
            '002' => 'IARS_002',
            '003' => 'IARS_003',
            '004' => 'IARS_004',
            '005' => 'IARS_005',
            '006' => 'IARS_006',
            '007' => 'IARS_007',
            '008' => 'IARS_008',
            '009' => 'IARS_009',
            '010' => 'IARS_010',
            '011' => 'IARS_011',
            '012' => 'IARS_012',
            '018' => 'IARS',
            '019' => 'IARS_019',
            '020' => 'IARS_020',
            '021' => 'IARS_021',
            '022' => 'IARS_022',
            '023' => 'IARS_023',
        ];

        return $db_map[$brcode] ?? null;
    }
}
