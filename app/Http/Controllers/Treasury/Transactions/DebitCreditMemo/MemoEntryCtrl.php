<?php

namespace App\Http\Controllers\Treasury\Transactions\DebitCreditMemo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\Transactions\DebitCreditMemo\MemoHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\DMCMBody;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\DMCMLedger;
use App\Models\Finance\DVHead;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\IAPSUser;
use App\Models\Treasury\PISAdvances;
use App\Models\Treasury\PISAdvancesHist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemoEntryCtrl extends Controller
{
    private $dmcmHelper;

    public function __construct()
    {
        $this->dmcmHelper = new MemoHelperCtrl();
    }

    protected $data_store = [
        'PayCoBrCode',
        'FirstDueDate',
        'memoType',
        'name',
        'empid',
        'sd',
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
        $memos = DMCMHead::orderBy('dmcm_no', 'desc')->get();

        if ($memos->isEmpty()) {
            return response()->json([]);
        }

        foreach ($memos as $memo) {
            $branch = LBBranch::where('BrCode', $memo->BrCode)->first();
            $particular = DMCMLedger::where('dmcm_no', $memo->dmcm_no)->first();

            $memo->particular = $particular ? $particular->advance_type : '';
            $memo->branch = $branch ? $branch->BrLoc : null;
        }

        // Update DMCM status if needed
        $this->updateDebitCreditMemoStatus();

        return response()->json($memos);
    }

    public function updateDebitCreditMemoStatus()
    {
        $dmcmRecords = DMCMHead::select('FirstDueDate', 'sd', 'AdvNumber')
            ->where('status', 0)
            ->orderBy('AdvNumber')
            ->get();

        foreach ($dmcmRecords as $record) {
            $sd = intval($record->sd);
            $advNumber = trim($record->AdvNumber);
            $firstDueDate = date("Y-m-d", strtotime($record->FirstDueDate));
            $oneMonthAgo = date("Y-m-d", strtotime('-1 month'));

            if ($sd > 0) {
                $advanceDone = PISAdvances::where('AdvNumber', $advNumber)
                    ->where('done', 1)
                    ->exists();

                $advanceHistExists = PISAdvancesHist::where('AdvId', $advNumber)
                    ->exists();

                $smAdvanceHistExists = DB::connection('tfinance')->table('PIS.dbo.tSMAdvanceHist')
                    ->where('AdvId', $advNumber)
                    ->exists();

                if ($advanceDone || $advanceHistExists || $smAdvanceHistExists) {
                    DMCMHead::where('AdvNumber', $advNumber)
                        ->update(['status' => 1]);
                }
            } else {
                if ($firstDueDate < $oneMonthAgo) {
                    DMCMHead::where('AdvNumber', $advNumber)
                        ->update(['status' => 1]);
                }
            }
        }
    }

    public function save(Request $request)
    {
        $refno = trim($request->refno);
        $memoType = trim($request->memoType);
        $ref_type = trim($request->ref_type) == "DISBURSEMENT VOUCHER"
            ? "DV" : "JV";

        $dvnumber = $ref_type == "DV" ? $refno : '0';
        $jvnum = $ref_type == "JV" ? $refno : '0';
        $reference = $ref_type . "#" . $refno;

        $remarks = trim($request->remarks);
        $encodedby = trim($request->encoder) . '-' . date("m/d/Y");

        $division = $department = $brcode = '';
        if ($request->empid > 1) {
            $empDetails = $this->dmcmHelper->getEmpDetails($request->empid);
            $division = trim($empDetails->Division ?? '');
            $department = trim($empDetails->Department ?? '');
            $brcode = $this->dmcmHelper->getDivision($division)->BrCode ?? '';
        }

        $sign1 = $request->sign1 ?? '';
        $sign2 = $request->sign2 ?? '';
        $sign3 = $request->sign3 ?? '';

        $signatories = $sign1 . "^" . $sign2 . "^" . $sign3;

        try {
            DB::connection('tfinance')->beginTransaction();

            $dmcmnum = DMCMHead::max('dmcm_no');
            $dmcmnum = $dmcmnum ? $dmcmnum + 1 : 1;

            DMCMHead::create(
                $request->only($this->data_store) + [
                    'remarks'      => $remarks,
                    'TransDate'    => date("Y-m-d"),
                    'reference'    => $reference,
                    'department'   => $department,
                    'division'     => $division,
                    'BrCode'       => $brcode,
                    'dmcm_no'      => $dmcmnum,
                    'signatories'  => $signatories,
                    'encodedby'    => $encodedby,
                ]
            );

            $details = (object) [
                'dmcm_no'     => $dmcmnum,
                'empid'       => $request->empid,
                'dvnumber'    => $dvnumber,
                'jvnum'       => $jvnum,
                'signatories' => strtoupper(trim($sign1)) . "^" . strtoupper(trim($sign2)) . "^" . strtoupper(trim($sign3)),
                'encodedby'   => $encodedby,
                'memotype'    => $memoType,
                'brcode'      => $brcode,
                'PayCoBrCode' => $request->PayCoBrCode,
                'name'        => $request->name,
                'firstduedate' => $request->FirstDueDate,
            ];

            $this->createBody('new', $request->body, $details);

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'Record saved successfully!'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $dmcmnum)
    {
        $encodedby = trim($request->encoder) . '-' . date("m/d/Y");
        $dmcm = DMCMHead::find($dmcmnum);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found!'], 404);
        }

        $refType = trim($request->ref_type) == "DISBURSEMENT VOUCHER" ? "DV" : "JV";
        $reference = $refType . "#" . $request->refno;
        $encodedby = trim($dmcm->encodedby) . ' | ' . $encodedby;

        $sign = DMCMHead::where('dmcm_no', $dmcmnum)->first();
        $signatories = explode("^", trim($sign->signatories));
        $newSign = $signatories[0] . "^" . $request->emp_sign2 . "^" . $request->emp_sign3;

        $division = $department = $brcode = '';
        if ($request->empid > 1) {
            $empDetails = $this->dmcmHelper->getEmpDetails($request->empid);
            $division = trim($empDetails->Division ?? '');
            $department = trim($empDetails->Department ?? '');
            $brcode = $this->dmcmHelper->getDivision($division)->BrCode ?? '';
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            DMCMHead::where('dmcm_no', $dmcmnum)
                ->update([
                    'BrCode'       => $brcode,
                    'PayCoBrCode'  => $request->PayCoBrCode,
                    'advid'        => $request->advid,
                    'TransDate'    => date("Y-m-d"),
                    'FirstDueDate' => $request->FirstDueDate,
                    'memoType'     => $request->memoType,
                    'name'         => $request->name,
                    'empid'        => $request->empid,
                    'division'     => $division,
                    'department'   => $department,
                    'reference'    => $reference,
                    'remarks'      => $request->remarks,
                    'sd'           => $request->sd,
                    'AdvNumber'    => $request->AdvNumber,
                    'signatories'  => $newSign,
                    'encodedby'    => $encodedby,
                ]);

            DMCMBody::where('dmcm_no', $dmcmnum)
                ->where('BrCode', $brcode)
                ->delete();

            DMCMLedger::where('dmcm_no', $dmcmnum)
                ->where('BrCode', $brcode)
                ->delete();

            $headDetails = (object) [
                'dmcm_no'      => $dmcmnum,
                'brcode'       => $brcode,
                'paycobrcode'  => $request->PayCoBrCode,
                'empid'        => $request->empid,
                'empname'      => $request->name,
                'memotype'     => $request->memoType,
                'jvnum'        => $request->jvnum,
                'dvnumber'     => $request->dvnumber,
                'transdate'    => date("Y-m-d"),
                'firstduedate' => $request->FirstDueDate,
                'encodedby'    => $encodedby,
            ];

            $this->createBody('edit', $request->body, $headDetails);

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'Record updated successfully!']);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 400);
        }
    }

    public function createBody($type = "new", $dmcmbody, $details)
    {
        if (empty($dmcmbody) || empty($details)) {
            return;
        }

        $dmcm_no      = $details->dmcm_no ?? null;
        $empid        = $details->empid ?? null;
        $brcode       = $details->brcode ?? null;
        $advnum       = $details->AdvNumber ?? 0;
        $memotype     = $details->memotype ?? null;
        $jvnum        = $details->jvnum ?? null;
        $dvnumber     = $details->dvnumber ?? null;
        $PayCoBrcode  = $details->PayCoBrCode;
        $name         = $details->name ?? null;
        $firstduedate = $details->firstduedate ?? null;

        foreach ($dmcmbody as $data) {
            $advid       = trim($data['advid'] ?? '');
            $particulars = trim($data['particulars'] ?? '');
            $monthly_due = floatval($data['monthly_due'] ?? 0);
            $advamount   = floatval($data['advamount'] ?? 0);

            $advdue = $monthly_due ?: $advamount;
            $debit = $memotype == 'Debit' ? $advamount : 0;
            $credit = $memotype == 'Credit' ? $advamount : 0;

            if ($particulars)
                $particular_details = explode(' | ', $particulars);

            if ($type === 'new') {
                PISAdvances::create([
                    'empid'     => $empid,
                    'advid'     => $advid,
                    'advdesc'   => $particular_details[1] ?? '',
                    'refno'     => $dmcm_no,
                    'advdue'    => $advdue,
                    'advamount' => $advamount,
                    'advdate'   => $firstduedate,
                    'advBal'    => $advamount,
                    'done'      => 0,
                ]);

                $max = PISAdvances::max('AdvNumber');
                $advnum = intval($max);
            }

            DMCMHead::where('BrCode', $brcode)
                ->where('dmcm_no', $dmcm_no)
                ->update(['AdvNumber' => $advnum]);

            DMCMBody::create([
                'dmcm_no'     => $dmcm_no,
                'BrCode'      => $brcode,
                'particulars' => $particulars,
                'debit'       => $debit,
                'credit'      => $credit,
                'monthly_due' => $advdue,
            ]);

            DMCMLedger::create([
                'BrCode'         => $brcode,
                'PayCoBrCode'    => $PayCoBrcode,
                'name'           => $name,
                'advance_type'   => $particular_details[1] ?? '',
                'memo_type'      => $memotype,
                'dmcm_no'        => $dmcm_no,
                'AdvNumber'      => $advnum,
                'jvnum'          => $jvnum,
                'dvnumber'       => $dvnumber,
                'TransDate'      => date("Y-m-d"),
                'memo_amount'    => $advamount,
                'memo_bal'       => $advamount,
                'monthly_due'    => 0,
                'ledger_remarks' => 'Beginning Balance',
                'done'           => 0,
            ]);

            if ($type === 'edit') {
                PISAdvances::where('AdvNumber', $advnum)
                    ->update([
                        'empid'     => $empid,
                        'advid'     => $advid,
                        'advdesc'   => $particular_details[1] ?? '',
                        'advamount' => $advamount,
                        'advdate'   => $firstduedate,
                        'advdue'    => $advdue,
                    ]);
            }
        }
    }

    public function edit($dmcm_no)
    {
        $dmcm = DMCMHead::find($dmcm_no);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found!'], 404);
        }

        // Determine reference type
        $dmcm->ref_type = strtoupper(substr($dmcm->reference, 0, 2)) == 'DV'
            ? 'DISBURSEMENT VOUCHER'
            : 'JOURNAL VOUCHER';

        $dmcm->sd = $dmcm->sd == 1;
        $dmcm->debit = $dmcm->memoType === 'Debit';
        $dmcm->credit = $dmcm->memoType === 'Credit';
        $dmcm->refno = strtoupper(substr($dmcm->reference, 3));
        $dmcm->company = $this->dmcmHelper->getBranchDetails($dmcm->PayCoBrCode)->BrLoc ?? '';

        // Format signatories
        $signatories = explode("^", trim($dmcm->signatories));
        foreach ($signatories as $i => $empid) {
            $emp = $this->dmcmHelper->getEmpDetails($empid);
            $dmcm->{'sign' . ($i + 1)} = strtoupper(trim($emp['wname'] ?? ''));
            $dmcm->{'empsign' . ($i + 1)} = $emp['empid'] ?? '';
        }

        // Retrieve DMCM body details
        $dmcm->body = DMCMBody::where('dmcm_no', $dmcm_no)
            ->where('BrCode', $dmcm->BrCode)
            ->get(['uid', 'particulars', 'monthly_due', 'debit', 'credit']);

        return response()->json($dmcm);
    }

    public function cancel($dmcmnum)
    {
        $dmcm = DMCMHead::find($dmcmnum);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        try {
            DB::connection('tfinance')->beginTransaction();

            // Update DMCM status to cancelled
            $dmcm->update(['status' => 2]);

            // Mark related advances as done
            PISAdvances::where('refno', $dmcmnum)
                ->update(['done' => 1]);

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'Record cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction error: ' . $e->getMessage()], 500);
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

        $dmcm_head = DMCMHead::join('TFINANCE.dbo.tDmCm_Ledger', function ($join) {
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

        $advancesHist = PISAdvancesHist::where('AdvId', $AdvNumber)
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
        $ornumber = trim($request->ornumber);
        $ordate = date("m/d/Y", strtotime($request->ordate));
        $oramount = trim($request->oramount);
        $remarks = trim($request->remarks);
        $amountbal = trim($request->amountbal);

        $pdate = date('F/Y', strtotime($ordate));
        $arrPdate = explode("/", $pdate);
        $pmonth = strtoupper($arrPdate[0]);
        $pyear = $arrPdate[1];

        try {
            DB::connection('pis')->beginTransaction();

            PISAdvancesHist::create([
                'empid'     => $empid,
                'AdvId'     => $advnum,
                'descript'  => $descript,
                'advdue'    => $oramount,
                'pmonth'    => $pmonth,
                'pyear'     => $pyear,
                'advbal'    => $amountbal,
                'advdate'   => $ordate,
                'RefNumber' => $ornumber,
                'RefDate'   => $ordate,
                'RefName'   => 'OR',
                'Remarks'   => $remarks,
            ]);

            DB::connection('pis')->commit();

            return response()->json(['message' => 'Transaction Completed!']);
        } catch (\Exception $e) {
            DB::connection('pis')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 500);
        }
    }

    // dmcm_getadvances.php
    public function getEmployeeAdvances($empid)
    {
        $advances = PISAdvances::select('AdvNumber', 'advdesc', 'advdate')
            ->where('empid', $empid)
            ->where('done', 0)
            ->orderBy('advdesc')
            ->get();

        if ($advances->isEmpty()) {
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

    // dmcm_getempdata.php
    public function getAmount($empid)
    {
        $advances = PISAdvances::where('empid', $empid)
            ->where('done', 0)
            ->get();

        if ($advances->isEmpty()) {
            return [];
        }

        $info = [];

        foreach ($advances as $advance) {
            $advanceHist = PISAdvancesHist::where('empid', $empid)
                ->where('AdvId', $advance->AdvNumber)
                ->orderBy('AdvNumber', 'desc')
                ->first();

            $adv_hist = PISAdvancesHist::where('empid', $empid)
                ->where('AdvId', $advance->AdvNumber)
                ->sum('advdue');

            $info[] = [
                'advdue'        => floatval($advance->advdue),
                'amountpaid'    => $advanceHist ? $adv_hist : 0,
                'pmonth'        => !empty($advanceHist->pmonth) ? trim($advanceHist->pmonth) : '',
                'pyear'         => !empty($advanceHist->pyear) ? trim($advanceHist->pyear) : '',
                'advamount'     => floatval($advance->advamount),
                'advdesc'       => strtoupper(trim($advance->advdesc)),
                'AdvNumber'     => trim($advance->AdvNumber),
            ];
        }

        return $info;
    }

    public function getRefType($type, $BrCode, $refno)
    {
        $jvnum  = 0;

        if ($type == 'DV') {
            $dv = DVHead::select('paidamount', 'particulars', 'jvnumber', 'jvbrcode')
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

            $jvDv = tJvDvHead::join('TFINANCE.dbo.tJvDvBody', function ($join) {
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
            $record = tJvDvHead::join('tJvDvBody', function ($join) {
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

        $signatories = explode("^", $head->signatories);

        if (count($signatories) === 0) {
            return [
                'preaparedby' => '',
                'checkedby' => '',
                'approvedby' => '',
                'sign1' => '',
                'sign2' => '',
                'sign3' => ''
            ];
        }

        $sign = [];

        foreach ($signatories as $key => $value) {
            $emp_details = Employee::select('wname', 'positn', 'EmpId')
                ->where('empid', trim($value))
                ->first();
            $signatories[$key] = trim($emp_details->wname);
            $sign[$key] = trim($emp_details->EmpId);
        }

        return [
            'preaparedby' => trim($signatories[0]),
            'checkedby' => trim($signatories[1]),
            'approvedby' => trim($signatories[2]),
            'sign1' => trim($sign[0]),
            'sign2' => trim($sign[1]),
            'sign3' => trim($sign[2]),
        ];
    }

    public function getCompanies($brcode)
    {
        return LBBranch::select('BrLoc')
            ->where('company', '<>', 'CONSTRUCTION')
            ->where('BrCode', $brcode)
            ->get();
    }

    public function getAdvances()
    {
        return DB::connection('tfinance')->table('PIS.dbo.lbAdvances')
            ->selectRaw("
                advid,
                UPPER(RTRIM(CONCAT('ADVANCES - ', details))) AS label,
                CONCAT(CAST(advid AS VARCHAR), ' | ', UPPER(RTRIM(CONCAT('ADVANCES - ', details)))) AS custom_value
            ")
            ->whereNotIn('details', ['EX-DEAL', 'FIDELITY BOND', 'TELEPHONE EXPENSES'])
            ->orderBy('details')
            ->get();
    }

    public function IAPSBranches()
    {
        return IAPSUser::selectRaw(
            "brcode,
            brloc,
            company,
            CONCAT(brcode, '|', brloc) as custom_value"
        )
            ->orderBy('company')
            ->orderBy('brloc')
            ->distinct()
            ->get();
    }
}
