<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;

use App\Models\Treasury\IAPSUser;
use App\Models\Treasury\LBCashAccounts;
use App\Models\Treasury\PCVHead;
use App\Models\Treasury\PCVRRF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVHelperCtrl extends Controller
{
    public function getSignatories($BrCode, $pcvNumber = null)
    {
        $signatories = [
            'preparedBy' => ['name' => '', 'position' => ''],
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $query = PCVHead::select('preparedby', 'checkedby', 'auditedby', 'approvedby')
            ->where('brcode', $BrCode);

        if ($pcvNumber) {
            $query->where('pcvnum', $pcvNumber);
        }

        $data = $query->orderBy('pcvdate', 'desc')
            ->first();

        $data->preparedby = str_replace('ï¿½', 'Ñ', $data->preparedby);
        $data->checkedby = str_replace('ï¿½', 'Ñ', $data->checkedby);
        $data->auditedby = str_replace('ï¿½', 'Ñ', $data->auditedby);
        $data->approvedby = str_replace('ï¿½', 'Ñ', $data->approvedby);

        if (!empty($data)) {

            $prepared = explode('|', $data->preparedby);
            $checked = explode('|', $data->checkedby);
            $audited = explode('|', $data->auditedby);
            $approved = explode('|', $data->approvedby);

            $new_data = [
                'prepared' => [
                    'name' => $prepared[0],
                    'position' => $prepared[1]
                ],
                'checked' => [
                    'name' => $checked[0],
                    'position' => $checked[1]
                ],
                'approved' => [
                    'name' => $approved[0],
                    'position' => $approved[1]
                ],
            ];

            foreach ($new_data as $key => &$data) {
                $data['wname'] = $this->getEmployeeName((string) $data['name'])->empname;
            }

            $signatories['preparedBy']['name'] = $new_data['prepared']['wname'];
            $signatories['preparedBy']['position'] = isset($prepared[1]) ? $prepared[1] : '';

            $signatories['checkedBy']['name'] = $new_data['checked']['wname'];
            $signatories['checkedBy']['position'] = isset($checked[1]) ? $checked[1] : '';

            $signatories['approvedBy']['name'] = $new_data['approved']['wname'];
            $signatories['approvedBy']['position'] = isset($approved[1]) ? $approved[1] : '';
        }

        return $signatories;
    }

    public function getRRFSignatories($BrCode, $empid)
    {
        $signatories = [
            'preparedBy' => ['name' => '', 'position' => '', 'empid' => ''],
            'checkedBy' => ['name' => '', 'position' => '', 'empid' => ''],
            'notedBy' => ['name' => '', 'position' => '', 'empid' => ''],
        ];

        $getUserDetails = Employee::select('lbBranch.BrCode')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', 'tEmployee.Division')
            ->where('tEmployee.EmpID', '=', $empid)
            ->first();

        $BrCode = !empty($getUserDetails) ? $getUserDetails->BrCode : $BrCode;

        $tpcvrrf = DB::connection('tfinance')
            ->table('TFINANCE.dbo.tpcvrrf')
            ->where('brcode', $BrCode);

        if ($empid == "354" || $empid == "1222") {
            $tpcvrrf = $tpcvrrf->where('remarks', 'HO');
        }

        $data = $tpcvrrf->orderBy('UniqueID', 'DESC')
            ->first();

        $preparedby = $data ? trim($data->preparedby ?? '') : '';
        $checkedby = $data ? trim($data->checkedby ?? '') : '';
        $notedby = $data ? trim($data->notedby ?? '') : '';

        if (!empty($preparedby) || !empty($checkedby) || !empty($notedby)) {
            // Each signatory may be in the format "empid|position" or just a name
            $preparedArr = explode('|', str_replace('ï¿½', 'Ñ', $preparedby));
            $checkedArr = explode('|', str_replace('ï¿½', 'Ñ', $checkedby));
            $notedArr = explode('|', str_replace('ï¿½', 'Ñ', $notedby));

            // Prepared By
            $preparedName = trim($preparedArr[0] ?? '');
            $preparedPos = trim($preparedArr[1] ?? '');
            $preparedEmp = $this->getEmployeeName($preparedName);
            $signatories['preparedBy']['name'] = $preparedEmp->empname ?? $preparedName;
            $signatories['preparedBy']['position'] = $preparedPos ? $preparedPos : ($preparedEmp->positn ?? '');
            $signatories['preparedBy']['empid'] = $preparedEmp->empid ?? '';

            // Checked By
            $checkedName = trim($checkedArr[0] ?? '');
            $checkedPos = trim($checkedArr[1] ?? '');
            $checkedEmp = $this->getEmployeeName($checkedName);
            $signatories['checkedBy']['name'] = $checkedEmp->empname ?? $checkedName;
            $signatories['checkedBy']['position'] = $checkedPos ?  $checkedPos : ($checkedEmp->positn ?? '');
            $signatories['checkedBy']['empid'] = $checkedEmp->empid ?? '';

            // Noted By
            $notedName = trim($notedArr[0] ?? '');
            $notedPos = trim($notedArr[1] ?? '');
            $notedEmp = $this->getEmployeeName($notedName);
            $signatories['notedBy']['name'] = $notedEmp->empname ?? $notedName;
            $signatories['notedBy']['position'] = $notedPos ? $notedPos : ($notedEmp->positn ?? '');
            $signatories['notedBy']['empid'] = $notedEmp->empid ?? '';
        }

        return $signatories;
    }

    // Prefill for the pre-post signatories dialog (Prepared / Checked / Noted by).
    // Returns the current default so the dialog opens pre-filled and editable.
    public function getRrfSignatory($brcode, $empid)
    {
        return response()->json($this->getRRFSignatories($brcode, $empid));
    }

    // Normalize a signatories payload from the pre-post dialog into the nested
    // preparedBy/checkedBy/notedBy shape. When an empid is supplied the canonical name and
    // position are resolved from the employee record so stored/printed names match the format
    // produced everywhere else in the system.
    public function resolveRrfSignatories(array $reqSig): array
    {
        $roles = ['preparedBy', 'checkedBy', 'notedBy'];
        $out = [];

        foreach ($roles as $role) {
            $empid = trim($reqSig[$role]['empid'] ?? '');
            $name  = trim($reqSig[$role]['name'] ?? '');
            $pos   = trim($reqSig[$role]['position'] ?? '');

            if ($empid !== '') {
                $emp = $this->getEmployeeName($empid);
                $name = $emp->empname ?? $name;
                $pos  = $pos !== '' ? $pos : ($emp->positn ?? '');
            }

            $out[$role] = ['name' => $name, 'position' => $pos, 'empid' => $empid];
        }

        return $out;
    }

    public function getPCVNumber($BrCode)
    {
        // get pcv latest number
        $max = PCVHead::where('brcode', $BrCode)
            ->max('pcvnum');

        if ($max)
            $max++;
        else
            $max = 1;
        return $max;
    }

    public function getCashAccounts()
    {
        $cashAccounts = LBCashAccounts::select('acctcode', 'company')->get();
        return response()->json($cashAccounts);
    }

    public function getEmployees()
    {
        $emp_details = Employee::selectRaw("
                CONCAT(RTRIM(lname), ' ', ISNULL(suffix, ''), ', ', RTRIM(fname), ' ', LEFT(mname, 1)) as cname,
                empid,
                positn
            ")
            ->where('erem', 'active')
            ->orderBy('cname')
            ->get();

        return $emp_details;
    }

    public function filterTaxPayers($filter, $search)
    {
        $atc_codes = [];
        $tax_payers = TaxPayers::select('RegName', 'TIN', 'atc_code');

        if ($filter != 'tin') {
            $tax_payers = $tax_payers->where('RegName', 'LIKE', '%' . $search . '%')
                ->orderBy('RegName');
        } else {
            $tax_payers = $tax_payers->where('TIN', 'LIKE', '%' . $search . '%')
                ->orderBy('TIN');
        }

        $tax_payers = $tax_payers->where('Individual', '<=', 1)
            ->where('status', '=', 0)
            ->get()
            ->map(function ($item) {
                $item->RegName = trim($item->RegName);
                $item->TIN = trim($item->TIN);
                $item->atc_code = trim($item->atc_code) ?? "";
                $item->custom_value = $item->RegName . "|" . $item->TIN;
                return $item;
            });

        foreach ($tax_payers as $tp) {
            $atc_details = explode(',', $tp->atc_code);

            foreach ($atc_details as $code) {
                $atc_codes[] = ['atc_code' => $code];
            }
        }

        return ['tax_payers' => $tax_payers, 'atc_codes' => $atc_codes];
    }

    public function getPreviousSignatory($BrCode)
    {
        $pcv_sign = PCVHead::where('brcode', $BrCode)
            ->orderBy('pcvnum', 'DESC')
            ->orderBy('pcvdate', 'DESC')
            ->first();

        if (empty($pcv_sign)) {
            $data = [
                'preparedby' => '',
                'checkedby' => '',
                'auditedby' => '',
                'approvedby' => '',
                'preparedpos' => '',
                'checkedpos' => '',
                'auditedpos' => '',
                'approvedpos' => '',
            ];

            return response()->json($data);
        }

        $sign1 = explode("|", trim($pcv_sign->preparedby));
        $sign2 = explode("|", trim($pcv_sign->checkedby));
        $sign3 = explode("|", trim($pcv_sign->auditedby));
        $sign4 = explode("|", trim($pcv_sign->approvedby));

        $sign1[0] = str_replace('ï¿½', 'Ñ', $sign1[0]);
        $sign2[0] = str_replace('ï¿½', 'Ñ', $sign2[0]);
        $sign3[0] = str_replace('ï¿½', 'Ñ', $sign3[0]);
        $sign4[0] = str_replace('ï¿½', 'Ñ', $sign4[0]);

        $new_sign = (array) [
            'preparedby' => $sign1[0],
            'checkedby' => $sign2[0],
            'auditedby' => $sign3[0],
            'approvedby' => $sign4[0],
            'preparedpos' => $sign1[1],
            'checkedpos' => $sign2[1],
            'auditedpos' => $sign3[1],
            'approvedpos' => $sign4[1],
        ];

        return response()->json($new_sign);
    }

    public function getOtherDBCOA($BrCode)
    {
        try {
            $branch_details = LBBranch::select('company', 'mydb')
                ->where('BrCode', $BrCode)
                ->first();

            $coa = DB::connection('tfinance')->table("$branch_details->mydb.dbo.lbCoA")
                ->selectRaw("acctcode, acctname, CONCAT(acctcode, ' | ', acctname) as custom_value")
                ->orderBy('acctcode')
                ->orderBy('acctname')
                ->get();

            return response()->json($coa);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error:' . $e->getMessage()], 500);
        }
    }

    public function getHOCOA()
    {
        $coa = LBCoa::selectRaw(
            "acctcode, acctname, CONCAT(acctcode, ' | ', acctname) as custom_value"
        )
            ->where('status', 1)
            ->orderBy('acctcode')
            ->orderBy('acctname')
            ->get();

        return response()->json($coa);
    }

    public function getBranchDetails(?string $br_code)
    {
        if (!$br_code) {
            return (object) ['Company' => '', 'BrLoc' => '', 'BrCode' => '', 'mydb' => 'TFINANCE'];
        }

        return LBBranch::find($br_code);
    }

    public function getRRFDetails($brcode, $temp_rrfnumber, &$signatories)
    {
        $rrf_details = PCVRRF::where('rrfnumber', $temp_rrfnumber)
            ->where('brcode', $brcode)
            ->orderBy('UniqueID', 'desc')
            ->first();

        $signatories['sign1'] = str_replace('ï¿½', 'Ñ', $rrf_details->preparedby ?? "");
        $signatories['sign2'] = str_replace('ï¿½', 'Ñ', $rrf_details->checkedby ?? "");
        $signatories['sign3'] = str_replace('ï¿½', 'Ñ', $rrf_details->notedby ?? "");
    }

    public function identifyCodeByCompany($company, &$vpcode = null, &$rfvcode = null)
    {
        // default
        $rfvcode = "100 100-02-54";
        $vpcode = "200 100";

        if ($company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
        }
    }

    public function getInitial($word)
    {
        if (empty($word)) {
            return '';
        }

        $word = trim($word);
        // Only get the first character, uppercase, and add a dot if not empty
        $initial = strtoupper(mb_substr($word, 0, 1));
        return $initial ? $initial . '.' : '';
    }

    public function getAcctcodes($brcode, $tmprrfnumber, $type, $mydb, $company = null)
    {
        $accQuery = PCVHead::select('tpcvbody.acctcode')
            ->leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
            // ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $tmprrfnumber);

        if ($type == 1) {
            $accQuery->whereNotIn('tpcvbody.acctcode', function ($query) use ($company) {
                $query->select('acctcode')
                    ->from('TFINANCE.dbo.lbcashaccts')
                    ->where(function ($w) use ($company) {
                        $w->whereNull('company')->orWhere('company', $company);
                    });
            });
        } else {
            $accQuery->whereNotIn('tpcvbody.acctcode', function ($query) use ($mydb, $brcode) {
                $query->select('acctcode')
                    ->from("$mydb.dbo.tCashAccts")
                    ->where('brcode', $brcode);
            });
        }

        $acctcodes = $accQuery->distinct()
            ->get();

        return $acctcodes;
    }

    public function getRate($atc, $tin)
    {
        //pad 0's to make it 13 digits
        $tin = str_pad((int) $tin, 13, '0', STR_PAD_LEFT);

        $rate_details = DB::connection('tfinance')->table('TFINANCE.dbo.reg_atcs')
            ->where('atc_code', $atc)
            ->first();

        if (!$rate_details) {
            return response()->json(['message' => 'Not a valid atc code'], 400);
        }

        $rate = $rate_details->rate;

        $taxpayer_detail = TaxPayers::select('RegName', 'atc_code')
            ->where('TIN', $tin)
            ->first();

        if (!$taxpayer_detail) {
            return response()->json(['message' => "Taxpayer not found"], 404);
        }

        $existing_codes = $taxpayer_detail->atc_code;
        $new_atccode = '';

        if ($existing_codes && strpos($existing_codes, $atc) !== false) {
            return response()->json(round(floatval($rate), 2), 200);
        }

        if ($existing_codes) {
            $new_atccode = $existing_codes . ',' . $atc;
        } else {
            $new_atccode = $atc;
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            $taxpayer_detail->atc_code = $new_atccode;
            $taxpayer_detail->save();

            DB::connection('tfinance')->commit();

            return response()->json(['message' => "ATC code updated successfully. Rate: $rate"], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function getATC($tin)
    {
        $atc_details = TaxPayers::select('RegName', 'atc_code')
            ->where('TIN', $tin)
            ->first();

        $atc_codes = [];

        if ($atc_details && !empty($atc_details->atc_code)) {
            $codes = explode(',', $atc_details->atc_code);
            foreach ($codes as $code) {
                $atc_codes[] = ['atc_code' => trim($code)];
            }
        }

        return $atc_codes;
    }

    public function getIAPSBranches($empid)
    {
        $branches = IAPSUser::selectRaw('RTRIM(brcode) as brcode, RTRIM(brloc) as brloc')
            ->where('brcode', '<>', '001')
            ->where('empid', $empid)
            ->orderBy('brloc')
            ->orderBy('company')
            ->get();

        return $branches;
    }


    public function getCOAList($BrCode)
    {
        $branchDetails = LBBranch::select('Company')
            ->where('BrCode', trim($BrCode))
            ->first();

        if (empty($branchDetails)) {
            return response()->json([]);
        }

        $data = CentralCOA::selectRaw("RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname")
            ->where('eg_group', '=', trim($branchDetails->Company) == 'EGMPC' ? 'GARDENS' : trim($branchDetails->Company))
            ->orderBy('acctcode', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getNextSeries($brcode)
    {
        $max = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max))
            $rrfnumber = 1;
        else
            $rrfnumber = intval($max) + 1;

        return $rrfnumber;
    }

    public function getPCVBodyTotal($type, $brcode, $id, $acctcode, $acctname, &$sumbody, &$totaldebit = 0, &$totalcredit = 0)
    {
        $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
            ->where('tpcvhead.brcode', $brcode)
            ->where('acctcode', $acctcode);

        if ($type == 'pcv') {
            $totals = $totals->whereIn('tpcvhead.pcvnum', $id);
        } else {
            $totals = $totals->where('tpcvhead.rrfnum', $id);
        }

        $totals = $totals->first();

        $debit = isset($totals->sumdebit) ? round(floatval($totals->sumdebit), 2) : 0;
        $credit = isset($totals->sumcredit) ? round(floatval($totals->sumcredit), 2) : 0;

        $cdebit = $debit == 0 ? 0 : floatval($debit);
        $ccredit = $credit == 0 ? 0 : floatval($credit);

        $totaldebit += $debit;
        $totalcredit += $credit;

        $sumbody[] = [
            'acctcode' => $acctcode,
            'acctname' => $acctname,
            'debit' => $cdebit,
            'credit' => $ccredit,
            'total' => $debit + $credit
        ];
    }

    public function getEmployeeName($param)
    {
        $emp_details = Employee::selectRaw("
                CONCAT(RTRIM(fname), ' ', LEFT(mname, 1), '. ', RTRIM(lname), ' ', ISNULL(suffix, '')) as empname,
                empid,
                positn
            ");

        if (is_string($param)) {
            $emp_details = $emp_details->where('wname', 'LIKE', '%' . $param . '%');
        } else {
            $emp_details = $emp_details->where('empid', $param);
        }

        $emp_details = $emp_details->first();

        return $emp_details;
    }
}
