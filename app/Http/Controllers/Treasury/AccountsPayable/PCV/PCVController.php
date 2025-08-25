<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\CashAccounts;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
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

    protected $data_store = [
        'pcvnum',
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'paytin',
        'cfpnum'
    ];

    public function index($month, $year)
    {
        return PCVHead::whereMonth('pcvdate', $month)
            ->whereYear('pcvdate', $year)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();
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

        $signatories = $this->pcvHelper->getSignatories($BrCode, $pcvNumber);

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('pcvnum', $pcvNumber)
            ->where('brcode', $BrCode)
            ->get();


        // return $signatories;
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

    public function pcvPostingHeadOffice(Request $request)
    {
        $empname = $request->empname;
        $encoded =  $request->wname . " [" . date('m/d/Y H:i') . "]";

        $exist = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.brcode', $request->brcode)
            ->where('tpcvhead.rrfnum', $request->tmprrfnumber)
            ->whereNotIn('acctcode', function ($query) use ($request) {
                $query->select('acctcode')->from('tcashaccts')->where('brcode', $request->brcode);
            })
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->distinct()
            ->first();

        if (empty($exist)) {
            return response()->json(['message' => 'No such record on file!'], 404);
        }

        $max = PCVHead::where('brcode', $request->brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max)) $rrfnumber = 1;
        else  $rrfnumber = intval($max) + 1;

        $branch_details = $this->pcvHelper->getBranchDetails($request->brcode);

        $brloc = $branch_details->brloc ?? "";
        $busname = $branch_details->busname ?? "";
        $address = $branch_details->braddress ?? "";
        $company = $branch_details->company ?? "";
        $logo_img = $branch_details->logo_img ?? "";
        $logo_size = $branch_details->logo_size ?? "";

        if ($company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
        } else {
            $rfvcode = "100 100-02-54";
            $vpcode = "200 100";
        }

        $rrf_details = PCVRRF::where('brcode', $request->brcode)
            ->where('rrfnumber', $request->tmprrfnumber)
            ->get();

        $sign1 = $rrf_details->isEmpty() ? "" : strtoupper(trim($rrf_details->first()->Fields['preparedby']->value));
        $sign2 = $rrf_details->isEmpty() ? "" : strtoupper(trim($rrf_details->first()->Fields['checkedby']->value));
        $sign3 = $rrf_details->isEmpty() ? "" : strtoupper(trim($rrf_details->first()->Fields['notedby']->value));

        $pcvfile = "rrfno_" . $rrfnumber . "_" . $request->brcode . ".pdf";

        $rrf_details = PCVHead::where('brcode', $request->brcode)
            ->where('rrfnum', $request->tmprrfnumber)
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
                    ->where('brcode', $request->brcode)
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
                    ->where('brcode', $request->brcode)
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
            ->where('tpcvhead.brcode', $request->brcode)
            ->where('tpcvhead.rrfnum', $request->tmprrfnumber)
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
                    ->where('brcode', $request->brcode)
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
                        ->where('tpcvhead.brcode', $request->brcode)
                        ->where('tpcvhead.rrfnum', $request->tmprrfnumber)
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
                            'sign1' => $sign1,
                            'sign2' => $sign2,
                            'sign3' => $sign3,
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

            $max = DVHead::where('brcode', $request->brcode)
                ->selectRaw('MAX(LEFT(RTRIM(dvnumber), 8)) as maxnum')
                ->value('maxnum');

            if (empty($max)) $newrfv = 1;
            else $newrfv = intval($max) + 1;

            $newdv = str_pad($newrfv, 8, "0", STR_PAD_LEFT);

            array_push($sumbody, [
                'acctcode' => $vpcode,
                'acctname' => 'VOUCHERS PAYABLE',
                'debit' => 0,
                'credit' => $ccredit,
            ]);
        }


        // POSTING
        try {
            DB::beginTransaction();

            // INSERTION
            DVHead::create([
                'brcode'      => $request->brcode,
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

                    $acctname =  PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();

                    $acctname = $acctname ? "" : trim($acctname->Fields['acctname']->value);

                    $pcv = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $request->brcode)
                        ->where('tpcvhead.rrfnum', $request->rrfnumber)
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
                }

                // 200 100
                $totalvp = $totaldr - $totalcr;
                DVBody::create([
                    'brcode'    => $request->brcode,
                    'dvnumber'  => $newdv,
                    'acctcode'  => $vpcode,
                    'acctname'  => 'VOUCHERS PAYABLE',
                    'debit'     => 0,
                    'credit'    => $totalvp,
                ]);
            }

            PCVHead::where('brcode', $request->brcode)
                ->where('rrfnum', $request->tmprrfnumber)
                ->update([
                    'rrfnum'  => $rrfnumber,
                    'posted'  => 1,
                    'rfvnum'  => $newrfv,
                ]);

            PCVRRF::where('brcode', $request->brcode)
                ->where('rrfnumber', $request->tmprrfnumber)
                ->where('remarks', 'HO')
                ->update(['rrfnumber' => $rrfnumber]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }

        $header = [];
        $signatories = [];

        $pdf = Pdf::loadView(
            'Finance.Treasury.PrintingForms.AccountsPayable.PCV',
            ['header' => $header, 'body' => $disbody, 'final' => $sumbody, 'signatories' => $signatories]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pcvfile);
    }

    public function pcvPosting2(Request $request)
    {
        // POSTING

        $empname = $request->empname;
        $brcode = $request->brcode;
        $tmprrfnumber = $request->tmprrf;
        $now = date("m/d/Y H:i");
        $encoded = $request->EmpId . " [" . date('m/d/Y H:i') . "]";

        $disbody = [];
        $sumbody = [];

        $branch_details = $this->pcvHelper->getBranchDetail($request->brcode);

        $brloc = $branch_details['brloc'] ?? "";
        $busname = $branch_details['busname'] ?? "";
        $address = $branch_details['braddress'] ?? "";
        $company = $branch_details['company'] ?? "";
        $mydb = $branch_details['mydb'] ?? "";
        $logo_img = $branch_details['logo_img'] ?? "";
        $logo_size = $branch_details['logo_size'] ?? "";

        $acctcodes = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $tmprrfnumber)
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->whereNotIn('acctcode', function ($query) use ($mydb, $brcode) {
                $query->select('acctcode')->from("$mydb.dbo.tCashAccts")->where('brcode', $brcode);
            })
            ->distinct()
            ->pluck('acctcode');

        if (empty($acctcodes)) {
            return response()->json(['error' => 'No valid account codes found.'], 404);
        }

        $max = PCVHead::where('brcode', $brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max)) $rrfnumber = 1;
        else  $rrfnumber = intval($max) + 1;

        if ($company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
        } else {
            $rfvcode = "100 100-02-54";
            $vpcode = "200 100";
        }

        // if ($request->empid != "354" && $request->empid != "1222") {
        $tpcvrrf = PCVRRF::where('brcode', $brcode)
            ->where('rrfnumber', $tmprrfnumber)
            ->first();
        // } else {
        //     $tpcvrrf = PCVRRF::where('brcode', $brcode)
        //         ->where('rrfnumber', $tmprrfnumber)
        //         ->get();
        // }

        $sign1 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->preparedby));
        $sign2 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->checkedby));
        $sign3 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->notedby));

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

        $acctcodes = PCVHead::leftJoin('tpcvbody', function ($join) {
            $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
        })
            ->where('tpcvhead.posted', 0)
            ->where('tpcvhead.cancelled', 0)
            ->where('tpcvhead.brcode', $brcode)
            ->where('tpcvhead.rrfnum', $tmprrfnumber)
            ->whereNotIn('acctcode', function ($query) {
                $query->select('acctcode')->from('lbcashaccts');
            })
            ->distinct()
            ->pluck('acctcode');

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
                        'sign1' => $sign1,
                        'sign2' => $sign2,
                        'sign3' => $sign3,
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
            $maxnum = DB::table('tRfvHead')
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
                'asd' => "RFV NO. $newrfv"
            ]);
        }

        if ($newrfv > 0) {
            // INSERTION
            RFVHead::create([
                'rfvnum'      => $newrfv,
                'rfvdate'     => $now,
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
        PCVRRF::where('brcode', $brcode)
            ->where('rrfnumber', $tmprrfnumber)
            ->update(['rrfnumber' => $rrfnumber]);
    }

    public function pcvPrePosting(Request $request)
    {

        $brcode = $_POST['brcode'];

        $pcvheads = PCVHead::where('posted', 0)
            ->where('cancelled', 0)
            ->where('brcode', $brcode)
            ->orderBy('pcvnum')
            ->get();

        if (!$pcvheads) {
            return response()->json(['message' => 'No PCV heads found'], 400);
        }

        $employees = Employee::selectRaw("
                CONCAT(RTRIM(lname), ' ', ISNULL(suffix, ''), ', ', RTRIM(fname), ' ', LEFT(mname, 1)) as cname,
                empid,
                positn
            ")
            ->where('erem', 'active')
            ->orderBy('cname')
            ->get();

        if ($request->empid != "354" && $request->empid != "1222") {
            $tpcvrrf = PCVRRF::where('brcode', $brcode)
                ->orderBy('UniqueID', 'desc')
                ->first();
        } else {
            $tpcvrrf = PCVRRF::where('brcode', $brcode)
                ->where('remarks', 'HO')
                ->orderBy('UniqueID', 'desc')
                ->first();
        }

        $defsign1 = $tpcvrrf ? trim($tpcvrrf->preparedby) : "";
        $defsign2 = $tpcvrrf ? trim($tpcvrrf->checkedby) : "";
        $defsign3 = $tpcvrrf ? trim($tpcvrrf->notedby) : "";

        return response()->json([
            'pcvheads' => $pcvheads,
            'employees' => $employees,
            'defsign1' => $defsign1,
            'defsign2' => $defsign2,
            'defsign3' => $defsign3,
        ], 200);
    }

    // print rrf
    public function pcvPosting3()
    {
        $mybrcode = trim($_SESSION['brcode']);
        $brcode = trim($_GET["brcode"]);
        $rrfnumber = trim($_GET["rrfnumber"]);
        $mytable = array(array());
        $disbody = [];
        $sumbody = [];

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

        $brloc = $branch_details->brloc ?? "";
        $busname = $branch_details->busname ?? "";
        $address = $branch_details->braddress ?? "";
        $company = $branch_details->company ?? "";
        $mydb = $branch_details->mydb ?? "";
        $logo_img = $branch_details->logo_img ?? "";
        $logo_size = $branch_details->logo_size ?? "";


        if ($company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
        } elseif ($company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
        } elseif ($company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
        } else {
            $rfvcode = "100 100-02-54";
            $vpcode = "200 100";
        }

        $tpcvrrf = PCVRRF::where('brcode', $brcode)
            ->where('rrfnumber', $rrfnumber)
            ->first();

        $sign1 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->preparedby));
        $sign2 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->checkedby));
        $sign3 = $tpcvrrf ? "" : strtoupper(trim($tpcvrrf->notedby));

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
    }

    public function post1(Request $request)
    {
        $encoded = $request->EmpId . " [" . date('m/d/Y H:i') . "]";
        $empname = $request->empname;

        $max = DVHead::where('brcode', $request->brcode)
            ->selectRaw('MAX(LEFT(RTRIM(dvnumber), 8)) as maxnum')
            ->value('maxnum');

        if (empty($max)) $newrfv = 1;
        else $newrfv = intval($max) + 1;
        $newdv = str_pad($newrfv, 8, "0", STR_PAD_LEFT);

        $max = PCVHead::where('brcode', $request->brcode)
            ->where('rrfnum', '<', 9999999)
            ->max('rrfnum');

        if (empty($max)) $rrfnumber = 1;
        else  $rrfnumber = intval($max) + 1;

        $branch_details = $this->pcvHelper->getBranchDetails($request->brcode);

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

        // POSTING
        try {
            DB::beginTransaction();

            // INSERTION
            DVHead::create([
                'brcode'      => $request->brcode,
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

                    $acctname =  PCVBody::where('acctcode', $acctcode)
                        ->orderBy('pcvnum', 'desc')
                        ->first();

                    $acctname = $acctname ? "" : trim($acctname->Fields['acctname']->value);

                    $pcv = PCVHead::leftJoin('tpcvbody', function ($join) {
                        $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                            ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
                    })
                        ->where('tpcvhead.brcode', $request->brcode)
                        ->where('tpcvhead.rrfnum', $request->rrfnumber)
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
                }

                // 200 100
                $totalvp = $totaldr - $totalcr;
                DVBody::create([
                    'brcode'    => $request->brcode,
                    'dvnumber'  => $newdv,
                    'acctcode'  => $vpcode,
                    'acctname'  => 'VOUCHERS PAYABLE',
                    'debit'     => 0,
                    'credit'    => $totalvp,
                ]);
            }

            PCVHead::where('brcode', $request->brcode)
                ->where('rrfnum', $request->tmprrfnumber)
                ->update([
                    'rrfnum'  => $rrfnumber,
                    'posted'  => 1,
                    'rfvnum'  => $newrfv,
                ]);

            PCVRRF::where('brcode', $request->brcode)
                ->where('rrfnumber', $request->tmprrfnumber)
                ->where('remarks', 'HO')
                ->update(['rrfnumber' => $rrfnumber]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
