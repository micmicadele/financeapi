<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\UsersController;
use App\Models\CashAccounts;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Treasury\PCVRRF;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class PCVController extends Controller
{
    private $libraries;
    private $pcvHelper;
    private $auth;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->pcvHelper = new PCVHelperCtrl();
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

    public function pcvByBranchMonthYear($brcode, $month, $year)
    {
        set_time_limit(0);

        $date = date('Y-m-d');

        $pcv_datas =  PCVHead::where('brcode', $brcode)
            ->where('pcvdate', $date)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();

        foreach ($pcv_datas as $pcv) {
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
        set_time_limit(0);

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

    public function create($br_code)
    {
        $latest_pcvnum = $this->pcvHelper->getPCVNumber($br_code);
        return response()->json(['pcvnumber' => $latest_pcvnum]);
    }

    public function savePCV(Request $request)
    {
        try {
            DB::connection('tfinance')->beginTransaction();

            // get pcv number
            $latest_pcvnum = $this->pcvHelper->getPCVNumber($request->brcode);

            $horrf = 0;
            $horfv = 0;

            $checkedby = explode('|', $request->checkedby);
            $auditedby = explode('|', $request->auditedby);
            $approvedby = explode('|', $request->approvedby);

            $preparedby = trim($request->preparedby) . "|" . trim($request->prepared_pos);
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

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'PCV saved successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Error saving PCV: ' . $e->getMessage()], 500);
        }
    }

    public function edit($brcode, $pcvnum)
    {
        $pcv = PCVHead::where('pcvnum', $pcvnum)
            ->where('brcode', $brcode)
            ->first();

        if (!$pcv) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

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

        $this->pcvHelper->identifyCodeByCompany($request->company, $vpcode, $rfvcode);

        try {
            DB::beginTransaction();

            $pcv_head = PCVHead::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->first();

            if (!$pcv_head) {
                return response()->json(['message' => 'PCV not found'], 404);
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
            $checkedby = explode('|', $request->checkedby);
            $auditedby = explode('|', $request->auditedby);
            $approvedby = explode('|', $request->approvedby);

            $preparedby = trim($request->preparedby) . "|" . trim($request->prepared_pos);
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
                    ->whereNotIn('acctcode', function ($query) {
                        $query->select('acctcode')->from('lbcashaccts');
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

            DB::commit();

            return response()->json(['message' => 'PCV updated successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error updating PCV: ' . $e->getMessage()], 500);
        }
    }

    // PCV_PRINT.PHP
    public function printPCV(Request $request)
    {
        set_time_limit(0);

        $brcode = $request->brcode;
        $pcvnum = $request->pcvnumber;

        $head = PCVHead::where('brcode', $brcode)
            ->where('pcvnum', $pcvnum)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 400);
        }

        $head->branch = $this->libraries->getBranchDetails(trim($brcode));

        $signatories = $this->pcvHelper->getSignatories($brcode, $pcvnum);

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('pcvnum', $pcvnum)
            ->where('brcode', $brcode)
            ->get();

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
        $rrfnumber = (string) $request->EmpId . date("mdYHis");
        $pcvnums = is_array($request->pcvnumbers) ? $request->pcvnumbers :
            explode(',', $request->pcvnumbers);

        $signatories = $this->pcvHelper->getRRFSignatories($request->brcode, $request->EmpId);

        $prevrrf_details = PCVHead::where('brcode', $request->brcode)
            ->whereIn('pcvnum', $pcvnums)
            ->first();

        try {
            DB::beginTransaction();

            PCVHead::where('brcode', $request->brcode)
                ->whereIn('pcvnum', $pcvnums)
                ->update(['rrfnum' => $rrfnumber]);

            PCVRRF::where('brcode', $request->brcode)
                ->where('rrfnumber', $prevrrf_details->rrfnum)
                ->delete();

            PCVHead::where('brcode', $request->brcode)
                ->whereIn('pcvnum', $request->pcvnumbers)
                ->update(['rrfnum' => $rrfnumber]);

            PCVRRF::create([
                'brcode'     => $request->brcode,
                'rrfnumber'  => $rrfnumber,
                'preparedby' => $signatories['preparedBy']['name'],
                'checkedby'  => $signatories['checkedBy']['name'],
                'notedby'    => $signatories['notedBy']['name'],
            ]);

            DB::commit();

            return response()->json([
                'temp_rrfnumber' => $rrfnumber,
                'message' => 'Petty Cash Voucher(s) posted successfully'
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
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
            $temp_rrfnumber = $request->temp_rrfnumber;

            $rrf_row = PCVRRF::where('rrfnumber', $temp_rrfnumber)
                ->where('brcode', $brcode)
                ->first();

            if (!$rrf_row) {
                return response()->json(['message' => 'RRF number not found.'], 404);
            }

            $rrfnumber = $rrf_row->rrfnumber;

            $pcvnums = is_array($pcvnumbers) ? $pcvnumbers : explode(',', $pcvnumbers);
            $pcvfile = "rrfno_{$temp_rrfnumber}_{$brcode}.pdf";

            $head = (object) [];

            $signatories = $this->pcvHelper->getRRFSignatories($brcode, $empid);

            $branch_details = $this->libraries->getBranchDetails(trim($brcode));
            $head->rrfnum = $rrfnumber;
            $head->company = $branch_details->Company;
            $head->branch = $branch_details;
            $head->logo_size = $branch_details ? trim($branch_details->logo_size) : "";
            $mydb = $branch_details ? strtoupper(trim($branch_details->mydb)) : "";

            $rows = 0;

            for ($i = 0; $i < count($pcvnums); $i++) {

                if ($pcvnums[$i] == "") {
                    continue;
                }

                $rows += 1;
                $pcvnum = intval($pcvnums[$i]);

                $pcv_head = PCVHead::selectRaw('
                    pcvnum,
                    pcvamount,
                    RTRIM(payee) as payee,
                    RTRIM(particular) as particular
                ')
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
                        DB::raw('SUM(debit) + SUM(credit) as total')
                    )
                        ->where('brcode', $brcode)
                        ->where('pcvnum', $pcvnum)
                        ->groupBy('acctcode')
                        ->get();

                    foreach ($pcv_head->details as $codes) {
                        $acctcode = trim($codes->acctcode);

                        $account_codes[$codes->acctcode][] = (object) [
                            'credit' => $codes->credit,
                            'debit' => $codes->debit,
                        ];
                    }

                    $body[] = $pcv_head;
                }
            }

            $sumbody = [];

            foreach ($account_codes as $key => $data) {
                $acctcode = trim($key);

                $tCashAcct = DB::table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->first();

                if (empty($tCashAcct)) {
                    $acctname = DB::table("$mydb.dbo.lbCoA")
                        ->where('acctcode', $acctcode)
                        ->value('acctname');
                    $acctname = !$acctname ? "NOT DEFINED" : trim($acctname);

                    $this->pcvHelper->getPCVBodyTotal('pcv', $brcode, $pcvnums, $acctcode, $acctname, $sumbody);
                }
            }

            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.pre-post',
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

    // OLD PRE PRINT
    public function prePrint12($brcode, $empid, $pcvnumbers)
    {
        set_time_limit(0);

        $rrfnumber = PCVRRF::where('rrfnumber', 'LIKE',   $empid . '%')
            ->where('brcode', $brcode)
            ->orderBy('rrfnumber', 'DESC')
            ->first()->rrfnumber;

        $pcvnums = is_array($pcvnumbers) ? $pcvnumbers : explode(',', $pcvnumbers);
        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

        $head = (object) [];
        $signatories = $this->pcvHelper->getRRFSignatories($brcode, $empid);

        $branch_details = $this->libraries->getBranchDetails(trim($brcode));
        $head->rrfnum = $rrfnumber;
        $head->branch = $branch_details;
        $head->logo_size = $branch_details ? trim($branch_details->logo_size) : "";
        $mydb = $branch_details ? strtoupper(trim($branch_details->mydb)) : "";

        $acctcodes = PCVHead::select('acctcode')
            ->leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
            ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->whereIn('tpcvhead.pcvnum', $pcvnums)
            ->whereNotIn('acctcode', function ($query) use ($mydb) {
                $query->select('acctcode')->from("$mydb.dbo.lbcashaccts");
            })
            ->distinct()
            ->get();

        $mytable = array(array());

        //-- Table header
        $mytable[0][0] = "PCV No.";
        $mytable[0][1] = "AMOUNT";
        $mytable[0][2] = "PAYEE";
        $mytable[0][3] = "PARTICULARS";
        //-- Column total
        $mytable[1000][0] = "TOTAL";
        $cols = 3;
        foreach ($acctcodes as $data) {
            $cols += 1;
            $acctcode = trim($data->acctcode);
            $mytable[0][$cols] = $acctcode;
            $mytable[1000][$cols] = "";
        }

        //-- Table body
        $rows = 0;
        $pcvtotal = 0;
        for ($i = 0; $i < count($pcvnums); $i++) {
            if ($pcvnums[$i] != "") {
                $rows += 1;
                $pcvnum = intval($pcvnums[$i]);

                $pcv_head = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->where('tpcvhead.pcvnum', $pcvnum)
                    ->get();

                if (!empty($pcv_head)) {
                    $pcvamt = round(floatval($pcv_head[0]->pcvamount), 2);
                    $payee1 = explode("|", trim($pcv_head[0]->payee));
                    $payee = $payee1[0];
                    $particular = trim($pcv_head[0]->particular);

                    $posbracket = stripos($payee, "[");
                    if ($posbracket > 0) {
                        $payee = substr($payee, 0, $posbracket);
                    }

                    // Initialize array
                    for ($j = 0; $j <= $cols; $j++) {
                        $mytable[$rows][$j] = "";
                    }

                    foreach ($pcv_head as $data) {
                        $acctcode = trim($data->acctcode);
                        $amount = round(floatval($data->debit), 2) +
                            round(floatval($data->credit), 2);
                        $acctkey = array_search($acctcode, $mytable[0]);

                        $oldval = round(floatval(str_replace(",", "", $mytable[$rows][$acctkey])), 2);
                        $mytable[$rows][$acctkey] = floatval($amount + $oldval, 2);
                        $mytable[1000][$acctkey] = round(floatval($mytable[1000][$acctkey]), 2) + $amount;
                    }

                    $pcvtotal += $pcvamt;
                    $mytable[1000][3] = '';
                    $mytable[1000][2] = '';
                    $mytable[1000][1] = $pcvtotal;
                    $mytable[1000][0] = "TOTAL";
                    $mytable[$rows][0] = $pcvnum;
                    $mytable[$rows][1] = floatval($pcvamt, 2);
                    $mytable[$rows][2] = $payee;
                    $mytable[$rows][3] = $particular;
                }
            }
        }

        // SUMMARY
        $sumbody = [];

        foreach ($acctcodes as $accounts) {
            $acctcode = trim($accounts['acctcode']);

            $tCashAcct = DB::table('TFINANCE.dbo.tCashAccts')
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->first();
            if (empty($tCashAcct)) {
                $acctname = DB::table("$mydb.dbo.lbCoA")
                    ->where('acctcode', $acctcode)
                    ->value('acctname');
                $acctname = !$acctname ? "NOT DEFINED" : trim($acctname);

                $this->pcvHelper->getPCVBodyTotal('pcv', $brcode, $pcvnums, $acctcode, $acctname, $sumbody);
            }
        }

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.pre-post1',
            [
                'header' => $head,
                'mytable' => $mytable,
                'cols' => $cols,
                'sumbody' => $sumbody,
                'signatories' => $signatories,
                'norows' => count($acctcodes) < 10 ? 10 : count($acctcodes)
            ]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    // PCV_POST_HO.PHP --- POST
    public function postHeadOffice(Request $request)
    {
        $brcode = $request->brcode;
        $encoded = (string) $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $empname = $this->pcvHelper->getEmployeeName((int) $request->EmpId)->empname ?? '';
        $branch_details = $this->pcvHelper->getBranchDetails($brcode);

        $company = $branch_details->company ?? "";

        if ($company == "MORTUARY") {
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $vpcode = "200 200";
        } else {
            $vpcode = "200 100";
        }

        try {
            DB::beginTransaction();

            $max = DVHead::where('brcode', $brcode)
                ->selectRaw('MAX(LEFT(RTRIM(dvnumber), 8)) as maxnum')
                ->value('maxnum');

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
                'particulars' => 'Replenishment of Petty Cash',
                'rpcfnumber'  => $rrfnumber,
                'rrfnumber'   => 0,
                'encoded'     => $encoded,
                'edited'      => $encoded,
                'remarks'     => 'FROM PCV',
            ]);

            $totaldr = 0;
            $totalcr = 0;

            if (!empty($acctcodes)) {
                foreach ($acctcodes as $account) {
                    $acctcode = trim($account->acctcode);

                    $acct_details =  PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();

                    $acctname = empty($acct_details) ? "" : trim($acct_details->acctnamee);

                    $pcv = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $brcode)
                        ->where('tpcvhead.rrfnum', $rrfnumber)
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
                ->where('rrfnum', $rrfnumber)
                ->update([
                    'posted'  => 1,
                    'rfvnum'  => $newrfv,
                    'rrfnum'  => $rrfnumber,
                    'printed' => 1,
                ]);

            PCVRRF::where('brcode', $brcode)
                ->where('rrfnumber', $rrfnumber)
                ->where('remarks', 'HO')
                ->update(['rrfnumber' => $rrfnumber]);

            DB::commit();

            return response()->json(['message' => 'Successfully saved.', 'dvnumber' => $newdv]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // PCV_POST_HO.PHP --- PRINT
    public function printHeadOffice(Request $request)
    {
        set_time_limit(0);

        $temp_rrfnumber = $request->rrfnumber;
        $dvnumber = $request->dvnumber;
        $brcode = $request->BrCode;

        $exist = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $temp_rrfnumber)
            ->whereNotIn('acctcode', function ($query) use ($brcode) {
                $query->select('acctcode')->from('tcashaccts')->where('brcode', $brcode);
            })
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->distinct()
            ->first();

        if (empty($exist)) {
            return response()->json(['message' => 'No such record on file!'], 404);
        }

        $new_rrf = $this->pcvHelper->getNextSeries($brcode);

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);

        $company = $branch_details->company ?? "";

        if ($company == "MORTUARY") {
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $vpcode = "200 200";
        } else {
            $vpcode = "200 100";
        }

        $signatories = [];

        $this->pcvHelper->getRRFDetails($brcode, $temp_rrfnumber, $signatories);

        $pcvfile = "rrfno_" . $new_rrf . "_" . $brcode . ".pdf";

        $pcv_details = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', $temp_rrfnumber)
            ->orderBy('pcvnum')
            ->orderBy('pcvdate')
            ->pluck('pcvnum');


        $disbody = [];
        $sumbody = [];

        if (count($pcv_details) > 0) {
            $rows = 0;
            $pcvtotal = 0;

            foreach ($pcv_details as $pcvnum) {
                $rows += 1;
                $pcvnum = intval($pcvnum);

                $pcv_details = PCVHead::select('pcvamount', 'payee', 'particular', 'rfvnum')
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->orderBy('pcvnum')
                    ->orderBy('pcvdate')
                    ->first();

                $pcvamt = round(floatval($pcv_details->pcvamount), 2);
                $particular = trim($pcv_details->particular);
                $payee1 = explode("|", trim($pcv_details->payee));
                $payee = $payee1[0];

                $posbracket = stripos($payee, "[");
                if ($posbracket > 0) {
                    $payee = substr($payee, 0, $posbracket);
                }

                $pcvtotal += $pcvamt;

                $sum_pcvbody = PCVBody::select(
                    'acctcode',
                    DB::raw('SUM(debit) as dr'),
                    DB::raw('SUM(credit) as cr')
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->groupBy('acctcode')
                    ->get();

                $arr_acctcode = [];
                $arr_debit = [];
                $arr_credit = [];

                if (!empty($sum_pcvbody)) {
                    $sub_debit = 0;
                    $sub_credit = 0;

                    foreach ($sum_pcvbody as $data) {
                        $acctcode = trim($data->acctcode);
                        $debit = round(floatval($data->dr), 2);
                        $credit = round(floatval($data->cr), 2);
                        $sub_debit += $debit;
                        $sub_credit += $credit;

                        $debit = $debit > 0 ? floatval($debit) : 0;
                        $credit = $credit > 0 ? floatval($credit) : 0;

                        array_push($arr_acctcode,  $acctcode ?? "");
                        array_push($arr_debit,  $debit ?? 0);
                        array_push($arr_credit,  $credit ?? 0);
                    }
                }

                $disbody[] = [
                    'pcvnum' => $pcvnum,
                    'pcvamt' => $pcvamt,
                    'particular' => $particular,
                    'payee' => $payee,
                    'acctcode' => $arr_acctcode,
                    'debit' => $arr_debit,
                    'credit' => $arr_credit,
                ];
            }
        }

        // SUMMARY
        $sumrowcnt = 0;
        $totaldebit = 0;
        $totalcredit = 0;
        $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $temp_rrfnumber, 1);

        if (count($acctcodes) > 0) {
            $sumrowcnt = 0;

            foreach ($acctcodes as $acctcode) {
                $acctcode = trim($acctcode);

                $cash_accounts = DB::table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($cash_accounts) <= 0) {
                    $account = PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();
                    $acctname = !$account ? "" : trim($account->acctname);

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $temp_rrfnumber, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? 0 : floatval($cash1);
            $ctotaldebit = $totaldebit == 0 ? 0 : floatval($totaldebit);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);
        }

        $header = [
            'dvnumber' => $dvnumber,
            'draft' => '',
            'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
            'covered_period' => '',
            'branch_details' => $branch_details,
            'rrfnum' => $new_rrf,
            'period_covered' => date('F d, Y'),
            'type' => 'DV No. ' . $dvnumber
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
            ['header' => $header, 'body' => $disbody, 'summary' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    // PCV_POST2.PHP --- POST
    public function post2(Request $request)
    {
        $brcode = $request->BrCode;
        $tmprrfnumber = $request->rrfnumber;
        $encoded = (string) $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);
        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        // default
        $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);

        $empname = $this->pcvHelper->getEmployeeName((int) $request->EmpId)->empname;

        try {
            DB::beginTransaction();

            $rrfnumber = $this->pcvHelper->getNextSeries($brcode);

            $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $tmprrfnumber, 1);

            $totaldebit = 0;
            $totalcredit = 0;

            foreach ($acctcodes as $acctcode) {
                $acctcode = trim($acctcode);

                $tCashAcct = CashAccounts::where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (!$tCashAcct) {
                    $acctname = DB::table("$mydb.dbo.lbCoA")
                        ->where('acctcode', $acctcode)
                        ->value('acctname');
                    $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $tmprrfnumber, $acctcode, $acctname, $sumbody);
                }
            }

            $cash1 = $totaldebit - $totalcredit;

            // TO RFV
            if ($company == 'CREMATORY') {
                $newrfv = 0;
            } else {
                $maxnum = DB::table('TFINANCE.dbo.tRfvHead')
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
                    'particular'  => 'Replenishment of Petty Cash',
                    'brcode'      => $brcode,
                    'posted'      => 0,
                    'cancelled'   => 0,
                    'remarks'     => 'PCV',
                    'addedby'     => $encoded,
                    'editedby'    => $encoded,
                ]);

                $totaldr = 0;
                $totalcr = 0;

                if (count($acctcodes) > 0) {
                    foreach ($acctcodes as $data) {
                        $acctcode = trim($data['acctcode']);
                        $acctname = DB::table("$mydb.dbo.lbCoA")
                            ->where('acctcode', $acctcode)
                            ->value('acctname');
                        $acctname = $acctname ? $acctname : "NOT DEFINED";

                        $debit = $credit = 0;

                        $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                        })
                            ->where('tpcvhead.brcode', $brcode)
                            ->where('acctcode', $acctcode)
                            ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                            ->whereIn('tpcvhead.rrfnum', $tmprrfnumber)
                            ->first();

                        $debit = !empty($totals->sumdebit) ? round(floatval($totals->sumdebit), 2) : 0;
                        $credit = !empty($totals->sumcredit) ? round(floatval($totals->sumcredit), 2) : 0;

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

            DB::commit();

            return response()->json(['message' => 'Request processed successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error processing request: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST2.PHP --- PRINT
    public function print2(Request $request)
    {
        set_time_limit(0);

        $temp_rrfnumber = $request->rrfnumber;
        $brcode = $request->BrCode;

        $sumbody = [];

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);

        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $temp_rrfnumber, 0, $mydb);

        if (empty($acctcodes)) {
            return response()->json(['error' => 'No valid account codes found.'], 404);
        }

        $rrfnumber = $this->pcvHelper->getNextSeries($brcode);

        $this->pcvHelper->identifyCodeByCompany($company, $vpcode, $rfvcode);

        $signatories = [];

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

        $disbody = [];

        if (count($pcv_details) > 0) {
            $rows = 0;
            $pcvtotal = 0;

            foreach ($pcv_details as $pcvnum) {
                $rows += 1;
                $pcvnum = intval($pcvnum);

                $result = PCVHead::select('pcvamount', 'payee', 'particular', 'rfvnum')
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

                $pcvtotal += $pcvamt;

                $results = PCVBody::select(
                    'acctcode',
                    DB::raw('SUM(debit) as dr'),
                    DB::raw('SUM(credit) as cr')
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->groupBy('acctcode')
                    ->get();

                $arr_acctcode = [];
                $arr_debit = [];
                $arr_credit = [];

                if (!empty($sum_pcvbody)) {
                    $sub_debit = 0;
                    $sub_credit = 0;

                    foreach ($results as $item) {
                        $acctcode = trim($item->acctcode);
                        $debit = round(floatval($item->dr), 2);
                        $credit = round(floatval($item->cr), 2);
                        $amtchk = $debit + $credit;
                        $sub_debit += $debit;
                        $sub_credit += $credit;

                        $debit = $debit > 0 ? floatval($debit) : '';
                        $credit = $credit > 0 ? floatval($credit) : '';

                        array_push($arr_acctcode,  $acctcode ?? "");
                        array_push($arr_debit,  $debit ?? 0);
                        array_push($arr_credit,  $credit ?? 0);
                    }
                }

                $disbody[] = [
                    'pcvnum' => $pcvnum,
                    'pcvamt' => $pcvamt,
                    'particular' => $particular,
                    'payee' => $payee,
                    'acctcode' => $arr_acctcode,
                    'debit' => $arr_debit,
                    'credit' => $arr_credit,
                ];
            }
        }

        // SUMMARY
        $sumrowcnt = 0;
        $totaldebit = 0;
        $totalcredit = 0;

        $acctcodes = $this->pcvHelper->getAcctcodes($brcode, $temp_rrfnumber, 1);

        if (count($acctcodes) > 0) {
            $sumrowcnt = 0;
            $sumbody = [];

            foreach ($acctcodes as $acctcode) {
                $acctcode = trim($acctcode);

                $cash_accounts = DB::table('TFINANCE.dbo.tCashAccts')
                    ->where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($cash_accounts) <= 0) {
                    $acctname = DB::table("$mydb.dbo.lbCoA")
                        ->where('acctcode', $acctcode)
                        ->value('acctname');
                    $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                    $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $temp_rrfnumber, $acctcode, $acctname, $sumbody);
                }
            }
        }


        $cash1 = $totaldebit - $totalcredit;
        $ccredit = $cash1 == 0 ? 0 : floatval($cash1);
        $ctotaldebit = $totaldebit == 0 ? 0 : floatval($totaldebit);

        // To RFV
        if ($company == 'CREMATORY') {
            $newrfv = 0;
        } else {
            $maxnum = DB::table('TFINANCE.dbo.tRfvHead')
                ->where('brcode', $brcode)
                ->max('rfvnum');

            if (empty($maxnum))  $newrfv = 1;
            else $newrfv = intval($maxnum) + 1;
        }

        array_push($sumbody, [
            'acctcode' => $vpcode,
            'acctname' => 'VOUCHERS PAYABLE',
            'debit' => 0,
            'credit' => $ccredit,
        ]);

        if ($company != 'CREMATORY') {
            array_push($sumbody, [
                'acctcode' => "RFV NO. $newrfv",
                'acctname' => "",
                'debit' => 0,
                'credit' => 0,
            ]);
        }

        $head = [
            'branch_details' => $branch_details,
            'rrfnum' => $rrfnumber,
            'period_covered' => date('F d, Y'),
            'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
            'draft' => '',
            'dvnumber' => '',
            'covered_period' => '',
            'type' => $company != 'CREMATORY' ? 'RFV No. ' . $newrfv : ''
        ];

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
            ['header' => $head, 'body' => $disbody, 'summary' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    // PCV_POST3.PHP --- PRINT
    public function print3(Request $request)
    {
        set_time_limit(0);

        $mybrcode = trim($request->mybrcode);
        $brcode = trim($request->brcode);
        $rrfnumber = trim($request->rrfnumber);

        $head = [
            'rrfnum' => $rrfnumber,
            'period_covered' => date('F d, Y'),
            'print_name' => 'REPLENISHMENT OF PETTY CASH FUND',
            'draft' => '',
            'dvnumber' => '',
            'covered_period' => '',
        ];

        $acctcodes = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $rrfnumber)
            ->where(function ($query) {
                $query->where('debit', '<>', 0)
                    ->orWhereNotIn('acctcode', function ($sub) {
                        $sub->select('acctcode')->from('lbcashaccts');
                    });
            })
            ->distinct()
            ->pluck('acctcode');

        if (count($acctcodes) <= 0) {
            return response()->json(['message' => 'No such record on file!'], 404);
        }

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);

        $head['branch_details'] = $branch_details;
        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        $signatories = [];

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

            $sumtotal = PCVBody::select(
                'acctcode',
                DB::raw('SUM(debit) as dr'),
                DB::raw('SUM(credit) as cr')
            )
                ->where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->groupBy('acctcode')
                ->get();

            $arr_acctcode = array();
            $arr_debit = array();
            $arr_credit = array();

            if (!empty($sumtotal)) {

                foreach ($sumtotal as $item) {
                    $acctcode = trim($item->acctcode);
                    $debit = round(floatval($item->dr), 2);
                    $credit = round(floatval($item->cr), 2);

                    $debit = $debit > 0 ? floatval($debit) : '';
                    $credit = $credit > 0 ? floatval($credit) : '';

                    array_push($arr_acctcode,  $acctcode ?? "");
                    array_push($arr_debit,  floatval($debit ?? 0));
                    array_push($arr_credit,  floatval($credit ?? 0));
                }
            }

            $disbody[] = [
                'pcvnum' => $pcvnum,
                'pcvamt' => $pcvamt,
                'particular' => $particular,
                'payee' => $payee,
                'acctcode' => $arr_acctcode,
                'debit' => $arr_debit,
                'credit' => $arr_credit,
            ];
        }

        //-- SUMMARY
        $totaldebit = 0;
        $totalcredit = 0;

        foreach ($acctcodes as $item) {
            $acctcode = trim($item);
            $cash_accounts = DB::table('TFINANCE.dbo.tCashAccts')
                ->where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->get();

            if (!empty($cash_accounts)) {
                $acctname = DB::table("$mydb.dbo.lbCoA")
                    ->where('acctcode', $acctcode)
                    ->value('acctname');
                $acctname = $acctname ? trim($acctname) : "NOT DEFINED";

                $this->pcvHelper->getPCVBodyTotal('rrf', $brcode, $rrfnumber, $acctcode, $acctname, $sumbody, $totaldebit, $totalcredit);
            }
        }

        $cash1 = $totaldebit - $totalcredit;
        $ccredit = $cash1 == 0 ? 0 : floatval($cash1);

        $sumbody[] = [
            'acctcode' => $vpcode,
            'acctname' => 'VOUCHERS PAYABLE',
            'debit' => 0,
            'credit' => $ccredit,
        ];

        if ($company != 'CREMATORY') {
            if ($mybrcode == "001") $type = 'DV No. ' . $newrfv;
            else  $type = 'RFV No. ' . $newrfv;
        }

        $head['type'] = $type;


        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.rrf-print',
            ['header' => $head, 'body' => $disbody, 'summary' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    public function cancelPCV(Request $request)
    {
        $brcode = $request->brcode;
        $pcvnum = $request->pcvnum;

        try {
            DB::beginTransaction();

            PCVHead::where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->update(['cancelled' => 1]);

            DB::commit();
            return response()->json(['message' => 'PCV cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error cancelling PCV: ' . $e->getMessage()], 500);
        }
    }
}
