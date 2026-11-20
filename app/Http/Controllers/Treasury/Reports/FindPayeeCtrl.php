<?php

namespace App\Http\Controllers\Treasury\Reports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVHead;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FindPayeeCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'branch_code' => 'required',
                'payee' => 'required',
            ],
            [
                'payee.required' => 'Please indicate payee.',
                'branch_code' => 'Please indicate branch!',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        try {

            $data = $this->getData($request);

            if (count($data) == 0) {
                return response()->json(['message' => 'No data found!'], 404);
            }

            if ($request->type == 'extract') {

                return response()->json(['data' => $data, 'message' => 'Data has been extracted!'], 200);
            }

            //print
            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.Reports.FindPayeeReport',
                ['data' => $data]
            )->setPaper('letter', 'landscape');

            return $pdf->stream('find_payee_report.pdf');
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function getData(object $params)
    {
        $dv_query = DVHead::selectRaw('lbBranch.company, lbBranch.mydb, tDvHead.cancelled, tDvHead.dvnumber, tDvHead.dvdate, tDvHead.payee AS origpayee, tDvHead.particulars, tDvChkData.uid, tDvChkData.brcode, tDvChkData.dvnumber AS Expr1, tDvChkData.bank, tDvChkData.accountnumber, tDvChkData.checkdate, tDvChkData.checknumber, tDvChkData.checkamount, tDvChkData.checkstatus, tDvChkData.payee, tDvChkData.tin, tDvChkData.remarks, transmitdate, transmitfor, preparedon, releasedon, clearedon, schedreldate')
            ->leftJoin('tDvChkData', function ($join) {
                $join->on('tDvHead.dvnumber', 'tDvChkData.dvnumber');
                $join->on('tDvHead.brcode', 'tDvChkData.brcode');
            })

            ->leftJoin('PIS.dbo.lbBranch', 'tDvChkData.brcode', '=', 'lbBranch.BrCode')
            ->where('tDvHead.brcode', '=', $params->branch_code);

        if ($params->start_period && $params->end_period) {
            $dv_query->whereBetween('tDvHead.dvdate', [$params->start_period, $params->end_period]);
        }

        $dv_query->where(function ($query) use ($params) {
            $query->where(function ($query) use ($params) {
                $query->where('tDvHead.payee', 'like', '%' . $params->payee . '%')
                    ->orWhere('tDvHead.payee', '=',  $params->payee);
            })
                ->orWhere(function ($query) use ($params) {
                    $query->where('tDvChkData.payee', 'like', '%' . $params->payee . '%')
                        ->orWhere('tDvChkData.payee', '=',  $params->payee);
                });
        });

        $dv_data = $dv_query->orderBy('tDvHead.dvnumber')
            ->orderBy('tDvHead.dvdate')
            ->get();

        $payee_data = [];

        foreach ($dv_data as $dv) {

            $parameters = (object) [
                'branch_code' => $dv->brcode,
                'dv_number' => $dv->dvnumber,
                'dv_date' =>  date('m/d/Y', strtotime(str_replace([':AM', ':PM'], '', $dv->dvdate))),
                'payee' =>  trim($dv->payee) ?? '-',
                'cancelled' => $dv->cancelled ?? 0,
                'main_payee' => trim($dv->origpayee) ?? '-',
                'particulars' => trim($dv->particulars) ?? '-',
                'transmit_date' => $dv->transmitdate ? date('m/d/Y', strtotime(str_replace([':AM', ':PM'], '', $dv->transmitdate))) : '-',
                'transmit_for' => $dv->transmitfor ?? '-',
                'check_number' => $dv->checknumber ?? '-',
                'check_status' => $dv->checkstatus ?? '-',
                'check_amount' => $dv->checkamount ?? '-',
                'check_date' => $dv->checkdate ? date('m/d/Y', strtotime(str_replace([':AM', ':PM'], '', $dv->checkdate))) : '-',
                'prepared_on' => $dv->preparedon ?? '-',
                'released_on' => $dv->releasedon ?? '-',
                'cleared_on' => $dv->clearedon ?? '-',
                'vouchers_payable' => 0,
                'sched_release_date' => $dv->schedreldate ?? '-',
                'my_database' => trim($dv->mydb),
                'company' => $dv->company,
            ];

            $payee_data[] = $this->getDVDetails($parameters);
        }

        return $payee_data;
    }

    private function getDVDetails(object &$params)
    {

        //fetch vp
        $vouchers_payable = DVBody::selectRaw("SUM(credit) as amount")
            ->where('tDvBody.dvnumber', $params->dv_number)
            ->where('tDvBody.brcode', $params->branch_code)
            ->whereRaw('tDvBody.acctcode IN (SELECT acctcode from ' . $params->my_database . '.dbo.lbCashAccts)')
            ->first();

        $params->vouchers_payable = $vouchers_payable->amount ?? '-';

        //determine payee
        $params->payee = $this->evaluatePayee($params);

        $params->check_status = $this->evaluateCheckStatus($params);

        return $params;
    }

    private function evaluatePayee(object &$params)
    {
        $payee = $params->payee;

        if ($payee == '') {
            $payee = $params->main_payee;
        }

        if (strtoupper(trim(substr($params->payee, 0, 4))) != strtoupper(trim(substr($params->main_payee, 0, 4)))) {
            $payee .= " [" . $params->main_payee . "]";
        }

        if ($params->cancelled > 0) {
            $payee = 'C A N C E L L E D';
        }

        return $payee;
    }

    private function evaluateCheckStatus(object &$params)
    {
        $status = '';
        $check_status = $params->check_status != '' ? intval($params->check_status) : '';

        $schedule_date =  ($params->sched_release_date) ?? date("n/j", strtotime(str_replace([':AM', ':PM'], '', $params->sched_release_date)));
        $prepared_on =  ($params->prepared_on) ?? date("n/j", strtotime(str_replace([':AM', ':PM'], '', $params->prepared_on)));
        $released_on =  ($params->released_on) ?? date("n/j", strtotime(str_replace([':AM', ':PM'], '', $params->released_on)));
        $cleared_on =  ($params->cleared_on) ?? date("n/j", strtotime(str_replace([':AM', ':PM'], '', $params->cleared_on)));


        if ($check_status == '') {
            return $status;
        }

        //check status

        switch ($check_status) {
            case 0:
                if ($prepared_on != '') {
                    $status = "PRE [" . $prepared_on . "]";
                }
                break;
            case 1:
                if ($released_on != '') {
                    $status = "REL [" . $released_on . "]";
                }
                break;
            case 2:
                if ($cleared_on != '') {
                    $status = "CLE [" . $cleared_on . "]";
                }
                break;
            case 4:
                $jv = DVCheckData::select('jvnumber')
                    ->leftJoin('tJvDvHead', function ($join) {
                        $join->on('tDvChkData.checknumber', 'tJvDvHead.checkno');
                        $join->on('tDvChkData.brcode', 'tJvDvHead.brcode');
                    })
                    ->where('tDvChkData.checknumber', $params->check_number)
                    ->where('tDvChkData.checkstatus', $check_status)
                    ->where('tDvChkData.Brcode', $params->branch_code)
                    ->where('tDvChkData.dvnumber', $params->dv_number)
                    ->first();

                if (!empty($jv)) {
                    $jv_stat = ' FROM JV#' . $jv->jvnumber;
                    $status = 'C A N C E L L E D ' . $jv_stat;
                    $params->check_amount = 0;
                }
                break;
            case 5:
                $status = 'NO CHECK';
                $params->check_date = '';
                $params->check_amount = 0;
                break;
        }

        if ($schedule_date) {
            if (substr($status, 0, 3) == "PRE") {
                $status = "4RL [" . $schedule_date . "]";
            }
        }

        return $status;
    }
}
