<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\PCVRRF;
use App\Models\Treasury\IAPSUser;
use App\Models\Treasury\LBCashAccounts;
use App\Models\Treasury\PCVHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVHelperCtrl extends Controller
{
    public function getSignatories($BrCode, $pcvNumber = null, $empid = null)
    {
        $signatories = [
            'preparedBy' => ['name' => '', 'position' => ''],
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $query = PCVHead::select('checkedby', 'auditedby', 'approvedby')
            ->where('brcode', $BrCode);

        if ($pcvNumber) {
            $query->where('pcvnum', $pcvNumber);
        }

        $data = $query->orderBy('pcvdate', 'desc')
            ->first();

        if ($empid != null) {
            if ($empid != "354" && $empid != "1222") {
                $tpcvrrf = PCVRRF::where('brcode', $BrCode)
                    ->orderBy('UniqueID', 'DESC')
                    ->first();
            } else {
                $tpcvrrf = PCVRRF::where('brcode', $BrCode)
                    ->where('remarks', 'HO')
                    ->orderBy('UniqueID', 'DESC')
                    ->first();
            }

            $data->preparedby = $tpcvrrf ? trim($tpcvrrf->preparedby) : "";
            $data->checkedby = $tpcvrrf ? trim($tpcvrrf->checkedby) : "";
            $data->notedby = $tpcvrrf ? trim($tpcvrrf->notedby) : "";
        }

        if (!empty($data)) {
            $prepared = explode('|', $data->preparedby);
            $checked = explode('|', $data->checkedby);
            $audited = explode('|', $data->auditedby);
            $approved = explode('|', $data->approvedby);

            $signatories['preparedBy']['name'] = $prepared[0];
            $signatories['preparedBy']['position'] = isset($prepared[1]) ? $prepared[1] : '';

            $signatories['checkedBy']['name'] = $checked[0];
            $signatories['checkedBy']['position'] = isset($checked[1]) ? $checked[1] : '';

            $signatories['auditedBy']['name'] = $audited[0];
            $signatories['auditedBy']['position'] = isset($audited[1]) ? $audited[1] : '';

            $signatories['approvedBy']['name'] = $approved[0];
            $signatories['approvedBy']['position'] = isset($approved[1]) ? $approved[1] : '';
        }

        return $signatories;
    }

    public function getPCVNumber($BrCode)
    {
        // get pcv latest number
        $max = PCVHead::where('brcode', $BrCode)
            ->max('pcvnum');

        if ($max)  $max++;
        else $max = 1;
        return $max;
    }

    public function getCashAccounts()
    {
        $cashAccounts = LBCashAccounts::select('acctcode', 'company')->get();
        return response()->json($cashAccounts);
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

            $coa = DB::table("$branch_details->mydb.dbo.lbCoA")
                ->select('acctcode', 'acctname')
                ->orderBy('acctcode')
                ->orderBy('acctname')
                ->get();

            return response()->json($coa);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error:' . $e->getMessage()], 500);
        }
    }

    public function getBranchDetails(string $br_code)
    {
        return LBBranch::find($br_code);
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

    public function getRate($atc, $tin)
    {
        try {
            DB::beginTransaction();

            $rate_details = DB::table('reg_atcs')
                ->where('atc_code', $atc)
                ->first();

            if (!$rate_details) {
                return response()->json(['message' => 'Not a valid atc code'], 400);
            }

            $taxpayer_detail = TaxPayers::select('RegName', 'atc_code')
                ->where('TIN', $tin)
                ->first();

            if ($taxpayer_detail) {
                $new = $taxpayer_detail->atc_code;

                if (strpos($taxpayer_detail->atc_code, $atc) !== false) {
                    return;
                } else {
                    $rate = $taxpayer_detail->atc_code;
                }
            }

            if ($new !== "") {
                $new_atc_code = $new . "," . $atc;
            } else {
                $new_atc_code = $atc;
            }

            TaxPayers::where('TIN', $tin)
                ->update(['atc_code' => $new_atc_code]);

            $rate = $rate_details->rate_code;

            DB::commit();

            return response()->json([
                'message' => 'Rate successfully fetch.',
                'rate' => $rate
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error:' . $e->getMessage()], 500);
        }
    }
}
