<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\CashAccounts;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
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

    protected $data_store = [
        'pcvnum',
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'paytin',
        'cfpnum',
        'vatable'
    ];

    public function index($brcode, $month, $year)
    {
        set_time_limit(0);

        $pcv_datas =  PCVHead::where('brcode', $brcode)
            ->whereMonth('pcvdate', $month)
            ->whereYear('pcvdate', $year)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();

        foreach ($pcv_datas as $pcv) {
            $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;
            if ($pcv->cancelled == 1) $pcv->status = "3";
            elseif ($pcv->posted == 1) $pcv->status = "2";
            else $pcv->status = "1";
        }

        return response()->json($pcv_datas);
    }

    public function filterDashboard(Request $request)
    {
        set_time_limit(0);

        $pcv_datas = PCVHead::select('*');

        if ($request->brCode) {
            $pcv_datas = $pcv_datas->where('brcode', $request->brCode);
        } else if ($request->dateFrom && $request->dateTo) {
            $pcv_datas = $pcv_datas->whereBetween('pcvdate', [$request->dateFrom, $request->dateTo]);
        }

        $pcv_datas = $pcv_datas->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();

        foreach ($pcv_datas as $pcv) {
            $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;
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
            DB::beginTransaction();

            // get pcv number
            $latest_pcvnum = $this->pcvHelper->getPCVNumber($request->brcode);

            $horrf = 0;
            $horfv = 0;

            $preparedby = trim($request->preparedby) . "|" . trim($request->prepared_pos);
            $checkedby = trim($request->checkedby) . "|" . trim($request->checked_pos);
            $auditedby = trim($request->auditedby) . "|" . trim($request->audited_pos);
            $approvedby = trim($request->approvedby) . "|" . trim($request->approved_pos);
            $encoded = trim($request->EmpID) . '[' . date('m/d/Y H:i') . ']';

            PCVHead::create(
                $request->only($this->data_store) + [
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

        $pcv->vatable =  $pcv->vatable > 0 ? 1 : 0;

        $pcvbody = PCVBody::where('brcode', $pcv->brcode)
            ->where('pcvnum', $pcv->pcvnum)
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

    public function update(Request $request, $pcvnum)
    {
        $hoprint = 0;
        $hopost = 0;
        $horrf = 0;
        $horfv = 0;
        $cfpnum = '';

        $this->identifyCodeByCompany($request->company, $vpcode, $rfvcode);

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

            $pcv->update($request->only($this->data_store));

            DB::commit();

            return response()->json(['message' => 'PCV updated successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error updating PCV: ' . $e->getMessage()], 500);
        }
    }

    // PCV_PRINT.PHP
    public function printPCV($BrCode, $pcvNumber)
    {
        set_time_limit(0);

        $head = PCVHead::where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        $head->branch = $this->libraries->getBranchDetails(trim($BrCode));

        $signatories = $this->pcvHelper->getSignatories($BrCode, $pcvNumber);

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('pcvnum', $pcvNumber)
            ->where('brcode', $BrCode)
            ->get();

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.PCV',
            ['header' => $head, 'body' => $pcvDetails, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('pcv_print_' . $BrCode . '_' . $pcvNumber . ".pdf");
    }

    // PCV_POST.PHP IS UI, PCV_POST1.PHP --- POST
    public function prePost1(Request $request)
    {
        $rrfnumber = $request->EmpId . date("mdYHis");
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

            DB::table('TFINANCE.dbo.tpcvrrf')
                ->where('brcode', $request->brcode)
                ->where('rrfnumber', $prevrrf_details->rrfnum)
                ->delete();

            PCVHead::where('brcode', $request->brcode)
                ->whereIn('pcvnum', $request->pcvnumbers)
                ->update(['rrfnum' => $rrfnumber]);

            if ($request->EmpId != "354" && $request->EmpId != "1222") {
                DB::table('TFINANCE.dbo.tpcvrrf')
                    ->insert([
                        'brcode'     => $request->brcode,
                        'rrfnumber'  => $rrfnumber,
                        'preparedby' => $signatories['preparedBy']['name'],
                        'checkedby'  => $signatories['checkedBy']['name'],
                        'notedby'    => $signatories['notedBy']['name'],
                    ]);
            } else {
                DB::table('TFINANCE.dbo.tpcvrrf')
                    ->insert([
                        'brcode'     => $request->brcode,
                        'rrfnumber'  => $rrfnumber,
                        'preparedby' => $signatories['preparedBy']['name'],
                        'checkedby'  => $signatories['checkedBy']['name'],
                        'notedby'    => $signatories['notedBy']['name'],
                        'remarks'    => '',
                    ]);
            }

            DB::commit();

            return response()->json(['message' => 'PCV(s) posted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error processing request: ' . $e->getMessage()], 500);
        }
    }

    // PCV_POST.PHP IS UI, PCV_POST1.PHP --- PRINT
    public function prePrint1($brcode, $empid, $pcvnumbers)
    {
        $rrfnumber = DB::table('TFINANCE.dbo.tpcvrrf')
            ->where('rrfnumber', 'LIKE',   $empid . '%')
            ->where('brcode', $brcode)
            ->orderBy('rrfnumber', 'DESC')
            ->first()->rrfnumber;

        $pcvnums = is_array($pcvnumbers) ? $pcvnumbers : explode(',', $pcvnumbers);
        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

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
            if ($pcvnums[$i] != "") {
                $rows += 1;
                $pcvnum = intval($pcvnums[$i]);

                $pcv_head = PCVHead::selectRaw(
                    'pcvnum,
                    pcvamount,
                    RTRIM(payee) as payee,
                    RTRIM(particular) as particular',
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

                    $pcv_heads[] = $pcv_head;
                }
            }
        }


        // SUMMARY
        $totaldebit = 0;
        $totalcredit = 0;
        $sumbody = [];

        foreach ($account_codes as $key => $accounts) {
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
                $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->whereIn('tpcvhead.pcvnum', $pcvnums) // $pcvlist should be an array of pcvnum values
                    ->where('acctcode', $acctcode)
                    ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                    ->first();

                if (empty($totals)) {
                    $debit = 0;
                    $credit = 0;
                } else {
                    if (empty($totals->sumdebit)) {
                        $debit = 0;
                    } else {
                        $debit = round(floatval($totals->sumdebit), 2);
                    }
                    if (empty($totals->sumcredit)) {
                        $credit = 0;
                    } else {
                        $credit = round(floatval($totals->sumcredit), 2);
                    }
                }

                $totaldebit += $debit;
                $totalcredit += $credit;
                $cdebit = $debit == 0 ? 0 : floatval($debit);
                $ccredit = $credit == 0 ? 0 : floatval($credit);

                $sumbody[] = [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname ?? 'NOT DEFINED',
                    'debit' => $cdebit,
                    'credit' => $ccredit
                ];
            }
        }

        // return [$pcv_head, $sumbody];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.Pre-Post',
            [
                'header' => $head,
                'body' => $pcv_heads,
                'final' => $sumbody,
                'signatories' => $signatories,
            ]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    public function prePrint12($brcode, $empid, $pcvnumbers)
    {
        $rrfnumber = DB::table('TFINANCE.dbo.tpcvrrf')
            ->where('rrfnumber', 'LIKE',   $empid . '%')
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

                $res = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->where('tpcvhead.pcvnum', $pcvnum)
                    ->get();

                if ($res) {
                    $pcvamt = round(floatval($res[0]->pcvamount), 2);
                    $payee1 = explode("|", trim($res[0]->payee));
                    $payee = $payee1[0];
                    $particular = trim($res[0]->particular);

                    $posbracket = stripos($payee, "[");
                    if ($posbracket > 0) {
                        $payee = substr($payee, 0, $posbracket);
                    }

                    // Initialize array
                    for ($j = 0; $j <= $cols; $j++) {
                        $mytable[$rows][$j] = "";
                    }

                    foreach ($res as $data) {
                        $acctcode = trim($data->acctcode);
                        $amount = round(floatval($data->debit), 2) +
                            round(floatval($data->credit), 2);
                        $acctkey = array_search($acctcode, $mytable[0]);

                        $oldval = round(floatval(str_replace(",", "", $mytable[$rows][$acctkey])), 2);
                        $mytable[$rows][$acctkey] = number_format($amount + $oldval, 2);
                        $mytable[1000][$acctkey] = round(floatval($mytable[1000][$acctkey]), 2) + $amount;
                    }

                    $pcvtotal += $pcvamt;
                    $mytable[1000][3] = '';
                    $mytable[1000][2] = '';
                    $mytable[1000][1] = $pcvtotal;
                    $mytable[1000][0] = "TOTAL";
                    $mytable[$rows][0] = $pcvnum;
                    $mytable[$rows][1] = number_format($pcvamt, 2);
                    $mytable[$rows][2] = $payee;
                    $mytable[$rows][3] = $particular;
                }
            }
        }

        // SUMMARY
        $totaldebit = 0;
        $totalcredit = 0;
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
                $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->whereIn('tpcvhead.pcvnum', $pcvnums) // $pcvlist should be an array of pcvnum values
                    ->where('acctcode', $acctcode)
                    ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                    ->first();

                if (empty($totals)) {
                    $debit = 0;
                    $credit = 0;
                } else {
                    if (empty($totals->sumdebit)) {
                        $debit = 0;
                    } else {
                        $debit = round(floatval($totals->sumdebit), 2);
                    }
                    if (empty($totals->sumcredit)) {
                        $credit = 0;
                    } else {
                        $credit = round(floatval($totals->sumcredit), 2);
                    }
                }

                $totaldebit += $debit;
                $totalcredit += $credit;
                $cdebit = $debit == 0 ? "" : number_format($debit, 2);
                $ccredit = $credit == 0 ? "" : number_format($credit, 2);

                $sumbody[] = [
                    'acctcode' => $acctcode,
                    'acctname' => $acctname,
                    'debit' => $cdebit,
                    'credit' => $ccredit
                ];
            }
        }

        // return count($acctcodes) + 1;

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.Pre-Post1',
            [
                'header' => $head,
                'mytable' => $mytable,
                'cols' => $cols,
                'sumbody' => $sumbody,
                'signatories' => $signatories,
                'norows' => count($acctcodes) < 10 ? 10 : count($acctcodes)
            ]
        )->setPaper('legal', 'landscape');

        return $pdf->stream($pcvfile);
    }

    // HINDI ITO
    public function prePrint11($empid, $brcode, $pcvnumbers)
    {
        set_time_limit(0);
        $brcode = (string) $brcode;
        $pcvnums = is_array($pcvnumbers) ? $pcvnumbers : explode(',', $pcvnumbers);

        $head = PCVHead::where('brcode', $brcode)
            ->where('posted', 0)
            ->where('cancelled', 0)
            ->whereIn('pcvnum', $pcvnums)
            ->get();

        if (empty($head)) {
            return response()->json(['message' => 'PCVs not found'], 404);
        }

        foreach ($head as $item) {
            $item->branch = $this->libraries->getBranchDetails(trim($brcode));

            $signatories = $this->pcvHelper->getRRFSignatories($brcode, $empid);

            $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
                ->where('pcvnum', $item->pcvnum)
                ->where('brcode', $brcode)
                ->get();

            $item->body = $pcvDetails;
            $item->signatories = $signatories;
        }

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.Multi-PCV',
            ['pcv_datas' => $head]
        )->setPaper('legal', 'portrait');

        return $pdf->stream('pre_post_pcv_print_' . $brcode . '_' . ".pdf");
    }

    // PCV_POST_HO.PHP --- POST
    public function postHeadOffice(Request $request)
    {
        $brcode = $request->brcode;
        $empname = $request->payee;
        $encoded =  $request->EmpId . " [" . date('m/d/Y H:i') . "]";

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

                    if (empty($pcv)) {
                        $debit = 0;
                        $credit = 0;
                    } else {
                        if (empty($pcv->sumdebit)) {
                            $debit = 0;
                        } else {
                            $debit = round(floatval($pcv->sumdebit), 2);
                        }
                        if (empty($pcv->sumcredit)) {
                            $credit = 0;
                        } else {
                            $credit = round(floatval($pcv->sumcredit), 2);
                        }
                    }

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
                ]);

            DB::table('TFINANCE.dbo.tpcvrrf')
                ->where('brcode', $brcode)
                ->where('rrfnumber', $rrfnumber)
                ->where('remarks', 'HO')
                ->update(['rrfnumber' => $rrfnumber]);

            DB::commit();

            return response()->json(['message' => '', 'dvnumber' => $newdv]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // PCV_POST_HO.PHP --- PRINT
    public function printHeadOffice($brcode, $rrfnumber)
    {
        set_time_limit(0);

        $exist = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $rrfnumber)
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

        $max = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max)) $rrfnumber = 1;
        else  $rrfnumber = intval($max) + 1;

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

        $this->getRRFDetails($brcode, $rrfnumber, $signatories);

        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

        $rrf_details = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', $rrfnumber)
            ->orderBy('pcvnum')
            ->orderBy('pcvdate')
            ->pluck('pcvnum');

        if (count($rrf_details) > 0) {
            $rows = 0;
            $pcvtotal = 0;

            foreach ($rrf_details as $pcvnum) {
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

                $disbody[] = [
                    'pcvnum' => $pcvnum,
                    'pcvamt' => $pcvamt,
                    'particular' => $particular,
                    'payee' => $payee,
                ];

                $sum_pcvbody = PCVBody::select(
                    'acctcode',
                    DB::raw('SUM(debit) as dr'),
                    DB::raw('SUM(credit) as cr')
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->groupBy('acctcode')
                    ->get();

                if (!empty($sum_pcvbody)) {
                    $sub_debit = 0;
                    $sub_credit = 0;
                    $ctr = 0;

                    foreach ($sum_pcvbody as $data) {
                        $acctcode = trim($data->acctcode);
                        $debit = round(floatval($data->dr), 2);
                        $credit = round(floatval($data->cr), 2);
                        $amtchk = $debit + $credit;
                        $sub_debit += $debit;
                        $sub_credit += $credit;

                        if ($debit > 0) {
                            $debit = number_format($debit, 2);
                        } else {
                            $debit = '';
                        }
                        if ($credit > 0) {
                            $credit = number_format($credit, 2);
                        } else {
                            $credit = '';
                        }

                        if ($amtchk > 0) {
                            if ($ctr <= 0) {
                                $disbody[] = [
                                    'acctcode' => $acctcode,
                                    'debit' => $debit,
                                    'credit' => $credit,
                                ];
                            } else {
                                $disbody[] = [
                                    'pcvnum' => '',
                                    'pcvamt' => '',
                                    'particular' => '',
                                    'payee' => '',
                                    'acctcode' => $acctcode,
                                    'debit' => $debit,
                                    'credit' => $credit,
                                ];
                            }
                        }

                        $ctr++;
                    }
                }
            }
        }


        // SUMMARY
        $acctcodes = PCVHead::select('acctcode')
            ->leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
            ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $rrfnumber)
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->distinct()
            ->get();

        $totaldebit = 0;
        $totalcredit = 0;

        if (count($acctcodes) > 0) {
            $sumrowcnt = 0;

            foreach ($acctcodes as $data) {
                $acctcode = trim($data->acctcode);

                $cash_accounts = CashAccounts::where('acctcode', $acctcode)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($cash_accounts) <= 0) {
                    $account = PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();
                    $acctname = $account ? "" : trim($account->acctname);

                    $sum_pcvhead = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $brcode)
                        ->where('tpcvhead.rrfnum', $rrfnumber)
                        ->where('acctcode', $acctcode)
                        ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                        ->first();

                    if (empty($sum_pcvhead)) {
                        $debit = 0;
                        $credit = 0;
                    } else {
                        if (empty($sum_pcvhead->sumdebit)) {
                            $debit = 0;
                        } else {
                            $debit = round(floatval($sum_pcvhead->sumdebit), 2);
                        }
                        if (empty($sum_pcvhead->sumcredit)) {
                            $credit = 0;
                        } else {
                            $credit = round(floatval($sum_pcvhead->sumcredit), 2);
                        }
                    }

                    $totaldebit += $debit;
                    $totalcredit += $credit;
                    $cdebit = $debit == 0 ? "" : number_format($debit, 2);
                    $ccredit = $credit == 0 ? "" : number_format($credit, 2);

                    if ($sumrowcnt == 1) {
                        $sumbody[] = [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $cdebit,
                            'credit' => $ccredit,
                            'sign1' => $signatories['sign1'],
                            'sign2' => $signatories['sign2'],
                            'sign3' => $signatories['sign3'],
                        ];

                        $signatories = [
                            'sign1' => $signatories['sign1'],
                            'sign2' => $signatories['sign2'],
                            'sign3' => $signatories['sign3'],
                        ];
                    } else {
                        $sumbody[] = [
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $cdebit,
                            'credit' => $ccredit,
                        ];
                    }
                }
            }

            $cash1 = $totaldebit - $totalcredit;
            $ccredit = $cash1 == 0 ? "" : number_format($cash1, 2);
            $ctotaldebit = $totaldebit == 0 ? "" : number_format($totaldebit, 2);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);
        }

        $header = [];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.PCV',
            ['header' => $header, 'body' => $disbody, 'summary' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream($pcvfile);
    }

    // PCV_POST2.PHP --- POST
    public function post2(Request $request)
    {
        $empname = $request->payee;
        $brcode = $request->brcode;
        $tmprrfnumber = $request->rrfnum;
        $encoded = $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $branch_details = $this->pcvHelper->getBranchDetails($brcode);
        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        // default
        $this->identifyCodeByCompany($company, $vpcode, $rfvcode);

        try {
            DB::beginTransaction();

            $max = PCVHead::where('brcode', $brcode)
                ->where('rrfnum', '<', 9999999)
                ->max('rrfnum');

            if (empty($max)) $rrfnumber = 1;
            else  $rrfnumber = intval($max) + 1;

            $acctcodes = $this->getAcctcodes($brcode, $tmprrfnumber, 1);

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

                    $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                        ->where('tpcvhead.brcode', $brcode)
                        ->where('tpcvhead.rrfnum', $tmprrfnumber)
                        ->where('acctcode', $acctcode)
                        ->first();

                    if (empty($totals)) {
                        $debit = 0;
                        $credit = 0;
                    } else {
                        if (empty($totals->sumdebit)) {
                            $debit = 0;
                        } else {
                            $debit = round(floatval($totals->sumdebit), 2);
                        }
                        if (empty($totals->sumcredit)) {
                            $credit = 0;
                        } else {
                            $credit = round(floatval($totals->sumcredit), 2);
                        }
                    }

                    $totaldebit += $debit;
                    $totalcredit += $credit;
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
                            ->where('tpcvhead.rrfnum', $tmprrfnumber)
                            ->where('acctcode', $acctcode)
                            ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                            ->first();

                        if (!empty($totals)) {
                            if (empty($totals->sumdebit)) {
                                $debit = 0;
                            } else {
                                $debit = round(floatval($totals->sumdebit), 2);
                            }
                            if (empty($totals->sumcredit)) {
                                $credit = 0;
                            } else {
                                $credit = round(floatval($totals->sumcredit), 2);
                            }
                        }

                        $totaldr += $debit;
                        $totalcr += $credit;

                        //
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
                ]);

            // RRF history
            DB::table('TFINANCE.dbo.tpcvrrf')
                ->where('brcode', $brcode)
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

        $brcode = $request->brcode;
        $tmprrfnumber = $request->tmprrf;

        $sumbody = [];

        $branch_details = $this->pcvHelper->getBranchDetail($request->brcode);

        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        $acctcodes = $this->getAcctcodes($brcode, $tmprrfnumber, 0, $mydb);

        if (empty($acctcodes)) {
            return response()->json(['error' => 'No valid account codes found.'], 404);
        }

        $max = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max)) $rrfnumber = 1;
        else  $rrfnumber = intval($max) + 1;

        $this->identifyCodeByCompany($company, $vpcode, $rfvcode);


        $signatories = [];

        $this->getRRFDetails($brcode, $rrfnumber, $signatories);

        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

        $rows = 0;
        $pcvtotal = 0;

        $pcvnums = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', $tmprrfnumber)
            ->orderBy('pcvnum')
            ->orderBy('pcvdate')
            ->pluck('pcvnum');

        if (!empty($pcvnums)) {
            foreach ($pcvnums as $data) {
                $rows += 1;
                $pcvnum = intval($data->pcvnum);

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

                $disbody[] = [
                    'pcvnum' => $pcvnum,
                    'pcvamt' => $pcvamt,
                    'particular' => $particular,
                    'payee' => $payee
                ];

                $results = PCVBody::select(
                    'acctcode',
                    DB::raw('SUM(debit) as dr'),
                    DB::raw('SUM(credit) as cr')
                )
                    ->where('brcode', $brcode)
                    ->where('pcvnum', $pcvnum)
                    ->groupBy('acctcode')
                    ->get();

                if (count($results) <= 0) {
                    $sub_debit = 0;
                    $sub_credit = 0;
                    $ctr = 0;

                    foreach ($results as $item) {
                        $acctcode = trim($item->acctcode);
                        $debit = round(floatval($item->dr), 2);
                        $credit = round(floatval($item->cr), 2);
                        $amtchk = $debit + $credit;
                        $sub_debit += $debit;
                        $sub_credit += $credit;

                        if ($debit > 0) {
                            $debit = number_format($debit, 2);
                        } else {
                            $debit = '';
                        }
                        if ($credit > 0) {
                            $credit = number_format($credit, 2);
                        } else {
                            $credit = '';
                        }

                        if ($amtchk > 0) {
                            if ($ctr <= 0) {
                                $disbody[] = [
                                    'acctcode' => $acctcode,
                                    'debit' => $debit,
                                    'credit' => $credit,
                                ];
                            } else {
                                $disbody[] = [
                                    'pcvnum' => '',
                                    'pcvamt' => '',
                                    'particular' => '',
                                    'payee' => '',
                                    'acctcode' => $acctcode,
                                    'debit' => $debit,
                                    'credit' => $credit,
                                ];
                            }
                            $ctr++;
                        }
                    }
                }
            }
        }

        //-- SUMMARY

        $sumrowcnt = 0;
        $totaldebit = 0;
        $totalcredit = 0;

        $acctcodes = $this->getAcctcodes($brcode, $tmprrfnumber, 1);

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

                $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->where('tpcvhead.rrfnum', $tmprrfnumber)
                    ->where('acctcode', $acctcode)
                    ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                    ->first();

                if (empty($totals)) {
                    $debit = 0;
                    $credit = 0;
                } else {
                    if (empty($totals->sumdebit)) {
                        $debit = 0;
                    } else {
                        $debit = round(floatval($totals->sumdebit), 2);
                    }
                    if (empty($totals->sumcredit)) {
                        $credit = 0;
                    } else {
                        $credit = round(floatval($totals->sumcredit), 2);
                    }
                }

                $totaldebit += $debit;
                $totalcredit += $credit;
                $cdebit = $debit == 0 ? "" : number_format($debit, 2);
                $ccredit = $credit == 0 ? "" : number_format($credit, 2);

                if ($sumrowcnt == 1) {
                    $sumbody[] = [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $cdebit,
                        'credit' => $ccredit,
                        'sign1' => $signatories['sign1'],
                        'sign2' => $signatories['sign2'],
                        'sign3' => $signatories['sign3'],
                    ];
                } else {
                    $sumbody[] = [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'debit' => $cdebit,
                        'credit' => $ccredit,
                    ];
                }
                $sumrowcnt++;
            }
        }

        $cash1 = $totaldebit - $totalcredit;
        $ccredit = $cash1 == 0 ? "" : number_format($cash1, 2);
        $ctotaldebit = $totaldebit == 0 ? "" : number_format($totaldebit, 2);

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
                'acctcode' => "RFV NO. $newrfv"
            ]);
        }

        $head = [];

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.PCV',
            ['header' => $head, 'body' => $disbody, 'sumbody' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream($pcvfile);
    }

    // PCV_POST3.PHP --- POST
    public function post3() {}

    // PCV_POST3.PHP --- PRINT
    public function print3(Request $request)
    {
        $mybrcode = trim($request->mybrcode);
        $brcode = trim($request->brcode);
        $rrfnumber = trim($request->rrfnumber);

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

        $branch_details = $this->pcvHelper->getBranchDetail($brcode);

        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";

        $this->identifyCodeByCompany($company, $vpcode, $rfvcode);

        $signatories = [];

        $this->getRRFDetails($brcode, $rrfnumber, $signatories);

        $pcvfile = "rrfno_" . $rrfnumber . "_" . $brcode . ".pdf";

        $newrfv = "";
        $results = PCVHead::select('pcvnum', 'pcvamount', 'payee', 'particular', 'rfvnum')
            ->where('brcode', $brcode)
            ->where('rrfnum', $rrfnumber)
            ->orderBy('pcvnum')
            ->orderBy('pcvdate')
            ->get();

        if (!$results->isEmpty()) {
            $newrfv = $results->first()->rfvnum;
        }

        $pcvtotal = 0;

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

            $disbody[] = [
                'pcvnum' => $pcvnum,
                'pcvamt' => $pcvamt,
                'payee' => $payee,
                'particular' => $particular
            ];

            $sumtotal = PCVBody::select(
                'acctcode',
                DB::raw('SUM(debit) as dr'),
                DB::raw('SUM(credit) as cr')
            )
                ->where('brcode', $brcode)
                ->where('pcvnum', $pcvnum)
                ->groupBy('acctcode')
                ->get();

            if (!empty($sumtotal)) {
                $sub_debit = 0;
                $sub_credit = 0;
                $ctr = 0;

                foreach ($sumtotal as $item) {
                    $acctcode = trim($item->acctcode);
                    $debit = round(floatval($item->dr), 2);
                    $credit = round(floatval($item->cr), 2);
                    $amtchk = $debit + $credit;
                    $sub_debit += $debit;
                    $sub_credit += $credit;

                    if ($debit > 0) {
                        $debit = number_format($debit, 2);
                    } else {
                        $debit = '';
                    }
                    if ($credit > 0) {
                        $credit = number_format($credit, 2);
                    } else {
                        $credit = '';
                    }
                    if ($amtchk > 0) {
                        if ($ctr <= 0) {
                            $disbody[] = [
                                'acctcode' => $acctcode,
                                'debit' => $debit,
                                'credit' => $credit
                            ];
                        }

                        $disbody[] = [
                            'pcvnum' => '',
                            'pcvamt' => '',
                            'payee' => '',
                            'particular' => '',
                            'acctcode' => $acctcode,
                            'debit' => $debit,
                            'credit' => $credit
                        ];

                        $ctr++;
                    }
                }
            }
        }

        //-- SUMMARY
        $totaldebit = 0;
        $totalcredit = 0;
        $sumrowcnt = 0;

        foreach ($acctcodes as $item) {
            $acctcode = trim($item['acctcode']);

            $tCashAcct = CashAccounts::where('acctcode', $acctcode)
                ->where('brcode', $brcode)
                ->get();

            if ($tCashAcct) {
                $acctname = DB::table("$mydb.dbo.lbCoA")
                    ->where('acctcode', $acctcode)
                    ->value('acctname');
                $acctname = $acctname ? "NOT DEFINED" : trim($acctname);

                $totals = PCVHead::leftJoin('tpcvbody', function ($join) {
                    $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                        ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                })
                    ->where('tpcvhead.brcode', $brcode)
                    ->where('tpcvhead.rrfnum', $rrfnumber)
                    ->where('acctcode', $acctcode)
                    ->selectRaw('SUM(debit) as sumdebit, SUM(credit) as sumcredit')
                    ->first();

                if (empty($totals)) {
                    $debit = 0;
                    $credit = 0;
                } else {
                    if (is_null($totals->sumdebit)) {
                        $debit = 0;
                    } else {
                        $debit = round(floatval($totals->sumdebit), 2);
                    }
                    if (is_null($totals->sumcredit)) {
                        $credit = 0;
                    } else {
                        $credit = round(floatval($totals->sumcredit), 2);
                    }
                }
            }

            $totaldebit += floatval($item['debit']);
            $totalcredit += floatval($item['credit']);
            $cdebit = $debit == 0 ? "" : number_format($debit, 2);
            $ccredit = $credit == 0 ? "" : number_format($credit, 2);

            $sumbody[] = [
                'acctcode' => $acctcode,
                'acctname' => $acctname,
                'debit' => $cdebit,
                'credit' => $ccredit
            ];

            $sumrowcnt++;
        }

        $cash1 = $totaldebit - $totalcredit;
        $ccredit = $cash1 == 0 ? "" : number_format($cash1, 2);
        $ctotaldebit = $totaldebit == 0 ? "" : number_format($totaldebit, 2);

        $sumbody[] = [
            'acctcode' => $vpcode,
            'acctname' => 'VOUCHERS PAYABLE',
            'debit' => 0,
            'credit' => $ccredit,
        ];

        $sumbody[] = [
            'acctcode' => '',
            'acctname' => '',
            'debit' => $ctotaldebit,
            'credit' => $ctotaldebit,
        ];

        if ($company != 'CREMATORY') {
            if ($mybrcode == "001") {
                $sumbody[] = ['acctcode' => 'DV '];
            } else {
                $sumbody[] = ['acctcode' => 'RFV '];
            }
            $sumbody[] = ['acctcode' => "No. $newrfv"];
        }

        $head = [];


        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PettyCashVoucher.PCV',
            ['header' => $head, 'sumbody' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream($pcvfile);
    }


    public function getAcctcodes($brcode, $tmprrfnumber, $type, $mydb = null)
    {
        $acctcodes = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $tmprrfnumber);

        if ($type == 1) {
            $acctcodes = $acctcodes->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            });
        } else {
            $acctcodes = $acctcodes->whereNotIn('acctcode', function ($query) use ($mydb, $brcode) {
                $query->select('acctcode')->from("$mydb.dbo.tCashAccts")->where('brcode', $brcode);
            });
        }

        $acctcodes = $acctcodes->distinct()
            ->pluck('acctcode');

        return $acctcodes;
    }

    public function getRRFDetails($brcode, $rrfnumber, $signatories)
    {
        $rrf_details = DB::table('TFINANCE.dbo.tpcvrrf')
            ->where('brcode', $brcode)
            ->where('rrfnumber', $rrfnumber)
            ->first();

        $signatories['sign1'] = $rrf_details ? strtoupper(trim($rrf_details->preparedby)) : "";
        $signatories['sign2'] = $rrf_details ? strtoupper(trim($rrf_details->checkedby)) : "";
        $signatories['sign3'] = $rrf_details ? strtoupper(trim($rrf_details->notedby)) : "";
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

        return [$rfvcode, $vpcode];
    }
}
