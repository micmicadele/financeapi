<?php

namespace App\Http\Controllers\Finance\Gardens\DebitCreditMemo\MemoEntry;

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

class MemoCtrl extends Controller
{
    private $libraries;
    private $helper;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->helper = new MemoHelperCtrl();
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

    public function index()
    {
        return response()->json(DMCMHead::all());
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

    public function entry(Request $request)
    {
        $EmpId  = $request->EmpId;
        $brcode = $request->brcode;

        $dmcmnum = "Auto Generated";

        $employees = $this->helper->employees();

        $branches = $this->helper->IAPSBranches();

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
            $emp_details = $this->helper->getEmpDetails($request->empid);
            $division = trim($emp_details->Division);
            $department = trim($emp_details->Department);
            $brcode = $this->helper->getDivision($division)->BrCode;
        }

        $sign1 = $this->helper->getEmpDetails($request->prepby)->wname;
        $sign2 = $this->helper->getEmpDetails($request->chkby)->wname;
        $sign3 = $this->helper->getEmpDetails($request->appby)->wname;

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

    public function update(Request $request, $dmcmnum)
    {
        $encodedby = trim($request->empid) . '-' . date("m/d/Y");

        $dmcm = DMCMHead::find($dmcmnum);

        if (!$dmcm) {
            return response()->json(['message' => 'Record not found!']);
        }

        $encodedby = trim($dmcm->encodedby) . ' | ' . $encodedby;

        try {

            DB::beginTransaction();

            // TODO:
            DMCMHead::where('dmcm_no', $dmcmnum)
                ->update([
                    'BrCode'       => $request->brcode,
                    'PayCoBrCode'  => $request->paycobrcode,
                    'TransDate'    => $request->transdate,
                    'FirstDueDate' => $request->firstduedate,
                    'memoType'     => $request->memotype,
                    'name'         => $request->empname,
                    'empid'        => $request->empid,
                    'division'     => $request->division,
                    'department'   => $request->department,
                    'reference'    => $request->reference,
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

            $details = (object) [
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

            $this->createBody('edit', $request->dmcmbody, $details);

            DB::commit();
            return response()->json(['message' => 'Record updated successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaction Error!']);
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
            return response()->json(['message' => 'Record cancelled successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()]);
        }
    }

    public function print($brcode, $empid, $dmcmnum)
    {
        set_time_limit(0);
        $rundate = date("m/d/Y");
        $dmfile = "DM" . $dmcmnum . "_" . $rundate . ".pdf";
        $rowcnt = 0;
        $pdf_name = 'dmcm_print_' . $brcode . '_' . $dmcmnum . ".pdf";

        $dmcm_head = DMCMHead::select('*')
            ->where('dmcm_no', $dmcmnum)
            ->first();

        $brcode = trim($dmcm_head['brcode']);
        $PayCoBrcode = trim($dmcm_head['PayCoBrcode']);
        $TransDate = date("m/d/Y", strtotime($dmcm_head['TransDate']));
        $FirstDueDate = date("m/d/Y", strtotime($dmcm_head['FirstDueDate']));
        $memoType = trim(strtoupper($dmcm_head['memoType']));
        $empname = trim(strtoupper($dmcm_head['name']));
        $empid = trim($dmcm_head['empid']);
        $division = trim($dmcm_head['division']);
        $department = trim($dmcm_head['department']);
        $reference = trim($dmcm_head['reference']);
        $remarks = trim($dmcm_head['remarks']);
        $sd = intval($dmcm_head['sd']);
        $advnumber = trim($dmcm_head['AdvNumber']);
        $monthly_due = floatval($dmcm_head['monthly_due']);
        $signatories = trim($dmcm_head['signatories']);
        $arr1 = explode("^", trim($dmcm_head['signatories']));
        $status = intval($dmcm_head['status']);

        if ($status == 2) {
            $dsp_message = "CANCELLED";
        } else {
            $dsp_message = "";
        }

        if ($signatories) {
            $x = 0;
            while ($x < 3) {
                $signGet = $arr1[$x];
                $sign_details = $this->helper->getEmpDetails($signGet);

                if ($x == 0) {
                    $sign1 = trim(strtoupper($sign_details['wname']));
                }
                if ($x == 1) {
                    $sign2 = trim(strtoupper($sign_details['wname']));
                }
                if ($x == 2) {
                    $sign3 = trim(strtoupper($sign_details['wname']));
                }
                $x++;
            }
        }

        if ($PayCoBrcode == "") $PayCoBrcode = $brcode;

        $branch = $this->helper->getBranchDetails($brcode);

        $dmcm_body = DMCMBody::select('*')
            ->where('dmcm_no', $dmcmnum)
            ->first();

        $body = [];

        foreach ($dmcm_body as $data) {
            $rowcnt = $rowcnt + 1;

            $arrParticular =  explode(" | ", trim($data['particulars']));
            $myparticular = trim($arrParticular[1]);
            if ($memoType == "DEBIT") {
                $myamount = round(floatval($data['debit']), 2);
            }
            if ($memoType == "CREDIT") {
                $myamount = round(floatval($data['credit']), 2);
            }

            $body[] = [
                'advnumber' => $advnumber,
                'particular' => $myparticular,
                'monthly_due' => floatval($monthly_due),
                'amount' => floatval($myamount),
            ];
        }

        $dmcm_head->branch = $branch;

        $signatory = [
            'sign1' => $sign1,
            'sign2' => $sign2,
            'sign3' => $sign3
        ];

        $pdf = Pdf::loadView(
            'Treasury.DMCM.PrintingForms.dmcm-print',
            ['header' => $dmcm_head, 'body' => $body, 'signatories' => $signatory]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($pdf_name);
    }
}
