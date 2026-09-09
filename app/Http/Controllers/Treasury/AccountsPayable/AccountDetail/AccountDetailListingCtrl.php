<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\AccountDetail;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AccountDetailListingCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        $all_details = [];

        $accounts = $request->accounts;

        foreach ($accounts as $account) {

            $param = (object) [
                'date_from' => $request->date_from,
                'date_to' => $request->date_to,
                'account_code' => '',
            ];

            $jv = $this->fromDV($param);
            $dv = $this->fromJV($param);
            $crj = $this->fromCRJ($param);

            $all_details = [
                'code' => $account,
                'data' => array_merge($jv, $dv, $crj)
            ];
        }

        return response()->json($all_details);
    }

    private function fromDV(object $data)
    {
        return [];
    }

    private function fromJV(object $data)
    {
        return [];
    }

    private function fromCRJ(object $data)
    {
        return [];
    }
}
