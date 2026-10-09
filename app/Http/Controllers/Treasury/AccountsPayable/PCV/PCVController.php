<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\AccountsPayable\VoucherEditGuard;
use App\Http\Controllers\Helpers\ProjectLedgerCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Treasury\CashAccounts;
use App\Models\Treasury\PCVRRF;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class PCVController extends Controller
{
    private $pcvHelper;

    private $projectHelper;
    private $auth;

    public function __construct()
    {
        $this->pcvHelper = new PCVHelperCtrl();
        $this->projectHelper = new ProjectLedgerCtrl();
        $this->auth = new UsersController();
    }

    protected $data_store = [
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'paytin',
        'cfpnum',
        'vatable'
    ];

    public function index()
    {
        set_time_limit(0);

        $date = date('Y-m-d');

        $pcv_datas =  PCVHead::select(
            'pcvnum',
            'pcvdate',
            'pcvamount',
            'particular',
            'brcode',
            'payee',
            'vatable',
            'posted',
            'cancelled',
            'rrfnum'
        )
            ->where('pcvdate', $date)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();

        foreach ($pcv_datas as $pcv) {
            $pcv->payee = trim($pcv->payee);
            $pcv->particular = trim($pcv->particular);
            $pcv->brcode = trim($pcv->brcode);
            $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;
            $pcv->branch =  $this->pcvHelper->getBranchDetails($pcv->brcode)->BrLoc;

            if ($pcv->cancelled == 1) $pcv->status = "3";
            elseif ($pcv->posted == 1) $pcv->status = "2";
            else $pcv->status = "1";
        }

        return response()->json($pcv_datas);
    }


    public function filterDashboard(Request $request)
    {

        $date_from = $request->dateFrom ?? date('Y-m-d');
        $date_to = $request->dateTo ?? date('Y-m-d');

        if (strtotime($date_from) > strtotime($date_to)) {
            return response()->json(['message' => 'Invalid date range: The start date must be before or equal to the end date.'], 400);
        }

        $pcv_datas = PCVHead::select(
            'pcvnum',
            'pcvdate',
            'pcvamount',
            'particular',
            'brcode',
            'payee',
            'vatable',
            'posted',
            'cancelled',
            'rrfnum'
        );

        //get user branch access
        $branchAccess = $this->auth->getBranches($request->empid)->getData();

        //map branch code for wherein query
        $branchCodes = array_map(function ($item) {
            return $item->branch_code;
        },  $branchAccess);

        if ($request->brcode) {
            $pcv_datas = $pcv_datas->where('brcode', $request->brcode)
                ->whereBetween('pcvdate', [$date_from, $date_to]);
        } elseif ($request->dateFrom || $request->dateTo) {
            $pcv_datas = $pcv_datas->whereBetween('pcvdate', [$date_from, $date_to])
                ->whereIn('brcode', $branchCodes);
        }

        $pcv_datas = $pcv_datas->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();

        foreach ($pcv_datas as $pcv) {
            $pcv->payee = trim($pcv->payee);
            $pcv->particular = trim($pcv->particular);
            $pcv->brcode = trim($pcv->brcode);
            $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;
            $pcv->branch =  $this->pcvHelper->getBranchDetails($pcv->brcode)->BrLoc;

            if ($pcv->cancelled == 1) $pcv->status = "3";
            elseif ($pcv->posted == 1) $pcv->status = "2";
            else $pcv->status = "1";
        }

        return response()->json($pcv_datas);
    }

    public function create(string $br_code)
    {
        $latest_pcvnum = $this->pcvHelper->getPCVNumber($br_code);
        return response()->json(['pcvnumber' => $latest_pcvnum]);
    }

    public function savePCV(Request $request)
    {
        if ($request?->payto == '' && $request?->paytin == '') {
            return response()->json(['message' => 'Please provide a valid payee and tin'], 422);
        }

        try {
            $construction_amount = 0;

            foreach ($request->pcvbody as $data) {
                if (in_array($data['acct_code'], $this->projectHelper->require_project_codes)) {

                    $construction_amount += $data['debit'] > 0 ? ($data['debit'] * -1) : $data['credit'];

                    if (!$request->project_code) {

                        return response()->json([
                            'message' => 'Construction entry found! Please indicate project code.'
                        ], 422);
                    }
                }
            }

            DB::connection('tfinance')->beginTransaction();

            // get pcv number
            $latest_pcvnum = $this->pcvHelper->getPCVNumber($request->brcode);

            $horrf = 0;
            $horfv = 0;

            $preparedby = explode('|', $request->preparedby);
            $checkedby = explode('|', $request->checkedby);
            $auditedby = explode('|', $request->auditedby);
            $approvedby = explode('|', $request->approvedby);

            $preparedby = trim($preparedby[0]) . "|" . trim($request->prepared_pos);
            $checkedby = trim($checkedby[0]) . "|" . trim($request->checked_pos);
            $auditedby = trim($auditedby[0]) . "|" . trim($request->audited_pos);
            $approvedby = trim($approvedby[0]) . "|" . trim($request->approved_pos);
            $encoded = (string) trim($request->EmpID) . '[' . date('m/d/Y H:i') . ']';

            PCVHead::create(
                $request->only($this->data_store) + [
                    'pcvnum' => $latest_pcvnum,
                    'payee' => $request->payto,
                    'adduser' =>  $encoded,
                    'edituser' => $encoded,
                    'preparedby' => $preparedby,
                    'checkedby' => $checkedby,
                    'auditedby' => $auditedby,
                    'approvedby' => $approvedby,
                    'rfvnum' => $horfv,
                    'rrfnum' =>  $horrf,
                    'project_code' => $request->project_code,
                ]
            );

            foreach ($request->pcvbody as $data) {
                $acctcode = trim($data["acct_code"]);
                $acctname = trim($data["acct_name"]);
                $paidto = trim($data["paid_to"]);
                $paidtin = trim($data["paid_tin"]);
                $other = $data["taxdesc"];
                $gross = $data["gross"];
                $debit = $data["debit"];
                $credit = $data["credit"];
                $ptype = trim($data["purchase_type"]);

                $pcv_body = [
                    'brcode'    => $request->brcode,
                    'pcvnum'    => $latest_pcvnum,
                    'acctcode'  => $acctcode,
                    'acctname'  => $acctname,
                    'paidto'    => $paidto,
                    'tin'       => $paidtin,
                    'details'   => $ptype ?? "",
                    'gross'     => $gross ?? 0,
                    'debit'     => $debit ?? 0,
                    'credit'    => $credit ?? 0,
                ];

                $pcv_body = array_merge($pcv_body, ['atc_code'  => '']);

                if (($gross > 0) && ($credit > 0)) {
                    $pcv_body = array_merge($pcv_body, ['atc_code'  => $other]);
                }

                PCVBody::create($pcv_body);
            }

            //add to ledger of buildtrack
            if ($request->project_code) {
                $this->projectHelper->projectLedgerEntry((object) [
                    'brcode' => $request->brcode,
                    'project_code' => $request->project_code,
                    'reference_number' => $latest_pcvnum,
                    'reference_date' => $request->pcvdate,
                    'reference_doc' => 'PCV',
                    'amount' => $construction_amount,
                ]);
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'PCV saved successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error saving PCV: ' . $e->getMessage()], 500);
        }
    }


    public function edit(Request $request, $brcode, $pcvnum)
    {
        $brcode = VoucherEditGuard::branch($request, $brcode);
        $pcv = PCVHead::where('pcvnum', $pcvnum)
            ->where('brcode', $brcode)
            ->first();

        VoucherEditGuard::check($request, $pcv, 'PCV');

        $pcv->particular =  trim($pcv->particular);
        $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;

        $pcvbody = PCVBody::where('brcode', $brcode)
            ->where('pcvnum', $pcvnum)
            ->get();

        $new_body = [];

        foreach ($pcvbody as $body) {
            $data = [
                'acct_code' => $body->acctcode,
                'acct_name' => $body->acctname,
                'paid_to' => $body->paidto,
                'tin' => $body->tin,
                'purchase_type' => $body->details,
                'atc_code' => $body->atc_code,
                'gross' => $body->gross,
                'debit' => $body->debit,
                'credit' => $body->credit,
            ];
            $new_body[] = $data;
        }

        $pcv->pcvbody = $new_body;

        return response()->json($pcv);
    }

    public function update(Request $request, $brcode, $pcvnum)
    {
        $brcode = VoucherEditGuard::branch($request, $brcode);

        $this->pcvHelper->identifyCodeByCompany($request->company, $vpcode, $rfvcode);

        try {
            DB::connection('tfinance')->beginTransaction();

            $pcv_head = PCVHead::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->lockForUpdate()->first();

            VoucherEditGuard::check($request, $pcv_head, 'PCV');

            $construction_amount = 0;

            foreach ($request->pcvbody as $data) {
                if (in_array($data['acct_code'], $this->projectHelper->require_project_codes)) {

                    $construction_amount += $data['debit'] > 0 ? ($data['debit'] * -1) : $data['credit'];

                    if (!$request->project_code) {
                        return response()->json([
                            'message' => 'Construction entry found! Please indicate project code.'
                        ], 422);
                    }
                }
            }

            $encoded = trim($pcv_head->adduser);
            $hopost = intval($pcv_head->posted);
            $hoprint = intval($pcv_head->printed);
            $horrf = $pcv_head->rrfnum;
            $horfv = $pcv_head->rfvnum;
            $cfpnum = $request->cfpnum;

            // DELETE FIRST
            PCVHead::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->delete();

            PCVBody::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->delete();


            // INSERT AGAIN
            $preparedby = explode('|', $request->preparedby);
            $checkedby = explode('|', $request->checkedby);
            $auditedby = explode('|', $request->auditedby);
            $approvedby = explode('|', $request->approvedby);

            $preparedby = trim($preparedby[0]) . "|" . trim($request->prepared_pos);
            $checkedby = trim($checkedby[0]) . "|" . trim($request->checked_pos);
            $auditedby = trim($auditedby[0]) . "|" . trim($request->audited_pos);
            $approvedby = trim($approvedby[0]) . "|" . trim($request->approved_pos);
            $encoded = (string) trim($request->EmpID) . '[' . date('m/d/Y H:i') . ']';

            PCVHead::create(
                $request->only($this->data_store) + [
                    'pcvnum' => $pcvnum,
                    'payee' => $request->payto,
                    'adduser' =>  $encoded,
                    'edituser' => $encoded,
                    'preparedby' => $preparedby,
                    'checkedby' => $checkedby,
                    'auditedby' => $auditedby,
                    'approvedby' => $approvedby,
                    'rfvnum' => $horfv,
                    'rrfnum' =>  $horrf,
                    'project_code' => $request->project_code,
                    'posted' => $hopost,
                    'printed' => $hoprint,
                    'cancelled' => 0,
                ]
            );

            foreach ($request->pcvbody as $data) {
                $acctcode = trim($data["acct_code"]);
                $acctname = trim($data["acct_name"]);
                $paidto = trim($data["paid_to"]);
                $paidtin = trim($data["paid_tin"] ?? '');
                $other = $data["taxdesc"] ?? '';
                $gross = $data["gross"];
                $debit = $data["debit"];
                $credit = $data["credit"];
                $ptype = trim($data["purchase_type"]);

                $pcv_body = [
                    'brcode'    => $brcode,
                    'pcvnum'    => $pcvnum,
                    'acctcode'  => $acctcode,
                    'acctname'  => $acctname,
                    'paidto'    => $paidto,
                    'tin'       => $paidtin,
                    'details'   => $ptype ?? "",
                    'gross'     => $gross ?: 0,
                    'debit'     => $debit ?: 0,
                    'credit'    => $credit ?: 0,
                ];

                $pcv_body = array_merge($pcv_body, ['atc_code'  => '']);

                if (($gross > 0) && ($credit > 0)) {
                    $pcv_body = array_merge($pcv_body, ['atc_code'  => $other]);
                }

                PCVBody::create($pcv_body);
            }

            // HO ACCOUNTANTS
            if (isset($request->hoacctbrcode) || trim($brcode) == '001') {
                PCVHead::where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->update([
                        'posted'  => $hopost,
                        'printed' => $hoprint,
                        'rrfnum'  => $horrf,
                        'rfvnum'  => $horfv,
                        'cfpnum'  => $cfpnum,
                        'vatable' => $request->vatable > 0 ? 1 : 0,
                    ]);
            }

            // UPDATE RFV BODY
            if (!empty($horfv)) {
                $get_rfv = PCVHead::select(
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
                    ->whereNotIn('acctcode', function ($query) use ($request) {
                        $query->select('acctcode')
                            ->from('lbcashaccts')
                            ->where(function ($w) use ($request) {
                                $w->whereNull('company')->orWhere('company', $request->company);
                            });
                    })
                    ->whereNotIn('acctcode', function ($query) use ($request) {
                        $query->select('acctcode')->from('tCashAccts')->where('brcode', $request->brcode);
                    })
                    ->groupBy('acctcode', 'acctname')
                    ->orderBy('acctcode')
                    ->get();

                if (count($get_rfv) > 0) {
                    $totaldr = $totalcr = 0;

                    RFVBody::where('brcode', $request->brcode)
                        ->where('rfvnum', $horfv)
                        ->delete();

                    foreach ($get_rfv as $item) {
                        $acctcode = trim($item->acctcode);
                        $acctname = trim($item->acctname);

                        if (empty($item->sumdebit))  $debit = 0;
                        else  $debit = round(floatval($item->sumdebit), 2);

                        if (empty($item->sumcredit))  $credit = 0;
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

            //add to ledger of buildtrack
            if ($request->project_code) {
                $this->projectHelper->projectLedgerEntry((object) [
                    'brcode' => $request->brcode,
                    'project_code' => $request->project_code,
                    'reference_number' => $pcvnum,
                    'reference_date' => $request->pcvdate,
                    'reference_doc' => 'PCV',
                    'amount' => $construction_amount,
                ]);
            }

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'PCV updated successfully'], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::connection('tfinance')->rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error updating PCV: ' . $e->getMessage()], 500);
        }
    }

    public function cancelPCV(Request $request)
    {
        $brcode = $request->brcode;
        $pcvnum = $request->pcvnum;

        try {
            DB::connection('tfinance')->beginTransaction();

            PCVHead::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->update(['cancelled' => 1]);

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'PCV cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error cancelling PCV: ' . $e->getMessage()], 500);
        }
    }

    // PCV_PRINT.PHP
    public function printPCV(Request $request)
    {
        set_time_limit(0);

        $brcode = $request->BrCode;
        $pcvnum = $request->pcvNumber;

        $head = PCVHead::where('brcode', $brcode)
            ->where('pcvnum', $pcvnum)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 400);
        }

        $head->branch = $this->pcvHelper->getBranchDetails(trim($brcode));

        $signatories = $this->pcvHelper->getSignatories($brcode, $pcvnum);

        $pcvDetails = PCVBody::selectRaw("SUM(debit) as debit, SUM(credit) as credit, atc_code, acctcode, acctname")
            ->where('pcvnum', $pcvnum)
            ->where('brcode', $brcode)
            ->groupBy('acctcode', 'acctname', 'atc_code')
            ->get();

        foreach ($pcvDetails as $pcv) {
            if ($pcv->acctname == 'PETTY CASH FUND') {
                $head->pcvamount = round($pcv->credit, 2);
            }
        }

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.pcv-print',
            ['header' => $head, 'body' => $pcvDetails, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('pcv_print_' . $brcode . '_' . $pcvnum . ".pdf");
    }

    // PCV_POST.PHP IS UI, PCV_POST1.PHP --- POST
    public function prePost1(Request $request)
    {
        set_time_limit(0);

        $rrfnumber = (string) $request->EmpId . date("mdYHis");
        $pcvnums = is_array($request->pcvnumbers) ? $request->pcvnumbers :
            explode(',', $request->pcvnumbers);

        $reqSig = $request->input('signatories');

        if (!empty($reqSig)) {
            $resolved = $this->pcvHelper->resolveRrfSignatories($reqSig);
            $preparedName = $resolved['preparedBy']['name'];
            $checkedName  = $resolved['checkedBy']['name'];
            $notedName    = $resolved['notedBy']['name'];

            if ($preparedName === '' || $checkedName === '' || $notedName === '') {
                return response()->json([
                    'message' => 'Prepared by, Checked by and Noted by are all required.'
                ], 422);
            }
        } else {
            $signatories = $this->pcvHelper->getRRFSignatories($request->brcode, $request->EmpId);
            $preparedName = $signatories['preparedBy']['name'];
            $checkedName  = $signatories['checkedBy']['name'];
            $notedName    = $signatories['notedBy']['name'];
        }

        DB::connection('tfinance')->beginTransaction();

        $prevrrf_details = PCVHead::where('brcode', $request->brcode)
            ->whereIn('pcvnum', $pcvnums)
            ->first();

        try {

            PCVHead::where('brcode', $request->brcode)
                ->whereIn('pcvnum', $pcvnums)
                ->update(['rrfnum' => $rrfnumber]);

            PCVRRF::where('brcode', $request->brcode)
                ->where('rrfnumber', $prevrrf_details?->rrfnum)
                ->delete();

            PCVHead::where('brcode', $request->brcode)
                ->whereIn('pcvnum', $pcvnums)
                ->update(['rrfnum' => $rrfnumber]);

            PCVRRF::create([
                'brcode'     => $request->brcode,
                'rrfnumber'  => $rrfnumber,
                'preparedby' => $preparedName,
                'checkedby'  => $checkedName,
                'notedby'    => $notedName,
            ]);

            DB::connection('tfinance')->commit();

            return response()->json([
                'temp_rrfnumber' => $rrfnumber,
                'message' => 'Petty Cash Voucher(s) posted successfully'
            ], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error processing request: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST.PHP IS UI, PCV_POST1.PHP --- PRINT
    public function prePrint1(Request $request)
    {
        set_time_limit(0);

        try {
            $brcode = (string) $request->brcode;
            $empid = (string) $request->EmpId;
            $pcvnumbers = $request->pcvnumbers;
            $temp_rrfnumber = (string) $request->temp_rrfnumber;

            $rrf_row = PCVRRF::where('brcode', $brcode)
                ->where('rrfnumber', $temp_rrfnumber)
                ->first();

            if (!$rrf_row) {
                return response()->json(['message' => 'RRF number not found.'], 404);
            }

            $pcvnums = is_array($pcvnumbers) ? $pcvnumbers : explode(',', $pcvnumbers);
            $pcvfile = "rrfno_{$temp_rrfnumber}_{$brcode}.pdf";

            $reqSig = $request->input('signatories');
            $signatories = !empty($reqSig)
                ? $this->pcvHelper->resolveRrfSignatories($reqSig)
                : $this->pcvHelper->getRRFSignatories($brcode, $empid);
            $branch_details = $this->pcvHelper->getBranchDetails(trim($brcode));
            $mydb = $branch_details ? strtoupper(trim($branch_details->mydb)) : "";
            $company = $branch_details->Company ?? "";
            $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);

            for ($i = 0; $i < count($pcvnums); $i++) {
                if ($pcvnums[$i] == "") {
                    continue;
                }

                $pcvnum = intval($pcvnums[$i]);

                $pcv_head = PCVHead::selectRaw(
                    'pcvnum,
                    pcvamount,
                    RTRIM(payee) as payee,
                    RTRIM(particular) as particular'
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->first();

                if (!empty($pcv_head)) {
                    $pcvamt = round(floatval($pcv_head->pcvamount), 2);
                    $payee1 = explode("|", trim($pcv_head->payee));
                    $payee = $payee1[0];
                    $particular = trim($pcv_head->particular);
                    $posbracket = stripos($payee, "[");

                    if ($posbracket > 0) {
                        $payee = substr($payee, 0, $posbracket);
                    }

                    $pcv_head->pcvamount = $pcvamt;
                    $pcv_head->particular = $particular;
                    $pcv_head->payee = $payee;

                    $pcv_head->details = PCVBody::select(
                        'acctcode',
                        DB::raw('SUM(credit) as credit'),
                        DB::raw('SUM(debit) as debit'),
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->groupBy('acctcode')
                        ->get();

                    foreach ($pcv_head->details as $codes) {
                        $acctcode = trim($codes->acctcode);
                        $debit = round(floatval($codes->debit), 2);
                        $credit = round(floatval($codes->credit), 2);

                        $codes->debit = $debit;
                        $codes->credit = $credit;
                        $codes->total = $debit + $credit;

                        $account_codes[$codes->acctcode][] = (object) [
                            'credit' => $credit,
                            'debit' => $debit,
                            'total' => $codes->total,
                        ];
                    }

                    $body[] = $pcv_head;
                }
            }

            $sumbody = [];
            $totaldebit = 0;
            $totalcredit = 0;

            foreach ($account_codes as $key => $data) {
                $acctcode = trim($key);

                $tCashAcct = DB::connection('tfinance')
                    ->table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->first();

                if (empty($tCashAcct)) {

                    $acctname = CentralCOA::where('acctcode', $acctcode)
                        ->where('eg_group', $company == 'EGMPC' ? 'GARDENS' : $company)
                        ->value('acctname');
                    $acctname = !$acctname ? "NOT DEFINED" : trim($acctname);

                    $this->pcvHelper->getPCVBodyTotal('pcv', $brcode, $pcvnums, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? 0 : floatval($cash1);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);

            $head = (object) [
                'draft' => '',
                'company' => $company,
                'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
                'covered_period' => '',
                'branch' => $branch_details,
                'rrfnum' => $temp_rrfnumber,
                'period_covered' => date('F d, Y'),
            ];

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.Pre-Post',
                [
                    'header' => $head,
                    'body' => $body,
                    'final' => $sumbody,
                    'signatories' => $signatories,
                ]
            )->setPaper('letter', 'landscape');

            return $pdf->stream($pcvfile);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error generating PDF: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST_HO.PHP --- POST
    public function postHeadOffice(Request $request)
    {
        $brcode = $request->BrCode;
        $temp_rrfnumber = $request->rrfnumber;
        $encoded = (string) $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $empname = $this->pcvHelper->getEmployeeName((int) $request->EmpId)->empname ?? '';
        $branch_details = $this->pcvHelper->getBranchDetails($brcode);

        $company = $branch_details->Company ?? "";

        if ($company == "KIA" || $company == 'VENTURES' || $company == 'GARDEN PAWS' || $company == 'CREMATORY') {
            $vpcode = "200 200";
        } else {
            $vpcode = "200 100";
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            $max = DVHead::where('brcode', '=', $brcode)
                ->max('dvnumber');

            if (empty($max)) $newrfv = 1;

            else $newrfv = intval($max) + 1;

            $newdv = str_pad($newrfv, 8, "0", STR_PAD_LEFT);

            $maxrrf = PCVHead::where('brcode', $brcode)
                ->where('rrfnum', '<', 9999999)
                ->max('rrfnum');

            if (empty($maxrrf)) $rrfnumber = 1;
            else $rrfnumber = intval($maxrrf) + 1;

            DVHead::create([
                'brcode'      => $brcode,
                'dvnumber'    => $newdv,
                'dvdate'      => date('m/d/Y H:i'),
                'payee'       => $empname,
                'tin'         => '',
                'terms'       => '',
                'particulars' => 'Replenishment of Petty Cash RRF #' . $rrfnumber,
                'rpcfnumber'  => $rrfnumber,
                'rrfnumber'   => 0,
                'encoded'     => $encoded,
                'edited'      => $encoded,
                'remarks'     => 'FROM PCV',
            ]);

            $totaldr = 0;
            $totalcr = 0;

            $acctcodes = PCVHead::select('tpcvbody.acctcode')
                ->distinct()
                ->leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                ->where('tpcvhead.posted', 0)
                ->where('tpcvhead.cancelled', 0)
                ->where('tpcvhead.brcode', $brcode)
                ->where('tpcvhead.rrfnum', $temp_rrfnumber)
                ->whereNotIn('tpcvbody.acctcode', function ($query) use ($company) {
                    $query->select('acctcode')
                        ->from('TFINANCE.dbo.lbcashaccts')
                        ->where(function ($w) use ($company) {
                            $w->whereNull('company')->orWhere('company', $company);
                        });
                })
                ->get();

            if (!empty($acctcodes)) {
                foreach ($acctcodes as $account) {
                    $acctcode = trim($account->acctcode);

                    $acct_details =  PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();

                    $acctname = empty($acct_details) ? "" : trim($acct_details->acctname);

                    $pcv = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $brcode)
                        ->where('tpcvhead.rrfnum', $temp_rrfnumber)
                        ->where('acctcode', $acctcode)
                        ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                        ->first();

                    $debit = !empty($pcv) && !empty($pcv->sumdebit) ? round(floatval($pcv->sumdebit), 2) : 0;
                    $credit = !empty($pcv) && !empty($pcv->sumcredit) ? round(floatval($pcv->sumcredit), 2) : 0;

                    $totaldr += $debit;
                    $totalcr += $credit;

                    DVBody::create([
                        'brcode'    => $brcode,
                        'dvnumber'  => $newdv,
                        'acctcode'  => $acctcode,
                        'acctname'  => $acctname,
                        'debit'     => $debit,
                        'credit'    => $credit,
                    ]);
                }

                // 200 100
                $totalvp = $totaldr - $totalcr;
                DVBody::create([
                    'brcode'    => $brcode,
                    'dvnumber'  => $newdv,
                    'acctcode'  => $vpcode,
                    'acctname'  => 'VOUCHERS PAYABLE',
                    'debit'     => 0,
                    'credit'    => $totalvp,
                ]);
            }

            PCVHead::where('brcode', $brcode)
                ->where('rrfnum', $temp_rrfnumber)
                ->update([
                    'posted'  => 1,
                    'rfvnum'  => $newrfv,
                    'rrfnum'  => $rrfnumber,
                ]);

            PCVRRF::where('brcode', $brcode)
                ->where('rrfnumber', $temp_rrfnumber)
                ->where('remarks', 'HO')
                ->update(['rrfnumber' => $rrfnumber]);

            DB::connection('tfinance')->commit();

            return response()->json([
                'message' => 'Successfully saved.',
                'dvnumber' => $newdv,
                'rrfnumber' => $rrfnumber
            ], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // PCV_POST_HO.PHP --- PRINT
    public function printHeadOffice(Request $request)
    {
        set_time_limit(0);

        try {
            $temp_rrfnumber = $request->rrfnumber;
            $dvnumber = $request->dvnumber;
            $brcode = $request->BrCode;

            $branch_details = $this->pcvHelper->getBranchDetails($brcode);
            $company = $branch_details->Company ?? "";

            $exist = PCVHead::leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
                ->where('tpcvhead.brcode', $brcode)
                ->where('tpcvhead.rrfnum', $temp_rrfnumber)
                ->whereNotIn('acctcode', function ($query) use ($brcode) {
                    $query->select('acctcode')->from('tcashaccts')->where('brcode', $brcode);
                })
                ->whereNotIn('acctcode', function ($query) use ($company) {
                    $query->select('acctcode')
                        ->from('lbcashaccts')
                        ->where(function ($w) use ($company) {
                            $w->whereNull('company')->orWhere('company', $company);
                        });
                })
                ->distinct()
                ->first();

            if (empty($exist)) {
                return response()->json(['message' => 'No such record on file!'], 404);
            }

            // $new_rrf = $this->pcvHelper->getNextSeries($brcode);
            $new_rrf = $temp_rrfnumber;

            $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);

            $signatories = [];

            $this->pcvHelper->getRRFDetails($brcode, $temp_rrfnumber, $signatories);
            $mydb = $branch_details ? strtoupper(trim($branch_details->mydb)) : "";

            $pcvfile = "rrfno_" . $new_rrf . "_" . $brcode . ".pdf";

            $pcv_details = PCVHead::where('brcode', $brcode)
                ->where('rrfnum', $temp_rrfnumber)
                ->orderBy('pcvnum')
                ->orderBy('pcvdate')
                ->pluck('pcvnum');

            $body = [];
            $account_codes = [];

            if (count($pcv_details) > 0) {

                foreach ($pcv_details as $pcvnum) {
                    $pcvnum = intval($pcvnum);

                    $pcv_details = PCVHead::selectRaw(
                        'rfvnum,
                        pcvamount,
                        RTRIM(payee) as payee,
                        RTRIM(particular) as particular'
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->orderBy('pcvnum')
                        ->orderBy('pcvdate')
                        ->first();

                    $pcvamt = round(floatval($pcv_details->pcvamount), 2);
                    $particular = trim($pcv_details->particular);
                    $payee1 = explode("|", trim($pcv_details->payee));
                    $payee = $payee1[0];

                    // REMOVE TIN
                    $posbracket = stripos($payee, "[");
                    if ($posbracket > 0) {
                        $payee = substr($payee, 0, $posbracket);
                    }

                    $pcv_details->pcvamount = $pcvamt;
                    $pcv_details->particular = $particular;
                    $pcv_details->payee = $payee;

                    $pcv_details->details = PCVBody::select(
                        'acctcode',
                        DB::raw('SUM(debit) as debit'),
                        DB::raw('SUM(credit) as credit  ')
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->groupBy('acctcode')
                        ->get();

                    foreach ($pcv_details->details as $codes) {
                        $acctcode = trim($codes->acctcode);
                        $debit = round(floatval($codes->debit), 2);
                        $credit = round(floatval($codes->credit), 2);

                        $codes->debit = $debit;
                        $codes->credit = $credit;
                        $codes->total = $debit + $credit;

                        $account_codes[$codes->acctcode][] = (object) [
                            'credit' => $credit,
                            'debit' => $debit,
                            'total' => $codes->total,
                        ];
                    }

                    $body[] = $pcv_details;
                }
            }

            // SUMMARY
            $sumbody = [];
            $totaldebit = 0;
            $totalcredit = 0;

            foreach ($account_codes as $key => $data) {
                $acctcode = trim($key);
                $tCashAcct = DB::connection('tfinance')
                    ->table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->first();

                if (empty($tCashAcct)) {
                    $acctname = CentralCOA::where('acctcode', $acctcode)
                        ->where('eg_group', $company == 'EGMPC' ? 'GARDENS' : $company)
                        ->value('acctname');
                    $acctname = !$acctname ? "NOT DEFINED" : trim($acctname);

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $new_rrf, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? 0 : floatval($cash1);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);

            $head = (object) [
                'dvnumber' => $dvnumber,
                'draft' => '',
                'company' => $company,
                'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
                'covered_period' => '',
                'branch' => $branch_details,
                'rrfnum' => $new_rrf,
                'period_covered' => date('F d, Y'),
                'type' => 'DV No. ' . $dvnumber
            ];

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
                [
                    'header' => $head,
                    'body' => $body,
                    'final' => $sumbody,
                    'signatories' => $signatories
                ]
            )->setPaper('letter', 'landscape');

            return $pdf->stream($pcvfile);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error generating PDF: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST2.PHP --- POST
    public function post2(Request $request)
    {
        $brcode = $request->BrCode;
        $tmprrfnumber = $request->rrfnumber;
        $encoded = (string) $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);
        $company = $branch_details->Company ?? "";
        $mydb = $branch_details->mydb ?? "";
        $vpcode = '';
        $rfvcode = '';
        // default
        $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);

        $empname = $this->pcvHelper->getEmployeeName((int) $request->EmpId)->empname;

        try {
            DB::connection('tfinance')->beginTransaction();

            $rrfnumber = $this->pcvHelper->getNextSeries($brcode);

            $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $tmprrfnumber, 1, $mydb, $company);

            $totaldebit = 0;
            $totalcredit = 0;

            foreach ($acctcodes as $acc) {
                $acctcode = trim($acc['acctcode']);

                $tCashAcct = CashAccounts::where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (!$tCashAcct) {
                    $acctname = CentralCOA::where('acctcode', $acctcode)
                        ->where('eg_group', $company == 'EGMPC' ? 'GARDENS' : $company)
                        ->value('acctname');

                    $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $tmprrfnumber, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                }
            }


            //rfv amount
            $rfvAmt = PCVHead::leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
                ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                ->where('tpcvhead.brcode', $brcode)
                ->where('acctname', 'REVOLVING FUND')
                ->where('tpcvhead.rrfnum', $tmprrfnumber)
                ->first();

            $cash1 = $rfvAmt->sumcredit;

            // TO RFV
            if ($company == 'CREMATORY') {
                $newrfv = 0;
            } else {
                $maxnum = DB::connection('tfinance')
                    ->table('TFINANCE.dbo.tRfvHead')
                    ->where('brcode', $brcode)
                    ->max('rfvnum');

                if (empty($maxnum))  $newrfv = 1;
                else $newrfv = intval($maxnum) + 1;
            }

            if ($newrfv > 0) {
                // INSERTION
                RFVHead::create([
                    'rfvnum'      => $newrfv,
                    'rfvdate'     => date("m/d/Y H:i"),
                    'rfvamount'   => $cash1,
                    'recipient'   => $empname,
                    'particular'  => 'Replenishment of Petty Cash RRF #' . $rrfnumber,
                    'brcode'      => $brcode,
                    'posted'      => 0,
                    'cancelled'   => 0,
                    'remarks'     => 'PCV',
                    'addedby'     => $encoded,
                    'editedby'    => $encoded,
                ]);

                $totaldr = 0;
                $totalcr = 0;

                foreach ($acctcodes as $acc) {
                    $acctcode = trim($acc['acctcode']);

                    $acctname = DB::connection('tfinance')->table("$mydb.dbo.lbCoA")
                        ->where('acctcode', $acctcode)
                        ->value('acctname');

                    $acctname = $acctname ? $acctname : "NOT DEFINED";

                    $debit = $credit = 0;

                    $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $brcode)
                        ->where('tpcvbody.acctcode', $acctcode)
                        ->whereIn('tpcvhead.rrfnum', [$tmprrfnumber])
                        ->selectRaw('SUM(tpcvbody.debit) as sumdebit, SUM(tpcvbody.credit) as sumcredit')
                        ->first();

                    $debit = !empty($totals) ? round(floatval($totals->sumdebit), 2) : 0;
                    $credit = !empty($totals) ? round(floatval($totals->sumcredit), 2) : 0;

                    $totaldr += $debit;
                    $totalcr += $credit;

                    // add rfv body
                    RFVBody::create([
                        'rfvnum'    => $newrfv,
                        'acctcode'  => $acctcode,
                        'acctname'  => $acctname,
                        'paidto'    => '',
                        'tin'       => '',
                        'details'   => '',
                        'gross'     => 0,
                        'debit'     => $debit,
                        'credit'    => $credit,
                        'brcode'    => $brcode,
                    ]);
                }

                // 100 100-02-54
                $totalvp = $totaldr - $totalcr;

                RFVBody::create([
                    'rfvnum'    => $newrfv,
                    'acctcode'  => $rfvcode,
                    'acctname'  => 'REVOLVING FUND',
                    'paidto'    => '',
                    'tin'       => '',
                    'details'   => '',
                    'gross'     => 0,
                    'debit'     => 0,
                    'credit'    => $totalvp,
                    'brcode'    => $brcode,
                ]);
            }

            PCVHead::where('brcode', $brcode)
                ->where('rrfnum', $tmprrfnumber)
                ->update([
                    'rrfnum' => $rrfnumber,
                    'posted' => 1,
                    'rfvnum' => $newrfv,
                    'printed' => 1,
                ]);

            // RRF history
            PCVRRF::where('brcode', $brcode)
                ->where('rrfnumber', $tmprrfnumber)
                ->update(['rrfnumber' => $rrfnumber]);

            DB::connection('tfinance')->commit();

            return response()->json([
                'message' => 'Successfully saved.',
                'dvnumber' => '',
                'rrfnumber' => $rrfnumber
            ], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error processing request: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST2.PHP --- PRINT
    public function print2(Request $request)
    {
        set_time_limit(0);

        try {
            $temp_rrfnumber = $request->rrfnumber;
            $brcode = $request->BrCode;
            $signatories = [];

            $branch_details = $this->pcvHelper->getBranchDetails($brcode);
            $company = $branch_details->Company ?? "";
            $mydb = $branch_details->mydb ?? "";

            $brcodeNum = (int) trim($brcode);
            $type = ($brcodeNum >= 600 && $brcodeNum <= 699) ? 1 : 0;

            $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $temp_rrfnumber, $type, $mydb, $company);

            if (count($acctcodes) == 0) {
                return response()->json(['error' => 'No valid account codes found.'], 404);
            }

            $rrfnumber = $request->rrfnumber;

            $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);
            $this->pcvHelper->getRRFDetails($brcode, $rrfnumber, $signatories);

            $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

            $pcv_details = PCVHead::where('brcode', $brcode)
                ->where('rrfnum', $temp_rrfnumber)
                ->orderBy('pcvnum')
                ->orderBy('pcvdate')
                ->pluck('pcvnum');

            if (count($pcv_details) == 0) {
                return response()->json(['message' => 'No such record found!'], 404);
            }

            if (count($pcv_details) > 0) {

                foreach ($pcv_details as &$pcvnum) {
                    $pcvnum = intval($pcvnum);

                    $result = PCVHead::selectRaw(
                        'rfvnum,
                        pcvnum,
                        pcvamount,
                        RTRIM(payee) as payee,
                        RTRIM(particular) as particular'
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->orderBy('pcvnum')
                        ->orderBy('pcvdate')
                        ->first();

                    $pcvamt = round(floatval($result->pcvamount), 2);
                    $particular = (trim($result->particular));
                    $payee1 = explode("|", trim($result->payee));
                    $payee = $payee1[0];

                    // REMOVE TIN
                    $posbracket = stripos($payee, "[");
                    if ($posbracket > 0) {
                        $payee = substr($payee, 0, $posbracket);
                    }

                    $result->pcvamount = $pcvamt;
                    $result->particular = $particular;
                    $result->payee = $payee;

                    $result->details = PCVBody::select(
                        'acctcode',
                        DB::raw('SUM(debit) as dr'),
                        DB::raw('SUM(credit) as cr'),
                        DB::raw('SUM(credit) + SUM(debit) as total')
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->groupBy('acctcode')
                        ->get();

                    foreach ($result->details as &$codes) {
                        $acctcode = trim($codes->acctcode);
                        $debit = round(floatval($codes->dr), 2);
                        $credit = round(floatval($codes->cr), 2);

                        $codes->debit = $debit;
                        $codes->credit = $credit;
                        $codes->total = $debit + $credit;

                        // $account_codes[$codes->acctcode][] = (object) [
                        //     'credit' => $credit,
                        //     'debit' => $debit,
                        //     'total' => $codes->total,
                        // ];
                    }

                    $body[] = $result;
                }
            }


            // SUMMARY
            $sumbody = [];
            $totaldebit = 0;
            $totalcredit = 0;

            $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $temp_rrfnumber, 1, $mydb, $company);

            if (count($acctcodes) > 0) {

                foreach ($acctcodes as $acc) {
                    $acctcode = trim($acc['acctcode']);;

                    $cash_accounts = DB::connection('tfinance')->table('tCashAccts')
                        ->where('acctcode', $acctcode)
                        ->where('brcode', $brcode)
                        ->get();

                    if (count($cash_accounts) == 0) {
                        $acctname = CentralCOA::where('acctcode', $acctcode)
                            ->where('eg_group', $company == 'EGMPC' ? 'GARDENS' : $company)
                            ->value('acctname');
                        $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                        $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $temp_rrfnumber, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                    }
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? 0 : floatval($cash1);

            // To RFV
            if ($company == 'CREMATORY') {
                $newrfv = 0;
            } else {
                $rfvNumber = PCVHead::where('brcode', $brcode)
                    ->where('rrfnum', $temp_rrfnumber)
                    ->select('rfvnum')
                    ->first();

                $newrfv = $rfvNumber ? intval($rfvNumber->rfvnum) : 1;
            }

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);

            $head = (object) [
                'branch' => $branch_details,
                'rrfnum' => $rrfnumber,
                'period_covered' => date('F d, Y'),
                'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
                'draft' => '',
                'dvnumber' => '',
                'covered_period' => '',
                'company' => $company,
                'type' => $company != 'CREMATORY' ? 'RFV No. ' . $newrfv : ''
            ];

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
                [
                    'header' => $head,
                    'body' => $body,
                    'final' => $sumbody,
                    'signatories' => $signatories
                ]
            )->setPaper('letter', 'landscape');

            return $pdf->stream($pcvfile);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error generating PDF: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST3.PHP --- PRINT
    public function print3(Request $request)
    {
        set_time_limit(0);

        try {

            $mybrcode = trim($request->mybrcode);
            $brcode = trim($request->brcode);
            $rrfnumber = trim($request->rrfnumber);
            $signatories = [];

            $branch_details = $this->pcvHelper->getBranchDetails($brcode);
            $company = $branch_details->Company ?? "";
            $mydb = $branch_details->mydb ?? "";

            $acctcodes = PCVHead::leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
                ->where('tpcvhead.cancelled', 0)
                ->where('tpcvhead.brcode', $brcode)
                ->where('tpcvhead.rrfnum', $rrfnumber)
                ->where(function ($query) use ($company) {
                    $query->where('debit', '<>', 0)
                        ->orWhereNotIn('acctcode', function ($sub) use ($company) {
                            $sub->select('acctcode')
                                ->from('lbcashaccts')
                                ->where(function ($w) use ($company) {
                                    $w->whereNull('company')->orWhere('company', $company);
                                });
                        });
                })
                ->distinct()
                ->pluck('acctcode');

            if (count($acctcodes) <= 0) {
                return response()->json(['message' => 'No such record on file!'], 404);
            }

            $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);
            $this->pcvHelper->getRRFDetails($brcode, $rrfnumber, $signatories);

            $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

            $newrfv = "";
            $results = PCVHead::select('pcvnum', 'pcvamount', 'payee', 'particular', 'rfvnum')
                ->where('brcode', $brcode)
                ->where('rrfnum', $rrfnumber)
                ->orderBy('pcvnum')
                ->orderBy('pcvdate')
                ->get();

            if ($results->isEmpty()) {
                return response()->json(['message' => 'No such record on file!'], 404);
            }

            $newrfv = $results[0]->rfvnum ?? "";

            foreach ($results as $result) {
                $pcvnum = $result->pcvnum;
                $particular = trim($result->particular);
                $pcvamt = round(floatval($result->pcvamount), 2);
                $payee1 = explode("|", trim($result->payee));
                $payee = $payee1[0];

                //-- Remove TIN
                $posbracket = stripos($payee, "[");
                if ($posbracket > 0) {
                    $payee = substr($payee, 0, $posbracket);
                }

                $result->pcvamount = $pcvamt;
                $result->particular = $particular;
                $result->payee = $payee;

                $result->details = PCVBody::select(
                    'acctcode',
                    DB::raw('SUM(debit) as debit'),
                    DB::raw('SUM(credit) as credit')
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->groupBy('acctcode')
                    ->get();


                foreach ($result->details as $codes) {
                    $acctcode = trim($codes->acctcode);
                    $debit = round(floatval($codes->debit), 2);
                    $credit = round(floatval($codes->credit), 2);

                    $codes->debit = $debit;
                    $codes->credit = $credit;
                    $codes->total = $debit + $credit;

                    $account_codes[$codes->acctcode][] = (object) [
                        'credit' => $credit,
                        'debit' => $debit,
                        'total' => $codes->total,
                    ];
                }

                $body[] = $result;
            }

            //-- SUMMARY
            $sumbody = [];
            $totaldebit = 0;
            $totalcredit = 0;

            foreach ($acctcodes as $item) {
                $acctcode = trim($item);
                $cash_accounts = DB::connection('tfinance')->table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (!empty($cash_accounts)) {
                    $acctname = CentralCOA::where('acctcode', $acctcode)
                        ->where('eg_group', $company == 'EGMPC' ? 'GARDENS' : $company)
                        ->value('acctname');
                    $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $rrfnumber, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? 0 : floatval($cash1);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);

            $type = '';
            if ($company != 'CREMATORY') {
                if ($mybrcode == "001") $type = 'DV No. ' . $newrfv;
                else  $type = 'RFV No. ' . $newrfv;
            }

            $head = (object) [
                'rrfnum' => $rrfnumber,
                'company' => $company,
                'branch' => $branch_details,
                'period_covered' => date('F d, Y'),
                'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
                'draft' => '',
                'dvnumber' => '',
                'covered_period' => '',
                'type' => $type,
            ];

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
                [
                    'header' => $head,
                    'body' => $body,
                    'final' => $sumbody,
                    'signatories' => $signatories
                ]
            )->setPaper('letter', 'landscape');

            return $pdf->stream($pcvfile);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error generating PDF: ' . $e->getMessage()], 500);
        }
    }
}
