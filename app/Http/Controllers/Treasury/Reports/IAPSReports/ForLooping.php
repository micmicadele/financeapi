<?php

namespace App\Http\Controllers\Treasury\Reports\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JvDvGpc;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ForLooping extends Controller
{

    public function getJVRBNumber($request, $include_jv, $exclude_jv)
    {
        $jvNumbers = array();
        if ($include_jv == 'yes') {
            $getJvDvHead = tJvDvHead::where('brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
            if (!$getJvDvHead) {
                return response()->json(['message' => 'No data found', 'Rows' => []], 400);
            }

            $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBwetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvBody);

            $getDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getDvBodyDetail);

            $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBeteen('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvAr);

            $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvGpc);
        } else {
            $getJvDvHead = tJvDvHead::where('brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('jvnumber', [$exclude_jv])
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
            if (!$getJvDvHead) {
                return response()->json(['message' => 'No data found', 'Rows' => []], 400);
            }

            $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvBody);


            $getJvDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvBodyDetail);

            $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvAr);

            $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($jvNumbers, $getJvDvGpc);
        }
        return collect($jvNumbers)->flatten(1)->pluck('acctcode')->values()->toArray();
    }

    // public function loopingJVRBAcctCodes(){

    // }


    public function checkingForCashFlow($requests)
    {
        $getDvChkData1 = DVCheckData::select('dvnumber')
            ->distinct()
            ->where('brcode', $requests->brcode)
            ->where(function ($query) use ($requests) {
                $query->where('checkstatus', '<=', 2)
                    ->orWhere(function ($q) use ($requests) {
                        $q->where('cancelledfrom', 'JV')
                            ->where('cancelledon', '<=', $requests->dateTo);
                    });
            })
            ->whereBetween('checkdate', [$requests->dateFrom, $requests->dateTo])
            ->orderBy('dvnumber')
            ->get();

        if (empty($getDvChkData1)) {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }


        $getDvChkData2 = DVCheckData::select('accountnumber', 'bank')
            ->distinct()
            ->where('brcode', $requests->brcode)
            ->where(function ($query) use ($requests) {
                $query->where('checkstatus', '<=', 2)
                    ->orWhere(function ($q) use ($requests) {
                        $q->where('cancelledfrom', 'JV')
                            ->where('cancelledon', '<=', $requests->dateTo);
                    });
            })
            ->whereBetween('checkdate', [$requests->dateFrom, $requests->dateTo])
            ->orderBy('bank')
            ->get();

        if (empty($getDvChkData2)) {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }


        $getDvChkData3 = DVHead::select('tDvHead.dvnumber')
            ->distinct()
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })
            ->where('tDvHead.brcode', $requests->brcode)
            ->whereBetween('dvdate', [$requests->period1, $requests->period2])
            ->whereRaw("SUBSTRING(acctcode,1,10) = ?", ['100 100-02'])
            ->whereNotIn('tDvHead.dvnumber', function ($query) use ($requests) {
                $query->select('dvnumber')
                    ->from('tDvChkData')
                    ->where('brcode', $requests->brcode);
            })
            ->orderBy('tDvHead.dvnumber')
            ->get();



        return ['dvnumbers' => $getDvChkData1, 'accountnumbers' => $getDvChkData2, 'dvheads' => $getDvChkData3];
    }
}
