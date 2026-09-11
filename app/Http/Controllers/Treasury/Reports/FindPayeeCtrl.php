<?php

namespace App\Http\Controllers\Treasury\Reports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use Illuminate\Http\Request;

class FindPayeeCtrl extends Controller
{
    //
    public function fetchPayeeData(Request $request) {}

    private function getData(object $params)
    {
        $dv_query = DVHead::selectRaw('cancelled, tDvHead.dvnumber, tDvHead.dvdate, tDvHead.payee AS origpayee, tDvHead.particulars, tDvChkData.uid, tDvChkData.brcode, tDvChkData.dvnumber AS Expr1, tDvChkData.bank, tDvChkData.accountnumber, tDvChkData.checkdate, tDvChkData.checknumber, tDvChkData.checkamount, tDvChkData.checkstatus, tDvChkData.payee, tDvChkData.tin, tDvChkData.remarks, transmitdate, transmitfor, preparedon, releasedon, clearedon, schedreldate')
            ->leftJoin('tDvChkData', function ($join) {
                $join->on('tDvHead.dvnumber', 'tDvChkData.dvnumber');
                $join->on('tDvHead.brcode', 'tDvChkData.brcode');
            })
            ->where('tDvHead.brcode', '=', $params->branch_code);

        if ($params->start_period && $params->end_period) {
            $dv_query->whereBetween('tDvHead.dvdate', [$params->start_period, $params->end_period]);
        }

        $dv_query->where(function ($query) use ($params) {
            $query->where(function ($query) use ($params) {
                $query->where('tDvHead.payee', 'like', '%' . $params->payee . '%');
            })
                ->orWhere(function ($query) use ($params) {
                    $query->where('tDvChkData.payee', 'like', '%' . $params->payee . '%');
                });
        });

        $dv_data = $dv_query->orderBy('tDvHead.dvnumber')
            ->orderBy('tDvHead.dvdate')
            ->get();

        $payee_data = [];

        foreach ($dv_data as $dv) {

            $parameters = (object) [];

            $payee_data[] = $this->getDVDetails($parameters);
        }

        return $payee_data;
    }

    private function getDVDetails(object $params)
    {

        return (object) [];
    }
}
