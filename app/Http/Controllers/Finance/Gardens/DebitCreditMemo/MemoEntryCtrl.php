<?php

namespace App\Http\Controllers\Finance\Gardens\DebitCreditMemo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\DebitCreditMemo\MemoHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\DMCMBody;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\DMCMLedger;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemoEntryCtrl extends Controller
{
    private $libraries;
    private $dmcmHelper;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->dmcmHelper = new MemoHelperCtrl();
    }

    protected $data_store = [
        'BrCode',
        'PayCoBrCode',
        'TransDate',
        'FirstDueDate',
        'memoType',
        'name',
        'empid',
        'division',
        'department',
        'reference',
        'remarks',
        'sd',
        'AdvNumber',
    ];

    protected $data_balance = [
        'empid',
        'AdvId',
        'descript',
        'advdue',
        'pmonth',
        'pyear',
        'advbal',
        'advdate',
        'RefNumber',
        'RefDate',
        'RefName',
        'Remarks'
    ];

    public function index()
    {
        $memos = DMCMHead::orderBy('dmcm_no', 'desc')
            ->get();

        if ($memos->isEmpty()) {
            return response()->json([]);
        }

        foreach ($memos as $memo) {
            $branch = LBBranch::where('BrCode', $memo->BrCode)->first();
            $particular = DB::table('TFINANCE.dbo.tDmCm_Ledger')
                ->where('dmcm_no', $memo->dmcm_no)
                ->first();

            $memo->particular = $particular ? $particular->advance_type : '';
            $memo->branch = $branch ? $branch->BrLoc : null;
        }

        return response()->json($memos);
    }

    public function start()
    {
        $dmcm = DmCmHead::select('FirstDueDate', 'sd', 'AdvNumber')
            ->where('status', "=", 0)
            ->orderBy('AdvNumber')
            ->get();

        foreach ($dmcm as $item) {

            $sd = intval($item->sd);
            $AdvNumber = trim($item->AdvNumber);
            $FirstDueDate = date("Y-m-d", strtotime($item->FirstDueDate));
            $today = date("Y-m-d", strtotime(date("Y-m-d", strtotime(date("Y-m-d"))) . "-1 month"));

            if ($sd > 0) {
                $advances = DB::table('PIS.dbo.tAdvances')
                    ->where('AdvNumber', $AdvNumber)
                    ->where('done', 1)
                    ->first();

                $advances_hist = DB::table('PIS.dbo.tAdvancesHist')
                    ->where('AdvId', $AdvNumber)
                    ->orderBy('AdvNumber')
                    ->first();

                $advances_sm_hist = DB::table('PIS.dbo.tSMAdvanceHist')
                    ->select('AdvNumber')
                    ->where('AdvId', $AdvNumber)
                    ->first();

                if ($advances || $advances_hist || $advances_sm_hist) {
                    DmCmHead::where('AdvNumber', $AdvNumber)
                        ->update(['status' => 1]);
                }
            } else {
                if ($FirstDueDate < $today) {
                    DmCmHead::where('AdvNumber', $AdvNumber)
                        ->update(['status' => 1]);
                }
            }
        }
    }

    // dmcm_entry.php
    public function entry(Request $request)
    {
        $EmpId  = $request->EmpId;
        $brcode = $request->brcode;

        $dmcmnum = "Auto Generated";

        $employees = $this->dmcmHelper->employees();
        $branches = $this->dmcmHelper->IAPSBranches();

        if (!$branches) {
            return;
        }

        $advances = DB::table('PIS.dbo.lbAdvances')
            ->select('advid', 'details')
            ->whereNotIn('details', ['EX-DEAL', 'FIDELITY BOND', 'TELEPHONE EXPENSES'])
            ->orderBy('details')
            ->get();

        $sign1 = "";
        $sign2 = "";
        $sign3 = "";

        $dmcmhead = DmCmHead::orderBy('dmcm_no', 'desc')->first();

        if ($dmcmhead) {
            $signatories = trim($dmcmhead->signatories);
        }

        if ($signatories) {
            $sign_arr = explode("^", $signatories);
            $x = 0;

            while ($x < 3) {
                $signGet = $sign_arr[$x];
                $sign_details = Employee::select('wname', 'positn')
                    ->where('empid', $signGet)
                    ->first();

                if ($x == 0) {
                    $sign1 = trim(strtoupper($sign_details->wname));
                }
                if ($x == 1) {
                    $sign2 = trim(strtoupper($sign_details->wname));
                }
                if ($x == 2) {
                    $sign3 = trim(strtoupper($sign_details->wname));
                }

                $x++;
            }
        }

        $pbranchcde = '';

        if ($pbranchcde == '') $pbranchcde = $brcode;

        $branch = LBBranch::select('BrLoc')
            ->where('company', '<>', 'CONSTRUCTION')
            ->where('BrCode', $pbranchcde)
            ->first();

        $pbranch = trim(strtoupper($branch->BrLoc));

        $details = [
            'dmcmnum' => $dmcmnum,
            'employees' => $employees,
            'branches' => $branches,
            'advances' => $advances,
            'signatories' => [
                'sign1' => $sign1,
                'sign2' => $sign2,
                'sign3' => $sign3,
            ],
            'branch' => $branch,
            'pbranch' => $pbranch,
        ];

        return response()->json($details);
    }

    public function save(Request $request)
    {

        $refno = trim($request->reference);
        $reftype = trim($request->memoType);

        if ($refno == '') {
            $reference = '';
        } else {
            $reference = $reftype . "#" . $refno;
        }
        if ($reftype == "DV") {
            $dvnumber = $refno;
        } else {
            $dvnumber = '0';
        }
        if ($reftype == "JV") {
            $jvnum = $refno;
        } else {
            $jvnum = '0';
        }

        $remarks = trim($request->remarks);
        $encodedby = trim($request->empid) . '-' . date("m/d/Y");

        $ChkBox = $request->chkitem;
        $Count = count($ChkBox);

        if ($Count <= 0) {
            return response()->json(['message' => 'Empty list of item!?']);
        }

        if ($request->empid > 1) {
            $emp_details = $this->dmcmHelper->getEmpDetails($request->empid);
            $division = trim($emp_details->Division);
            $department = trim($emp_details->Department);
            $brcode = $this->dmcmHelper->getDivision($division)->BrCode;
        }

        $sign1 = $this->dmcmHelper->getEmpDetails($request->prepby)->wname;
        $sign2 = $this->dmcmHelper->getEmpDetails($request->chkby)->wname;
        $sign3 = $this->dmcmHelper->getEmpDetails($request->appby)->wname;

        try {
            DB::beginTransaction();

            $maxNum = DmCmHead::max('dmcm_no');
            if (is_null($maxNum)) {
                $dmcmnum = 1;
            } else {
                $dmcmnum = intval($maxNum) + 1;
            }

            DMCMHead::create($request->only($this->data_store) + [
                'dmcm_no' => $dmcmnum,
                'signatories' => trim(strtoupper($sign1)) . "^" . trim(strtoupper($sign2)) . "^" . trim(strtoupper($sign3)),
                'encodedby' => $encodedby,
            ]);

            $details = (object) [
                'dmcm_no' => $dmcmnum,
                'signatories' => trim(strtoupper($sign1)) . "^" . trim(strtoupper($sign2)) . "^" . trim(strtoupper($sign3)),
                'encodedby' => $encodedby,
            ];

            $this->createBody('new', $request->dmcmbody, $details);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaction Error!']);
        }
    }

    public function edit($dmcm_no)
    {
        $dmcm = DMCMHead::find($dmcm_no);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found!']);
        }

        $ref = '';

        if (strtoupper(substr($dmcm->reference, 0, 2)) == 'DV') {
            $ref = "DISBURSEMENT VOUCHER";
        } else {
            $ref = "JOURNAL VOUCHER";
        }

        $dmcm->sd = ($dmcm->sd == 1) ? true : false;
        $dmcm->debit = ($dmcm->memoType == 'Debit') ? true : false;
        $dmcm->credit = ($dmcm->memoType == 'Credit') ? true : false;
        $dmcm->ref_type = $ref;
        $dmcm->refno = strtoupper(substr($dmcm->reference, 3));
        $dmcm->company = $this->dmcmHelper->getBranchDetails($dmcm->PayCoBrCode)->BrLoc ?? '';
        $signatories = explode("^", trim($dmcm->signatories));

        foreach ($signatories as $i => $empid) {
            $emp = $this->dmcmHelper->getEmpDetails($empid);
            if ($i == 0) $dmcm->sign1 = strtoupper(trim($emp['wname'] ?? ''));
            if ($i == 1) $dmcm->sign2 = strtoupper(trim($emp['wname'] ?? ''));
            if ($i == 2) $dmcm->sign3 = strtoupper(trim($emp['wname'] ?? ''));
        }

        $body = DMCMBody::where('dmcm_no', $dmcm_no)
            ->where('BrCode', $dmcm->BrCode)
            ->get();

        $data = [];

        foreach ($body as $item) {
            $data[] = [
                'uid' => $item->uid,
                'particulars' => $item->particulars,
                'monthly_due' => $item->monthly_due,
                'debit' => $item->debit,
                'credit' => $item->credit,
            ];
        }

        $dmcm->body = $data;

        return response()->json($dmcm);
    }

    public function update(Request $request, $dmcmnum)
    {
        $encodedby = trim($request->encoder) . '-' . date("m/d/Y");

        $dmcm = DMCMHead::find($dmcmnum);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found!']);
        }
        $ref_type = $request->ref_type == "DISBURSEMENT VOUCHER" ? "DV" : "JV";
        $reference = $ref_type . "#" . $request->ref_no;
        $encodedby = trim($dmcm->encodedby) . ' | ' . $encodedby;

        try {

            DB::beginTransaction();

            // TODO:
            DMCMHead::where('dmcm_no', $dmcmnum)
                ->update([
                    'BrCode'       => $request->BrCode,
                    'PayCoBrCode'  => $request->PayCoBrCode,
                    'TransDate'    => $request->TransDate,
                    'FirstDueDate' => $request->FirstDueDate,
                    'memoType'     => $request->memoType,
                    'name'         => $request->name,
                    'empid'        => $request->empid,
                    'division'     => $request->division,
                    'department'   => $request->department,
                    'reference'    => $reference,
                    'remarks'      => $request->remarks,
                    'sd'           => $request->sd,
                    'AdvNumber'    => $request->advnum,
                    'signatories'  => $request->signatories,
                    'encodedby'    => $encodedby,
                ]);

            DMCMBody::where('dmcm_no', $dmcmnum)
                ->where('BrCode', $request->brcode)
                ->delete();

            DMCMLedger::where('dmcm_no', $dmcmnum)
                ->where('BrCode', $request->brcode)
                ->delete();

            $head_details = (object) [
                'dmcm_no' => $dmcmnum,
                'brcode' => $request->brcode,
                'paycobrcode' => $request->paycobrcode,
                'empid' => $request->empid,
                'empname' => $request->empname,
                'memotype' => $request->memotype,
                'jvnum' => $request->jvnum,
                'dvnumber' => $request->dvnumber,
                'transdate' => $request->transdate,
                'firstduedate' => $request->firstduedate,
                'encodedby' => $encodedby,
            ];

            $this->createBody('edit', $request->body, $head_details);

            DB::commit();
            return response()->json(['message' => 'Record updated successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaction Error!:' . $e->getMessage()], 400);
        }
    }

    public function createBody($type = "new", $dmcmbody, $details)
    {
        if (count($dmcmbody) <= 0) {
            return;
        }

        foreach ($dmcmbody as $data) {
            $pID = trim($data['id']);
            $particular = trim(strtoupper($data[$pID . "p"]));
            $particulars = $pID . " | " . $particular;
            $monthly_due = floatval($data[$pID . "d"]);
            $advamount = $data['advamount'];

            if ($monthly_due == 0) {
                $advdue = floatval($advamount);
            } else {
                $advdue = floatval($monthly_due);
            }
            if ($details->memotype == 'Debit') {
                $debit = floatval($data[$pID . "a"]);
                $credit = 0;
                $advamount = $debit;
            }
            if ($details->memotype == 'Credit') {
                $credit = floatval($data[$pID . "a"]);
                $debit = 0;
                $advamount = $credit;
            }

            if ($type == 'new') {
                DB::table('PIS.dbo.tAdvances')
                    ->create([
                        'empid'     => $details->empid,
                        'advid'     => $pID,
                        'advdesc'   => $particular,
                        'refno'     => $details->dmcmnum,
                        'advdue'    => $advdue,
                        'advamount' => $advamount,
                        'advdate'   => $details->firstduedate,
                        'advBal'    => $advamount,
                        'done'      => 0,
                    ]);

                $rsmaxadv = DB::table('PIS.dbo.tAdvances')
                    ->select(DB::raw('MAX(AdvNumber) as MaxAdv'))
                    ->first();

                $advnum = intval($rsmaxadv->MaxAdv);
            }

            DmCmHead::where('BrCode', $details->brcode)
                ->where('dmcm_no', $details->dmcmnum)
                ->update(['AdvNumber' => $advnum]);

            DMCMBody::create([
                'dmcm_no'     => $details->dmcmnum,
                'BrCode'      => $details->brcode,
                'particulars' => $particulars,
                'debit'       => $debit,
                'credit'      => $credit,
                'monthly_due' => $advdue,
            ]);

            DMCMLedger::create([
                'BrCode'         => $details->brcode,
                'PayCoBrCode'    => $details->paycobrcode,
                'name'           => $details->empname,
                'advance_type'   => $particular,
                'memo_type'      => $details->memotype,
                'dmcm_no'        => $details->dmcmnum,
                'AdvNumber'      => $advnum,
                'jvnum'          => $details->jvnum,
                'dvnumber'       => $details->dvnumber,
                'TransDate'      => $details->transdate,
                'memo_amount'    => $advamount,
                'memo_bal'       => $advamount,
                'monthly_due'    => 0,
                'ledger_remarks' => 'Beginning Balance',
                'done'           => 0,
            ]);

            if ($type == 'edit') {
                DB::table('PIS.dbo.tAdvances')
                    ->where('AdvNumber', $advnum)
                    ->update([
                        'empid'     => $details->empid,
                        'advid'     => $pID,
                        'advdesc'   => $particular,
                        'advamount' => $advamount,
                        'advdate'   => $details->firstduedate,
                        'advdue'    => $advdue,
                    ]);
            }
        }
    }

    public function cancel($dmcmnum)
    {

        $result = DMCMHead::leftJoin('tDmCmBody', function ($join) {
            $join->on('tDmCmHead.BrCode', '=', 'tDmCmBody.BrCode')
                ->on('tDmCmHead.dmcm_no', '=', 'tDmCmBody.dmcm_no');
        })
            ->where('tDmCmHead.dmcm_no', $dmcmnum)
            ->first();

        if (!$result) {
            return response()->json(['message' => 'Record not found!']);
        }

        try {
            DB::beginTransaction();

            DMCMHead::where('dmcm_no', $dmcmnum)
                ->update(['status' => 2]);

            DB::table('PIS.dbo.tAdvances')
                ->where('refno', $dmcmnum)
                ->update(['done' => 1]);

            DB::commit();
            return response()->json(['message' => 'Record cancelled successfully!'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 500);
        }
    }

    public function printMemo($dmcm_no)
    {
        set_time_limit(0);

        $dmcm_head = DMCMHead::find($dmcm_no);
        if (!$dmcm_head) return;

        $brcode = trim($dmcm_head->BrCode);
        $PayCoBrcode = trim($dmcm_head->PayCoBrCode) ?: $brcode;
        $memoType = strtoupper(trim($dmcm_head->memoType));
        $signatories = explode("^", trim($dmcm_head->signatories));
        $status = intval($dmcm_head->status);

        $sign1 = $sign2 = $sign3 = '';
        foreach ($signatories as $i => $empid) {
            $emp = $this->dmcmHelper->getEmpDetails($empid);
            if ($i == 0) $sign1 = strtoupper(trim($emp['wname'] ?? ''));
            if ($i == 1) $sign2 = strtoupper(trim($emp['wname'] ?? ''));
            if ($i == 2) $sign3 = strtoupper(trim($emp['wname'] ?? ''));
        }

        $branch = $this->dmcmHelper->getBranchDetails($PayCoBrcode);
        $dmcm_body = DMCMBody::where('dmcm_no', $dmcm_no)->get();
        $monthly_due = floatval($dmcm_head->monthly_due);
        $advnumber = trim($dmcm_head->AdvNumber);

        $body = [];
        foreach ($dmcm_body as $data) {
            $particular = explode(" | ", trim($data['particulars']))[1] ?? '';
            $amount = $memoType == "DEBIT" ? floatval($data->debit) : floatval($data->credit);
            $body[] = [
                'advnumber' => $advnumber,
                'particular' => $particular,
                'monthly_due' => $monthly_due,
                'amount' => $amount,
                'debit' => floatval($data->debit),
                'credit' => floatval($data->credit),
            ];
        }

        $header = (object) [
            'dmcm_no' => $dmcm_no,
            'brcode' => $brcode,
            'PayCoBrcode' => $PayCoBrcode,
            'TransDate' => date("m/d/Y", strtotime($dmcm_head->TransDate)),
            'FirstDueDate' => date("m/d/Y", strtotime($dmcm_head->FirstDueDate)),
            'memoType' => $memoType,
            'empname' => strtoupper(trim($dmcm_head->name)),
            'empid' => trim($dmcm_head->empid),
            'division' => trim($dmcm_head->division),
            'department' => trim($dmcm_head->department),
            'reference' => trim($dmcm_head->reference),
            'remarks' => trim($dmcm_head->remarks),
            'sd' => intval($dmcm_head->sd),
            'advnumber' => $advnumber,
            'monthly_due' => $monthly_due,
            'signatories' => $dmcm_head->signatories,
            'status' => $status,
            'dsp_message' => $status == 2 ? "CANCELLED" : "",
            'branch' => $branch,
        ];

        $signatory = ['sign1' => $sign1, 'sign2' => $sign2, 'sign3' => $sign3];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.DebitCreditMemo.dmcm-print',
            ['header' => $header, 'body' => $body, 'signatories' => $signatory]
        )->setPaper('letter', 'portrait');

        return $pdf->stream("DM{$dmcm_no}_" . date("m-d-Y") . ".pdf");
    }

    // dmcmledger_print.php
    public function printLedger($dmcm_no, $particular, $empname)
    {
        set_time_limit(0);

        $particular = str_replace("ampersign1", "&", trim($particular));

        $dmcm_head = DB::table('TFINANCE.dbo.tDmCmHead')
            ->join('TFINANCE.dbo.tDmCm_Ledger', function ($join) {
                $join->on('tDmCmHead.dmcm_no', '=', 'tDmCm_Ledger.dmcm_no');
            })
            ->where('tDmCm_Ledger.dmcm_no', $dmcm_no)
            ->where('advance_type', $particular)
            ->where('tDmCm_Ledger.name', $empname)
            ->where('status', '<=', 1)
            ->first();

        if (!$dmcm_head) return response()->json(['message' => 'Record not found!'], 404);

        $BrCode = trim($dmcm_head->BrCode);
        $AdvNumber = trim($dmcm_head->AdvNumber);
        $branch_details = $this->dmcmHelper->getBranchDetails($BrCode);

        $dmcmBody = DMCMBody::where('dmcm_no', $dmcm_no)
            ->where('BrCode', $BrCode)
            ->first();

        $memo_amount = $dmcmBody && $dmcmBody->debit > 0 ? $dmcmBody->debit : $dmcmBody->credit;
        $monthly_due = $dmcmBody ? $dmcmBody->monthly_due : 0;

        $advancesHist = DB::table('PIS.dbo.tAdvancesHist')
            ->where('AdvId', $AdvNumber)
            ->where('descript', $particular)
            ->orderBy('AdvNumber')
            ->get();

        $advbal = count($advancesHist) > 0 ? floatval($advancesHist[0]->advbal) : 0;
        $memo_bal = $advbal;

        $body = [[
            'FirstDueDate' => date("M Y", strtotime($dmcm_head->FirstDueDate)),
            'monthly_due' => floatval($dmcm_head->monthly_due),
            'memo_bal' => floatval($dmcm_head->memo_bal),
            'ledger_remarks' => trim($dmcm_head->ledger_remarks)
        ]];

        $advances = [];

        foreach ($advancesHist as $item) {
            // Convert pmonth (e.g., "April") and pyear (e.g., "2024") to a date string "01-April-2024"
            $monthNum = date('m', strtotime("1 " . trim($item->pmonth) . " " . trim($item->pyear)));
            $DueDate = date("M Y", strtotime(trim($item->pyear) . "-" . $monthNum . "-01"));
            $monthly_due = floatval($item->advdue);
            $memo_bal -= $monthly_due;
            $ledger_remarks = trim($item->RefName) . "#" . trim($item->RefNumber) . " " . trim($item->Remarks);

            $advances[] = [
                'DueDate' => $DueDate,
                'monthly_due' => $monthly_due,
                'memo_bal' => $memo_bal,
                'ledger_remarks' => $ledger_remarks,
            ];
        }

        $header = [
            'dmcm_no' => $dmcm_no,
            'BrCode' => $BrCode,
            'PayCoBrCode' => trim($dmcm_head->PayCoBrCode),
            'TransDate' => date("m/d/Y", strtotime($dmcm_head->TransDate)),
            'FirstDueDate' => date("d-M Y", strtotime($dmcm_head->FirstDueDate)),
            'memoType' => strtoupper(trim($dmcm_head->memoType)),
            'empname' => strtoupper(trim($dmcm_head->name)),
            'empid' => trim($dmcm_head->empid),
            'division' => trim($dmcm_head->division),
            'department' => trim($dmcm_head->department),
            'reference' => trim($dmcm_head->reference),
            'particular' => $particular,
            'AdvNumber' => $AdvNumber,
            'branch' => $branch_details,
            'memo_amount' => $memo_amount,
            'advbal' => $advbal,
            'monthly_due' => $monthly_due,
            'memo_bal' => $memo_bal,
            'print_name' => $dmcm_head->memoType == 'Debit' ? 'DEBIT MEMO LEDGER' : 'CREDIT MEMO LEDGER',
        ];

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.DebitCreditMemo.dmcm-ledger-print',
            ['header' => (object) $header, 'body' => $body, 'advances' => $advances]
        )->setPaper('letter', 'portrait');

        return $pdf->stream("memo_{$dmcm_no}_{$BrCode}.pdf");
    }


    public function balanceSave(Request $request)
    {
        $empid = trim($request->empid);
        $advnum = trim($request->particular);
        $descript = trim($request->descript);
        $ornum = trim($request->ornum);
        $ordate = date("m/d/Y", strtotime($request->ordate));
        $oramount = trim($request->oramount);
        $orrem = trim($request->orrem);
        $amountbal = trim($request->amountbal);

        $pdate = date('F/Y', strtotime($ordate));
        $arrPdate = explode("/", $pdate);
        $pmonth = strtoupper($arrPdate[0]);
        $pyear = $arrPdate[1];

        try {
            DB::beginTransaction();
            DB::table('tAdvancesHist')
                ->insert([
                    'empid'     => $empid,
                    'AdvId'     => $advnum,
                    'descript'  => $descript,
                    'advdue'    => $oramount,
                    'pmonth'    => $pmonth,
                    'pyear'     => $pyear,
                    'advbal'    => $amountbal,
                    'advdate'   => $ordate,
                    'RefNumber' => $ornum,
                    'RefDate'   => $ordate,
                    'RefName'   => 'OR',
                    'Remarks'   => $orrem,
                ]);


            DB::commit();

            return response()->json(['message' => 'Record saved successfully!']);
        } catch (\Exception $e) {
            $good = false;
        }
    }

    // dmcm_getadvances.php
    public function getAdvances($empid)
    {
        $advances = DB::table('PIS.dbo.tAdvances')
            ->select('AdvNumber', 'advdesc', 'advdate')
            ->where('empid', $empid)
            ->where('done', 0)
            ->orderBy('advdesc')
            ->get();

        if (count($advances) <= 0) {
            return [];
        }

        foreach ($advances as $item) {
            $item->AdvNumber = trim($item->AdvNumber);
            $item->advdesc = trim(strtoupper($item->advdesc));
            $item->advdate = date("m/d/Y", strtotime($item->advdate));
            $item->label = $item->advdesc . " | " . $item->advdate;
        }

        return $advances;
    }

    // dmcm_getempdaata.php
    public function getEmployeeDetails($empid, $empname)
    {
        $emp_details = DB::table('PIS.dbo.tEmployee')
            ->select('empid', 'Division', 'Department', 'PayCo');

        if ($empid == '') {
            $emp_details = $emp_details->where('Wname', $empname);
        } else {
            $emp_details = $emp_details->where('empid', $empid);
        }

        $emp_details = $emp_details->first();

        if ($emp_details) {
            $empid = is_null($emp_details->empid) ? $empid : trim($emp_details->empid);
            $pbranch = trim(strtoupper($emp_details->PayCo));

            if ($pbranch == 'Mortuary-CDO') {
                $pbranch = 'Eternal Chapels - Cagayan De Oro';
            } else if ($pbranch == 'Mortuary-Naga') {
                $pbranch = 'Eternal Chapels - Naga';
            } else if ($pbranch == 'Crematory') {
                $pbranch = 'Eternal Crematory - Baesa';
            }

            $branch_details = DB::table('PIS.dbo.lbBranch')
                ->where('BrLoc', $pbranch)
                ->value('BrCode');

            $pbranchcde = trim($branch_details);

            $info = $empid . "|" . $pbranchcde . "|" . $pbranch;
        } else {
            $info = $empid . "||";
        }

        return $info;
    }

    // dmcm_getempdaata.php
    public function getAmount($empid, $advnumber)
    {
        $advances = DB::table('PIS.dbo.tAdvances')
            ->where('empid', $empid)
            ->where('AdvNumber', $advnumber)
            ->where('done', 0)
            ->first();

        if ($advances) {
            $advdue = floatval($advances->advdue);
            $advamount = floatval($advances->advamount);
            $amountpaid = 0;
            $pmonth = '';
            $pyear = '';

            $advanceHist = DB::table('PIS.dbo.tAdvancesHist')
                ->where('empid', $empid)
                ->where('AdvId', $advnumber)
                ->orderBy('AdvNumber', 'desc')
                ->first();

            if ($advanceHist) {
                $amountpaid = DB::connection('pis')
                    ->table('tAdvancesHist')
                    ->where('empid', $empid)
                    ->where('AdvId', $advnumber)
                    ->sum('advdue');

                $amountpaid = floatval($amountpaid);
                $pmonth = trim($advanceHist->pmonth);
                $pyear = trim($advanceHist->pyear);

                $info = $advdue . "|" . $amountpaid . "|" . $pmonth . "|" . $pyear . "|" . $advamount . "|" . trim(strtoupper($advances->advdesc));
            }
        }

        return $info;
    }

    // dmcm_ledger_start.php
    public function getEmployees()
    {
        $employees = DMCMHead::select('name', 'empid')
            ->where('status', '<=', 1)
            ->distinct()
            ->orderBy('name')
            ->get();

        if (!$employees) {
            return;
        }

        foreach ($employees as $item) {
            $item->empid = trim(strtoupper($item->empid));
            $item->name = trim(strtoupper($item->name));
        }

        return $employees;
    }

    public function getRefType($type, $BrCode, $refno)
    {
        $jvnum  = 0;

        if ($type == 'DV') {
            $dv = DB::table('TFINANCE.dbo.tDvHead')
                ->select('paidamount', 'particulars', 'jvnumber', 'jvbrcode')
                ->where('brcode', $BrCode)
                ->where('dvnumber', $refno)
                ->first();

            $refno = trim($dv->jvnumber);
            $BrCode = trim($dv->jvbrcode);

            if ($dv) {
                $jvnum = intval($dv->jvnumber);
                $info = floatval($dv->paidamount) . "|" . trim($dv->particulars);
            } else {
                $info = "0|";
            }
        }

        if ($jvnum >= 1) {

            $jvDv = DB::table('TFINANCE.dbo.tJvDvHead')
                ->join('TFINANCE.dbo.tJvDvBody', function ($join) {
                    $join->on('TFINANCE.dbo.tJvDvHead.brcode', '=', 'TFINANCE.dbo.tJvDvBody.brcode')
                        ->on('TFINANCE.dbo.tJvDvHead.jvnumber', '=', 'TFINANCE.dbo.tJvDvBody.jvnumber');
                })
                ->where('TFINANCE.dbo.tJvDvHead.brcode', $BrCode)
                ->where('TFINANCE.dbo.tJvDvHead.jvnumber', $refno)
                ->whereIn('acctcode', ['100 300', '100 1000', '200 1100'])
                ->orderByDesc('uniqueid')
                ->select('debit', 'credit', 'particulars', 'dvamount')
                ->first();

            if ($jvDv) {
                $info = floatval($jvDv->debit) . "|" . trim($jvDv->particulars);
            } else {
                $info = "0|";
            }
        }

        if ($type == 'JV') {
            $record = DB::connection('tfinance')
                ->table('tJvDvHead')
                ->join('tJvDvBody', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })
                ->select('debit', 'credit', 'particulars')
                ->where('tJvDvHead.brcode', $BrCode)
                ->where('tJvDvHead.jvnumber', $refno)
                ->whereIn('acctcode', ['100 300', '100 1000', '200 1100'])
                ->orderByDesc('uniqueid')
                ->first();

            if ($record) {
                $info = floatval($record->debit) . "|" . trim($record->particulars);
            } else {
                $info = "0|";
            }
        }

        return $info;
    }

    public function getPreviousSignatory()
    {
        $head = DMCMHead::orderBy('dmcm_no', 'desc')->first();

        if (empty($head)) {
            return [
                'preaparedby' => '',
                'checkedby' => '',
                'approvedby' => ''
            ];
        }

        $signatories = explode("^", $head->signatories);

        foreach ($signatories as $key => $value) {
            $emp_details = Employee::select('wname', 'positn')
                ->where('empid', trim($value))
                ->first();
            $signatories[$key] = trim($emp_details->wname);
        }

        return [
            'preaparedby' => trim($signatories[0]),
            'checkedby' => trim($signatories[1]),
            'approvedby' => trim($signatories[2])
        ];
    }

    public function getCompanies($brcode)
    {
        return DB::table('PIS.dbo.lbBranch')
            ->select('BrLoc')
            ->where('company', '<>', 'CONSTRUCTION')
            ->where('BrCode', $brcode)
            ->get();
    }
}
