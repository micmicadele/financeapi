<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\AccountDetail;

use App\Http\Controllers\Controller;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Treasury\JvHead;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AccountDetailListingCtrl extends Controller
{
    //
    public function extractData(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'codes' => 'required',
            'date.*' => 'required',
            'branch_code' => 'required'
        ], [
            'codes.required' => 'Please indicate at least 1 account.',
            'date.*.required' => 'Please indicate date period.',
            'branch_code.required' => 'Please indicate branch.',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        $all_details = [];

        $accounts = $request->codes;

        try {
            foreach ($accounts as $account) {

                $param = (object) [
                    'branch_code' => $request->branch_code,
                    'date_from' => $request->date['start_period'],
                    'date_to' => $request->date['end_period'],
                    'account_code' => $account,
                ];

                $jv = $this->fromDV($param);
                $dv = $this->fromJV($param);
                $crj = $this->fromCRJ($param);

                $data = array_merge($jv, $dv, $crj);

                if (count($data) == 0) {
                    continue;
                }

                $all_details[] = [
                    'code' => $account,
                    'data' => $data
                ];
            }

            if (count($all_details) == 0) {
                return response()->json(['message' => 'No data found!'], 400);
            }

            if ($request->type == 'extract') {
                return response()->json($all_details);
            }

            //print
            $pdf = Pdf::loadView(
                'Treasury.PrintingForms.AccountsReceivable.ADL.ADL',
                ['data' => $all_details]
            )->setPaper('letter', 'landscape');

            return $pdf->stream('account_detail_listing.pdf');
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function fromDV(object $params)
    {
        $dv = [];

        $data = DVHead::selectRaw('dvnumber, rrfnumber, dvdate, particulars')
            ->whereBetween('dvdate', [$params->date_from, $params->date_to])
            ->where('brcode', $params->branch_code)
            ->where('cancelled', 0)
            ->orderBy('dvnumber', 'asc')
            ->get();

        foreach ($data as $dt) {
            $code_length = strlen($params->account_code);
            $rrf_numbers = explode(',', $dt->rrfnumber);

            if (count($rrf_numbers) == 0) {

                $details = DVBodyDetail::select('acctcode', 'acctname', 'debit', 'credit')
                    ->where('brcode', $params->branch_code)
                    ->where('dvnumber', $dt->dvnumber)
                    ->whereRaw('LEFT(acctcode, ?) = ?', [$code_length, $params->account_code])
                    ->get();

                if (count($details) == 0) {
                    $details = DVBody::select('acctcode', 'acctname', 'debit', 'credit')
                        ->where('brcode', $params->branch_code)
                        ->where('dvnumber', $dt->dvnumber)
                        ->whereRaw('LEFT(acctcode, ?) = ?', [$code_length, $params->account_code])
                        ->get();
                }

                foreach ($details as $body) {
                    $dv[] = (object) [
                        'dvnumber' => $dt->dvnumber,
                        'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $dt->dvdate))),
                        'rrfnum' => '',
                        'refdoc' => 'DV',
                        'refno' => '',
                        'particulars' => trim($dt->particulars),
                        'acctcode' => $body->acctcode,
                        'acctname' => $body->acctname,
                        'debit' => round(floatval($body->debit), 2),
                        'credit' => round(floatval($body->credit), 2),
                    ];
                }

                continue;
            }

            //if may rrf naman edi wow
            $rfv_details = RFVHead::selectRaw('rfvnum, remarks, rfvdate, particular')
                ->where('brcode', $params->branch_code)
                ->whereIn('rrfnum', $rrf_numbers)
                ->get();

            foreach ($rfv_details as $rfv) {

                if (trim($rfv->remarks) == 'PCV') {
                    $pcv_entries = PCVHead::selectRaw('tpcvbody.*, pcvdate, particular, rrfnum')
                        ->leftJoin('tpcvbody', function ($join) {
                            $join->on('tpcvbody.pcvnum', 'tpcvhead.pcvnum');
                            $join->on('tpcvbody.brcode', 'tpcvhead.brcode');
                        })
                        ->where('tpcvhead.brcode',  $params->branch_code)
                        ->where('tpcvhead.rfvnum', $rfv->rfvnum)
                        ->whereRaw('LEFT(tpcvbody.acctcode, ?) = ?', [$code_length, $params->account_code])
                        ->get();

                    foreach ($pcv_entries as $pcv) {
                        $dv[] = (object) [
                            'dvnumber' => $dt->dvnumber,
                            'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $dt->dvdate))),
                            'rrfnum' => $dt->rrfnum,
                            'refdoc' => 'PCV',
                            'refno' => $pcv->pcvnum,
                            'particulars' => trim($pcv->particular),
                            'acctcode' => $pcv->acctcode,
                            'acctname' => $pcv->acctname,
                            'debit' => round(floatval($pcv->debit), 2),
                            'credit' => round(floatval($pcv->credit), 2),
                        ];
                    }
                    continue;
                }

                //jv lat (hehe)
                $non_pcv = JvHead::selectRaw('tjvbody.acctcode, tjvbody.acctname, tjvbody.debit, tjvbody.credit')
                    ->leftJoin('tjvbody', function ($join) {
                        $join->on('tjvbody.jvnum', 'tjvhead.jvnum');
                        $join->on('tjvbody.brcode', 'tjvhead.brcode');
                    })
                    ->where('tjvhead.brcode',  $params->branch_code)
                    ->where('tjvhead.rfvnum', $rfv->rfvnum)
                    ->whereRaw('LEFT(tjvbody.acctcode, ?) = ?', [$code_length, $params->account_code])
                    ->get();

                if (count($non_pcv) == 0) {
                    $non_pcv = RFVBody::select('acctcode', 'acctname', 'debit', 'credit')
                        ->where('rfvnum', $rfv->rfvnum)
                        ->where('brcode', $params->branch_code)
                        ->whereRaw('LEFT(acctcode, ?) = ?', [$code_length, $params->account_code])
                        ->get();
                }

                foreach ($non_pcv as $non) {
                    $dv[] = (object) [
                        'dvnumber' => $dt->dvnumber,
                        'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $dt->dvdate))),
                        'rrfnum' => $dt->rrfnum,
                        'refdoc' => 'RFV',
                        'refno' => $rfv->rfvnum,
                        'particulars' => trim($rfv->particular),
                        'acctcode' => $non->acctcode,
                        'acctname' => $non->acctname,
                        'debit' => round(floatval($non->debit), 2),
                        'credit' => round(floatval($non->credit), 2),
                    ];
                }
            }
        }

        return $dv;
    }

    private function fromJV(object $params)
    {
        $jv = [];

        $jv_data = JvDvHead::select('jvnumber', 'bookdate', 'particulars')
            ->where('brcode', $params->branch_code)
            ->whereBetween('bookdate', [$params->date_from, $params->date_to])
            ->where('cancelled', 0)
            ->orderBy('jvnumber')
            ->get();

        foreach ($jv_data as $dt) {
            $code_length = strlen($params->account_code);

            //
            $jv_details = JvDvBodyDetail::select('acctcode', 'acctname', 'debit', 'credit')
                ->where('brcode', $params->branch_code)
                ->where('jvnumber', $dt->jvnumber)
                ->whereRaw('LEFT(acctcode, ?) = ?', [$code_length, $params->account_code])
                ->get();

            if (count($jv_details) == 0) {
                $jv_details = JvDvBody::select('acctcode', 'acctname', 'debit', 'credit')
                    ->where('brcode', $params->branch_code)
                    ->where('jvnumber', $dt->jvnumber)
                    ->whereRaw('LEFT(acctcode, ?) = ?', [$code_length, $params->account_code])
                    ->get();
            }

            foreach ($jv_details as $details) {

                $jv[] = (object) [
                    'dvnumber' => $dt->jvnumber,
                    'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $dt->bookdate))),
                    'rrfnum' => '',
                    'refdoc' => 'JV',
                    'refno' => $dt->jvnumber,
                    'particulars' => trim($dt->particulars),
                    'acctcode' => $details->acctcode,
                    'acctname' => $details->acctname,
                    'debit' => round(floatval($details->debit), 2),
                    'credit' => round(floatval($details->credit), 2),
                ];
            }
        }

        return $jv;
    }

    private function fromCRJ(object $params)
    {
        $arr = [];
        $code_length = strlen($params->account_code);

        $lot_codes = [
            '100 200',
            '100 200-01',
            '200 500',
            '200 500-01',
            '400 200',
            '400 200-01'
        ];

        if (in_array($params->account_code, $lot_codes)) {

            $code = $params->account_code;

            $crj_data = CRJHead::selectRaw('fin_tbl_crjlot.principal, fin_tbl_crjlot.interest, fin_tbl_crjlot.vat, fin_tbl_crjhead.ornumber, fin_tbl_crjhead.ordate')
                ->leftJoin('fin_tbl_crjlot', 'fin_tbl_crjhead.uid', 'fin_tbl_crjlot.headuid')
                ->where('fin_tbl_crjhead.brcode',  $params->branch_code)
                ->where('fin_tbl_crjhead.orstatus', 'GOOD')
                ->whereBetween('fin_tbl_crjhead.ordate', [$params->date_from, $params->date_to])
                ->get();

            foreach ($crj_data as $crj) {
                $data = (object) [
                    'dvnumber' => $crj->ornumber,
                    'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $crj->ordate))),
                    'rrfnum' => '',
                    'refdoc' => 'OR',
                    'refno' => $crj->ornumber,
                    'particulars' => 'From CRJ',
                    'acctcode' => '',
                    'acctname' => '',
                    'debit' => 0,
                    'credit' => 0,
                ];

                if ($code == '100 200' || $code == '100 200-01') {
                    $data->acctcode = '100 200-01';
                    $data->acctname = 'CONTRACTS RECEIVABLE LOT';
                    $data->debit = 0;
                    $data->credit = round(floatval($crj->principal), 2);
                }

                if ($code == '200 500' || $code == '200 500-01') {
                    $data->acctcode = '200 500-01';
                    $data->acctname = 'EVAT - OUTPUT TAX';
                    $data->debit = 0;
                    $data->credit = round(floatval($crj->vat), 2);
                }

                if ($code == '400 200' || $code == '400 200-01') {
                    $data->acctcode = '400 200-01';
                    $data->acctname = 'INTEREST INCOME - LOT';
                    $data->debit = 0;
                    $data->credit = round(floatval($crj->interest), 2);
                }

                $arr[] = $data;
            }
        }

        //sundries
        $crj_sundries = CRJSundries::selectRaw('fin_tbl_crjsundries.acctcode, lb_central_coa.acctname, fin_tbl_crjsundries.debit, fin_tbl_crjsundries.credit, fin_tbl_crjsundries.vat, fin_tbl_crjhead.ornumber, fin_tbl_crjhead.ordate')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'fin_tbl_crjhead.brcode')
            ->leftJoin('lb_central_coa', function ($join) {
                $join->on(
                    'lb_central_coa.acctcode',
                    '=',
                    'fin_tbl_crjsundries.acctcode'
                );

                $join->on(
                    'lb_central_coa.eg_group',
                    '=',
                    DB::raw("CASE
            WHEN lbBranch.Company = 'EGMPC' THEN 'GARDENS'
            ELSE lbBranch.Company
        END")
                );
            })
            ->where('fin_tbl_crjhead.brcode',  $params->branch_code)
            ->where('fin_tbl_crjhead.orstatus', 'GOOD')
            ->whereBetween('fin_tbl_crjhead.ordate', [$params->date_from, $params->date_to])
            ->whereRaw('LEFT(fin_tbl_crjsundries.acctcode, ?) = ?', [$code_length, $params->account_code])
            ->get();

        foreach ($crj_sundries as $sundries) {
            $account_name = trim($sundries->acctname ?? 'NOT DEFINED');
            $account_code = trim($sundries->acctcode);

            $vat = floatval($sundries->vat);

            if ($vat > 0) {
                $account_name = 'EVAT - OUTPUT TAX';
                $account_code = '200 500-01';
            }

            $arr[] = (object) [
                'dvnumber' => $sundries->ornumber,
                'dvdate' => date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $sundries->ordate))),
                'rrfnum' => '',
                'refdoc' => 'OR',
                'refno' => $sundries->ornumber,
                'particulars' => 'From CRJ',
                'acctcode' => $account_name,
                'acctname' => $account_code,
                'debit' => round(floatval($sundries->debit), 2),
                'credit' => round(floatval($sundries->credit), 2),
            ];
        }

        return $arr;
    }
}
