<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\CashAccounts;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\PCVRRF;
use App\Models\Treasury\IAPSUser;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVController extends Controller
{
    private $libraries;
    private $pcvHelper;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->pcvHelper = new PCVHelperCtrl();
    }

    public function index($month, $year)
    {
        return PCVHead::whereMonth('pcvdate', $month)
            ->whereYear('pcvdate', $year)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();
    }

    protected $data_store = [
        'pcvnum',
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'payee',
        'paytin',
        'adduser',
        'edituser',
        'preparedby',
        'checkedby',
        'auditedby',
        'approvedby',
        'rfvnum',
        'rrfnum',
        'cfpnum'
    ];

    public function savePCV(Request $request)
    {
        $rfvcode = "100 100-02-54";

        if ($request->company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
        } else if ($request->company == "VENTURES") {
            $rfvcode = "100 100-02-01";
        } else if ($request->company == "KIA") {
            $rfvcode = "100 100-02-02";
        }


        $chkbody = 0;

        for ($i = 1; $i <= 200; $i++) {
            $record_no = "abc-" . $i;
            $acde = $record_no . "acde";
            if (isset($request[$acde]) && !empty($request[$acde])) {
                $chkbody++;
            }
        }

        if ($chkbody == 0) {
            return response()->json(['message' => 'No valid PCV body found'], 400);
        }

        // get pcv latest number
        $latest_pcvnum = PCVHead::where('brcode', $request->brcode)
            ->max('pcvnum');

        if ($latest_pcvnum)  $latest_pcvnum++;
        else $latest_pcvnum = 1;

        $is_printed = 0;
        $is_posted = 0;
        $is_rrf = 0;
        $is_rfv = 0;
        $cfpnum = '';


        try {
            DB::beginTransaction();

            PCVHead::create($request->only($this->data_store));

            // TODO:
            foreach ($request->acde as $data) {
                $acctcode = trim($data["acde"]);
                $acctname = trim($data["anme"]);
                $paidto = trim($data["pdto"]);
                $paidtin = trim($data["pdtin"]);
                $other = $data["other"];
                $gross = $data["gross"];
                $debit = $data["debit"];
                $credit = $data["credit"];
                $ptype = trim($data["type"]);

                $pcv_body = [
                    'brcode'    => $request->brcode,
                    'pcvnum'    => $latest_pcvnum,
                    'acctcode'  => $acctcode,
                    'acctname'  => $acctname,
                    'paidto'    => $paidto,
                    'tin'       => $paidtin,
                    'details'   => $ptype,
                    'gross'     => $gross,
                    'debit'     => $debit,
                    'credit'    => $credit,
                ];

                $pcv_body = array_merge($pcv_body, ['atc_code'  => '']);

                if (($gross > 0) && ($credit > 0)) {
                    $pcv_body = array_merge($pcv_body, ['atc_code'  => $other]);
                }

                PCVBody::create($pcv_body);
            }

            DB::commit();

            return response()->json(['message' => 'PCV saved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error saving PCV: ' . $e->getMessage()], 500);
        }
    }

    public function edit($pcvnum)
    {
        $pcv = PCVHead::find($pcvnum);

        if (!$pcv) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        return response()->json($pcv);
    }

    public function update(Request $request, $pcvnum)
    {
        $hoprint = 0;
        $hopost = 0;
        $horrf = 0;
        $horfv = 0;
        $cfpnum = '';

        $rfvcode = "100 100-02-54";
        if ($request->company == "MORTUARY")   $rfvcode = "100 100-02-03";
        else if ($request->company == "VENTURES")  $rfvcode = "100 100-02-01";
        else if ($request->company == "KIA")  $rfvcode = "100 100-02-02";


        try {
            DB::beginTransaction();

            $pcv = PCVHead::find($pcvnum);

            if (!$pcv) {
                return response()->json(['message' => 'PCV not found'], 404);
            }

            PCVBody::where('brcode', $request->brcode)
                ->where('pcvnum', $pcvnum)
                ->delete();

            // HO ACCOUNTANTS
            if (isset($request->hoacctbrcode) || trim($request->brcode) == '001') {
                PCVHead::where('brcode', $request->brcode)
                    ->where('pcvnum', $pcvnum)
                    ->update([
                        'posted'  => $hopost,
                        'printed' => $hoprint,
                        'rrfnum'  => $horrf,
                        'rfvnum'  => $horfv,
                        'cfpnum'  => $cfpnum,
                    ]);
            }

            // UPDATE RFV BODY
            if ($horfv) {
                $rfv = PCVHead::select(
                    'acctcode',
                    'acctname',
                    DB::raw('SUM(debit) as sumdebit'),
                    DB::raw('SUM(credit) as sumcredit')
                )
                    ->leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                    ->where('tpcvhead.brcode', $request->brcode)
                    ->where('rrfnum', $horrf)
                    ->where('rfvnum', $horfv)
                    ->whereNotIn('acctcode', function ($query) {
                        $query->select('acctcode')->from('lbcashaccts');
                    })
                    ->whereNotIn('acctcode', function ($query) use ($request) {
                        $query->select('acctcode')->from('tCashAccts')->where('brcode', $request->brcode);
                    })
                    ->groupBy('acctcode', 'acctname')
                    ->orderBy('acctcode')
                    ->get();

                if ($rfv) {
                    $totaldr = $totalcr = 0;

                    RFVBody::where('brcode', $request->brcode)
                        ->where('rfvnum', $horfv)
                        ->delete();

                    foreach ($rfv as $item) {
                        $acctcode = trim($item->acctcode);
                        $acctname = trim($item->acctname);

                        if (is_null($item->sumdebit))  $debit = 0;
                        else  $debit = round(floatval($item->sumdebit), 2);

                        if (is_null($item->sumcredit))  $credit = 0;
                        else  $credit = round(floatval($item->sumcredit), 2);

                        $totaldr += $debit;
                        $totalcr += $credit;

                        RFVBody::create([
                            'brcode'    => $request->brcode,
                            'rfvnum'    => $horfv,
                            'acctcode'  => $acctcode,
                            'acctname'  => $acctname,
                            'paidto'    => '',
                            'tin'       => '',
                            'details'   => '',
                            'gross'     => 0,
                            'debit'     => $debit,
                            'credit'    => $credit,
                        ]);
                    }

                    // 100 100-02-54 -- REVOLVING FUND -- EG DEFAULT
                    $totalvp = $totaldr - $totalcr;

                    RFVBody::create([
                        'brcode'    => $request->brcode,
                        'rfvnum'    => $horfv,
                        'acctcode'  => $rfvcode,
                        'acctname'  => 'REVOLVING FUND',
                        'paidto'    => '',
                        'tin'       => '',
                        'details'   => '',
                        'gross'     => 0,
                        'debit'     => 0,
                        'credit'    => $totalvp,
                    ]);

                    RFVBody::where('brcode', $request->brcode)
                        ->where('rfvnum', $horfv)
                        ->update(['rfvamount' => $totalvp]);
                }
            }

            $pcv->update($request->only($this->data_store));

            DB::commit();

            return response()->json(['message' => 'PCV updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error updating PCV: ' . $e->getMessage()], 500);
        }
    }

    // Print and re-print pcv
    public function printPCV($BrCode, $pcvNumber)
    {
        $head = PCVHead::where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        $head->branch = $this->libraries->getBranchDetails(trim($BrCode));

        $signatories = $this->pcvHelper->getSignatories($BrCode, $pcvNumber)->getData();

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('pcvnum', $pcvNumber)
            ->where('brcode', $BrCode)
            ->get();

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PCV',
            ['header' => $head, 'body' => $pcvDetails, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('pcv_print_' . $BrCode . '_' . $pcvNumber . ".pdf");
    }

    public function printRPCF($rpcfno)
    {
        return $rpcfno;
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

        $new_sign = [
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

    public function filterTaxPayers($filter, $search)
    {
        $tax_payers = TaxPayers::select('RegName', 'TIN', 'vat');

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
                $item->vat = trim($item->vat);
                $item->custom_value = $item->RegName . "|" . $item->TIN;
                return $item;
            });

        return $tax_payers;
    }

    public function posting(Request $request)
    {
        $brcode = '';

        if (intval($request->empid) == 952) {
            $brcode = "011";
        }
        $rrfnumber = $request->rrfnumber;
        $mytable = array(array());
        $disbody = '';
        $sumbody = '';

        $accts = PCVHead::select('acctcode')
            ->leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
            ->where('tpcvhead.posted', 1)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $rrfnumber)
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->distinct()
            ->get();

        if (count($accts) <= 0) {
            return response()->json(['message' => 'No such record on file!'], 404);
        }

        $branch_details = $this->getBranchDetails($brcode);

        $pcvrrf = PCVRRF::where('brcode', $brcode)
            ->where('rrfnumber', $rrfnumber)
            ->first();

        // get signs of pcvrrf
        $sign1 = $pcvrrf ? "" : strtoupper(trim($pcvrrf->preparedby));
        $sign2 = $pcvrrf ? "" : strtoupper(trim($pcvrrf->checkedby));
        $sign3 = $pcvrrf ? "" : strtoupper(trim($pcvrrf->notedby));

        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

        $newrfv = "";

        $rrf_details = PCVHead::select('pcvnum', 'pcvamount', 'payee', 'particular', 'rfvnum')
            ->where('brcode', $brcode)
            ->where('rrfnum', $rrfnumber)
            ->orderBy('pcvnum')
            ->orderBy('pcvdate')
            ->get();

        if (count($rrf_details) > 0) $newrfv = $rrf_details[0]->rfvnum;

        // gagawa ka ng modal sa ui that shows the posted.

        foreach ($rrf_details as $data) {
            $pcvnum = $data->pcvnum;
            $pcvamt = round(floatval($data->pcvamount), 2);
            $payee1 = explode("|", trim($data->payee));
            $payee = trim($payee1[0]);
            $particular = (trim($data->particular));

            // REMOVE TIN
            $posbracket = stripos($payee, "[");
            if ($posbracket > 0) {
                $payee = substr($payee, 0, $posbracket);
            }

            $data = [
                'pcvnum' => $pcvnum,
                'pcvamt' => $pcvamt,
                'payee' => $payee,
                'particular' => $particular,
            ];

            $pcvbody = PCVBody::select(
                'acctcode',
                DB::raw('SUM(debit) as dr'),
                DB::raw('SUM(credit) as cr')
            )
                ->where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->groupBy('acctcode')
                ->get();

            if (count($pcvbody) > 0) {

                $ctr = 0;
                $sub_debit = 0;
                $sub_credit = 0;

                foreach ($pcvbody as $item) {
                    $acctcode = trim($item->acctcode);
                    $debit = round(floatval($item->dr), 2);
                    $credit = round(floatval($item->cr), 2);
                    $amtchk = $debit + $credit;
                    $sub_debit += $debit;
                    $sub_credit += $credit;

                    if ($debit > 0)  $debit = number_format($debit, 2);
                    else $debit = '';

                    if ($credit > 0) $credit = number_format($credit, 2);
                    else $credit = '';

                    if ($amtchk > 0) {

                        if ($ctr <= 0) {
                            $mytable[] = array_merge($data, [
                                'acctcode' => $acctcode,
                                'debit' => $debit,
                                'credit' => $credit,
                            ]);
                        }

                        $data = [
                            'acctcode' => $acctcode,
                            'debit' => $debit,
                            'credit' => $credit,
                        ];

                        $ctr++;
                    }
                }
            }
        }

        // SUMMARY
        $totaldebit = 0;
        $totalcredit = 0;


        foreach ($accts as $acct) {
            $acctcode = trim($acct->acctcode);

            $cash_accounts = CashAccounts::where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->get();

            if (empty($cash_accounts)) {
                $pcv_body = PCVBody::where('acctcode', $acctcode)
                    ->orderBy('pcvnum', 'desc')
                    ->first();

                $acctname = $pcv_body ? trim($pcv_body->acctname) : "";

                $pcvhead_totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->where('tpcvhead.rrfnum', $rrfnumber)
                    ->where('acctcode', $acctcode)
                    ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                    ->first();

                if ($pcvhead_totals) {
                    $debit = 0;
                    $credit = 0;
                } else {
                    if (is_null($pcvhead_totals->sumdebit))  $debit = 0;
                    else $debit = round(floatval($pcvhead_totals->sumdebit), 2);
                    if (is_null($pcvhead_totals->sumcredit)) $credit = 0;
                    else $credit = round(floatval($pcvhead_totals->sumcredit), 2);
                }

                $totaldebit += $debit;
                $totalcredit += $credit;
                $cdebit = $debit == 0 ? "" : number_format($debit, 2);
                $ccredit = $credit == 0 ? "" : number_format($credit, 2);
            }
        }


        return 1;
    }

    public function getPCV($brcode)
    {
        return PCVHead::where('posted', 0)
            ->where('cancelled', 0)
            ->where('brcode', $brcode)
            ->orderBy('pcvnum')
            ->get();
    }

    // Helper functions
    public function getBranchDetails(string $br_code)
    {
        return LBBranch::find($br_code);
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
}
