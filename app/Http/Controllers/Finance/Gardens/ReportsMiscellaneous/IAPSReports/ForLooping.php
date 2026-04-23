<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JvDvGpc;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ForLooping extends Controller
{

    public function getJVRBNumber($request,$include_jv,$exclude_jv){
        $jvNumbers = array();
        if ($include_jv == 'yes') {
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
                if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }

                $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBwetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($jvNumbers,$getJvDvBody);

                 $getDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                 ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($jvNumbers,$getDvBodyDetail);

                $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBeteen('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($jvNumbers,$getJvDvAr);

                  $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($jvNumbers,$getJvDvGpc);

            }else{
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('jvnumber',[$exclude_jv])
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
                if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }

                $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($jvNumbers,$getJvDvBody);


                $getJvDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($jvNumbers,$getJvDvBodyDetail);

                 $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($jvNumbers,$getJvDvAr);

                   $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($jvNumbers,$getJvDvGpc);
            }
             return collect($jvNumbers)->flatten(1)->pluck('acctcode')->values()->toArray();
    }

    public function loopingJVRBAcctCodes(){

    }
}
