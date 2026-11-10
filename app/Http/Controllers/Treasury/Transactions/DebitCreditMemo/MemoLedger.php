<?php

namespace App\Http\Controllers\Treasury\Transactions\DebitCreditMemo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Treasury\Transactions\DebitCreditMemo\MemoHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemoLedger extends Controller
{
    private $libraries;
    private $helper;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->helper = new MemoHelperCtrl();
    }

    public function index()
    {
        $advances = DB::connection('tfinance')->table('PIS.dbo.lbAdvances')
            ->select('advid', 'details')
            ->whereNotIn('details', ['EX-DEAL', 'FIDELITY BOND', 'TELEPHONE EXPENSES'])
            ->orderBy('details')
            ->get();

        return response()->json($advances);
    }

    // dmcm_balance_save
    public function save(Request $request)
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
        $arrDate = explode("/", $pdate);
        $pmonth = strtoupper($arrDate[0]);
        $pyear = $arrDate[1];

        try {
            DB::beginTransaction();

            DB::connection('tfinance')->table('tAdvancesHist')->insert([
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

            return response()->json(['message' => 'Transaction Completed!'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // dmcmledger_print
    public function print($empname, $particular, $dmcm_no)
    {
        set_time_limit(0);

        $empname = trim($empname);
        $xparticular = trim($particular);
        $particular = str_replace("ampersign1", "&", $xparticular);

        $result = DB::connection('tfinance')->table('tDmCmHead')
            ->join('tdmcm_ledger', function ($join) {
                $join->on('tDmCmHead.dmcm_no', '=', 'tdmcm_ledger.dmcm_no')
                    ->on('tdmcm_ledger.AdvNumber', '=', 'tdmcm_ledger.AdvNumber')
                    ->on('tdmcm_ledger.BrCode', '=', 'tdmcm_ledger.BrCode');
            })
            ->where('tdmcm_ledger.dmcm_no', $dmcm_no)
            ->where('advance_type', $particular)
            ->where('tdmcm_ledger.name', $empname)
            ->where('status', '<=', 1)
            ->first();

        $BrCode = trim($result->BrCode);
        $PayCoBrCode = trim($result->PayCoBrCode);
        $empid = trim($result->empid);
        if ($empid <= 0) $empid = '';
        $division = trim($result->division);
        $department = trim($result->department);
        $TransDate = date("m/d/Y", strtotime($result->TransDate));
        $FirstDueDate = date("d-M Y", strtotime($result->FirstDueDate));
        $memoType = trim(strtoupper($result->memoType));
        $AdvNumber = trim($result->AdvNumber);
        $reference = trim($result->reference);
        $memofile = "memo_" . $dmcm_no . "_" . $BrCode . ".pdf";

        $result->branch = $this->libraries->getBranchDetails($BrCode);

        $body  = DB::connection('tfinance')->table('tDmCmBody')
            ->where('dmcm_no', $dmcm_no)
            ->where('BrCode', $BrCode)
            ->first();

        $debit = trim($body->debit);
        $credit = trim($body->credit);
        $monthly_due = trim($body->monthly_due);

        if ($debit <= 0) {
            $memo_amount = $credit;
        } else {
            $memo_amount = $debit;
        }

        $advancesHist = DB::connection('tfinance')->table('tAdvancesHist')
            ->where('AdvId', $AdvNumber)
            ->where('descript', $particular)
            ->orderBy('AdvNumber')
            ->get();

        if ($advancesHist) {
            $advbal = floatval($advancesHist[0]->advbal);
        }

        foreach ($result as $data) {
            $DueDate = date("M Y", strtotime($data->FirstDueDate));
            $monthly_due = floatval($data->monthly_due);
            $memo_bal = floatval($data->memo_bal);
            $ledger_remarks = trim($data->ledger_remarks);

            $body[] = [
                'DueDate'       => $DueDate,
                'monthly_due'   => $monthly_due,
                'memo_bal'      => $memo_bal,
                'ledger_remarks' => $ledger_remarks,
            ];
        }

        foreach ($advancesHist as $advances) {
            $pmonth = trim($advances->pmonth);
            $pyear = trim($advances->pyear);
            $DueDate = date("M Y", strtotime($pmonth . "" . $pyear));
            $monthly_due = floatval($advances->advdue);
            $memo_bal = floatval($memo_bal - $monthly_due);

            $body[] = [
                'DueDate'       => $DueDate,
                'monthly_due'   => $monthly_due,
                'memo_bal'      => $memo_bal,
                'ledger_remarks' => $ledger_remarks,
            ];
        }


        $pdf = Pdf::loadView(
            'Treasury.DMCM.PrintingForms.dmcm-print',
            ['header' => $result, 'body' => $body]
        )->setPaper('letter', 'landscape');

        return $pdf->stream($memofile);
    }
}
