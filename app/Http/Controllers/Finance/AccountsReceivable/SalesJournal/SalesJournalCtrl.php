<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\tAtNeed;
use App\Models\Finance\tCashSales;
use App\Models\Finance\tExpand;
use App\Models\Finance\tJuansLife;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Finance\tLotBuybody;
use App\Models\Finance\tLotPrice;
use App\Models\Finance\tLots;
use App\Models\Finance\tOP_Modified;
use App\Models\Finance\tOrderpayment;
use App\Models\Finance\tPNPA;
use App\Models\Finance\tSlBody;
use App\Models\Finance\tSlHead;
use App\Models\Finance\tSlLots;
use App\Models\Finance\tTrivplan;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesJournalCtrl extends Controller
{

    //--gathering of data
    public function getAllData(Request $request)
    {
        $brcode = $request->brcode;
        $date1 =  $request->date_from;
        $date2 = $request->date_to;
        $date21 = date("m/d/Y", strtotime($date1)) . " 23:59";
        $curmonth = date("n", strtotime($date1));
        $curyear = date("Y", strtotime($date1));
        $prevdate1 = date("Y-m-d", strtotime(date("Y", strtotime($date1)) . "-" . date("m", strtotime($date1)) . "-1"));
        $prevdate2 = date("Y-m-d", strtotime('-1 day', strtotime($prevdate1)));
        $prevdate1 = date('Y-m-d', strtotime('-1 month', strtotime($prevdate1)));

        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }

        // dd($request);
        //return;
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [date('Y-m-d', strtotime($date1)), date('Y-m-d', strtotime($date2))])
            ->where('posted', 1)
            ->first();
        // return $sjhead;

        if (!$sjhead) {

            $sjheadDate = SalesJournalHead::where('brcode', $brcode)
                ->orderBy('contdate', 'desc')
                ->first();

            if (!$sjheadDate) {
            } else {
                return response()->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }

        //--Remove data
        $sjheads = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [date('Y-m-d', strtotime($date1)), date('Y-m-d', strtotime($date2))])
            ->get();

        foreach ($sjheads as $sjhead) {
            $del_uid = $sjhead->uid;

            SalesJournalHead::where('uid', $del_uid)->delete();
            SalesJournalLot::where('headuid', $del_uid)->delete();
            SalesJournalTrivantage::where('headuid', $del_uid)->delete();
        }

        //--All contracts
        $pnpas = DB::connection($brcode1)
            ->table('tPNPA')
            ->select('contractnumber', 'buyerscode', 'opnumber', 'contractdate', 'contractyear', 'lastname', 'firstname', 'middlename', 'cancelled', 'canceldate')
            ->whereDate('contractdate', '>=', date('Y-m-d', strtotime($date1)))
            ->whereDate('contractdate', '<=', date('Y-m-d', strtotime($date21)))
            ->get();

        foreach ($pnpas as $pnpa) {
            $contno = trim($pnpa->contractnumber);
            $contdate = substr($pnpa->contractdate, 0, 10);
            $contyear = $pnpa->contractyear;
            $buycode = trim($pnpa->buyerscode);
            $opnumber = trim($pnpa->opnumber);
            $client = rtrim($pnpa->lastname) . ', ' . rtrim($pnpa->firstname) . ' ' . rtrim($pnpa->middlename);
            $client = str_replace("Ñ", "N", utf8_encode($client));
            $client = str_replace("'", "`", $client);
            $cancel = $pnpa->cancelled ?? 0;
            $canceldate = $pnpa->canceldate ?? date("Y-m-d", strtotime("3000-01-01"));
            $discancelmonth = date("n", strtotime($canceldate));
            $discancelyear = date("Y", strtotime($canceldate));
            if ($cancel == 1 && $discancelmonth == $curmonth && $discancelyear == $curyear) {
                $client = "CANCELLED";
            }
            $dis_totalcontprice1 = 0;
            $dis_totalcontprice2 = 0;
            $addtolot = 0;

            //--Head
            $sales_head = (array) [
                'brcode',
                'contno' => $contno,
                'contdate' => $contdate,
                'contyear' => $contyear,
                'buyer' => $client,
                'remarks',
            ];

            try {
                SalesJournalHead::create($sales_head);

                DB::commit();
                return response()->json(['message' => "Saving has been successful!"]);
            } catch (QueryException $e) {

                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]);
            }

            //--UniqueId
            $uniqueId = SalesJournalHead::where('brcode', $brcode)
                ->where('contno', $contno)
                ->first();

            if ($uniqueId) {

                $headuid = $uniqueId->uid;

                $lotBuyBodies = DB::connection($brcode1)
                    ->table('tlotbuybody')
                    ->select('tlotbuybody.lotid', 'tlotbuybody.lotprice', 'tab1.areaname', 'tab1.areaid', DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'), 'tab1.lotstart', 'tab1.lotend', 'tab1.crypt_class')
                    ->leftJoin(DB::raw('(SELECT lotid, areaname, tlots.areaid, lotstart, lotend, crypt_class FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tab1'), 'tlotbuybody.lotid', '=', 'tab1.lotid')
                    ->where('buyerscode', '=', $buycode)
                    ->get();

                foreach ($lotBuyBodies as $lotId) {
                    $var1 = $lotId["lotid"];
                    $var2 = round(floatval($lotId["lotprice"]), 2);
                    $var3 = $lotId["areaid"];
                    $var4 = $lotId["areaname"];
                    $var5 = intval($lotId["nolots"]);
                    $var6 = intval($lotId["lotstart"]);
                    $var7 = intval($lotId["lotend"]);
                    $var10 = $lotId["crypt_class"];
                    $dis_totalcontprice1 += $var2;

                    $eternalPlan = DB::connection($brcode1)
                        ->table('tExpand')
                        ->where('brcode', '=', $brcode)
                        ->where('areaid', '=', $var3)
                        ->where('reporttag', '=', 'EPI')
                        ->first();

                    if (count($eternalPlan) > 0) {
                        $epi = 1;
                    } else {
                        $epi = 0;
                    }

                    $sales_lot = (array) [
                        'headuid' => $headuid,
                        'lotid' => $var1,
                        'areaid' => $var3,
                        'areaname' => $var4,
                        'lotprice' => $var2,
                        'lotstart' => $var6,
                        'lotend' => $var7,
                        'nolots' => $var5,
                        'saletype' => 2,
                        'category' => $var10,
                    ];

                    try {
                        SalesJournalLot::create($sales_lot);

                        DB::commit();
                        return response()->json(['message' => "Saving has been successful!"]);
                    } catch (QueryException $e) {

                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ]);
                    }
                }

                $trivPlans = DB::connection($brcode1)
                    ->table('tTrivplan')
                    ->where('contractnumber', $contno)->get();

                foreach ($trivPlans as $plan) {
                    $var1 = round(floatval($plan->trivamount), 2);
                    $var2 = strtoupper(trim($plan->trivtype));

                    if ($brcode === "021" && $var2 === "TRIVANTAGE GOLD") {
                        $var1 -= 3000;
                        $addtolot += 3000;
                    }

                    $var3 = $var1 - round($var1 / 1.12, 2);
                    $dis_totalcontprice2 += $var1;

                    $sales_triv = (array) [
                        'headuid' => $headuid,
                        'planprice' => $var1,
                        'vat' => $var3,
                        'sales' => $var1,
                        'trivtype' => $var2,
                        'saletype' => 2,
                        'category' => $var10,
                    ];

                    try {
                        SalesJournalTrivantage::create($sales_triv);

                        DB::commit();
                        return response()->json(['message' => "Saving has been successful!"]);
                    } catch (QueryException $e) {
                        // Something went wrong with the query
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ]);
                    }
                }

                if ($cancel == 1 && $discancelmonth == $curmonth && $discancelyear == $curyear) {
                    continue;
                }
            }

            //--OP
            $rsop = DB::connections($brcode1)
                ->table('top_modified')
                ->select(
                    'totalamount',
                    'atneed',
                    'spotcash as cashsale',
                    'promoamt as discount',
                    DB::raw('contractprice - trivantage as contractprice'),
                    'saleid',
                    'terms',
                    'mi as amortization',
                    DB::raw('(TotalDocFee) as docfee'),
                    'tab1.transsale',
                    'tab1.interestrate',
                    'tab1.remarks as prevcn',
                    'tab1.jl'
                )
                ->leftJoin('tslhead', 'tOP_Modified.opnumber', '=', 'tslhead.opnumber')
                ->leftJoin('tpnpa', 'tslhead.contractnumber', '=', 'tpnpa.contractnumber')
                ->select(
                    'tslhead.transsale as transsale',
                    'tslhead.interestrate as interestrate',
                    'tslhead.remarks as prevcn',
                    'tpnpa.jl as jl'
                )
                ->where('tOP_Modified.opnumber', $opnumber)
                ->first();

            if ($rsop->isEmpty()) {
                $rsop = DB::connections($brcode1)
                    ->table('tOrderPayment')
                    ->select(
                        'totalamount',
                        'atneed',
                        'cashsale',
                        'discount',
                        'contractprice',
                        'saleid',
                        'terms',
                        'amortization',
                        'docfee',
                        'tslhead.transsale',
                        'tslhead.interestrate',
                        'tslhead.remarks as prevcn',
                        'tpnpa.jl'
                    )
                    ->leftJoin('tslhead', 'tslhead.opnumber', '=', 'tOrderPayment.opnumber')
                    ->leftJoin('tpnpa', 'tslhead.contractnumber', '=', 'tpnpa.contractnumber')
                    ->where('tOrderPayment.opnumber', $opnumber)
                    ->get();
            }

            $rsop = DB::connections($brcode1)
                ->table('tPNPA')
                ->select(
                    'ContractPrice as totalamount',
                    'Cancelled as atneed',
                    'Cancelled as cashsale',
                    'Cancelled as discount',
                    'ContractPrice as contractprice',
                    'Printed as saleid',
                    'Cancelled as terms',
                    'Cancelled as amortization',
                    'Cancelled as docfee',
                    'tSlHead.TransSale as transsale',
                    'tSlHead.InterestRate as interestrate',
                    'tslhead.remarks as prevcn',
                    'tpnpa.jl'
                )
                ->leftJoin('tSlHead', 'tSlHead.ContractNumber', '=', 'tPNPA.ContractNumber')
                ->where('tPNPA.OPNumber', $opnumber)
                ->first();

            if ($rsop->isNotEmpty()) {
                $appinc = 0;
                $totalamt = round($rsop->totalamount, 2);
                $atneed = round($rsop->atneed, 2);
                $cash = round($rsop->cashsale, 2);
                $trans = $rsop->transsale ? strtoupper(trim($rsop->transsale)) : '';
                $jl = $rsop->jl ?? 0;
                $jlamt = 0;
                $prevcn = $rsop->prevcn ?? '';
                $prevcp = 0;
                $prevlots = 0;
                $contprice = round($rsop->contractprice, 2);
                $saleid = $rsop->saleid;
                $terms = $rsop->terms;
                $mi = round($rsop->amortization, 2);
                $intrate = intval(str_replace("%", "", $rsop->interestrate)) / 100;
                $docfee = ceil(round($rsop->docfee, 2));
                $netprice = $contprice - $docfee;
                $dis_pcf = round($netprice * 0.1, 2);
                $dis_vat = $netprice - round($netprice / 1.12, 2);
                $dis_sales = $contprice - $dis_pcf;

                $rsjl = DB::connections($brcode1)
                    ->table('tjuanslife')
                    ->where('contract', $contno)->first();
                $jl = $rsjl ? 1 : 0;

                if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                    if ($prevcn != "") {

                        $rsprevcn = DB::connections($brcode1)
                            ->table('tSlhead')
                            ->where('contractnumber', $prevcn)->first();
                        $prevcp = $rsprevcn ? round($rsprevcn->contractprice, 2) : 0;

                        $rsprevcn = DB::connections($brcode1)
                            ->table('tSllots')
                            ->where('contractnumber', $prevcn)->first();

                        if ($rsprevcn) {
                            $dislots = $rsprevcn->lots ?? "1";
                            $dislotsarray = explode("-", $dislots);
                            $prevlots = count($dislotsarray) > 1 ? intval($dislotsarray[1]) - intval($dislotsarray[0]) : 1;
                        } else {
                            $prevlots = 0;
                        }

                        //--Appraisal increase
                        $previousLots = DB::connections($brcode1)
                            ->table('tPNPA')
                            ->where('contractnumber', $prevcn)->first();

                        if ($previousLots) {
                            foreach ($previousLots->lots as $plot) {
                                $dis_lotid = $plot->lotid;
                                $dis_tprice = $plot->totalprice;
                                $dis_nprice = 0;

                                $lot = DB::connections($brcode1)
                                    ->table('tLots')
                                    ->selectRaw('(lotend - lotstart + 1) as nolots')
                                    ->where('lotid', $dis_lotid)
                                    ->first();

                                if ($lot) {
                                    $dis_nolots = $lot->nolots;
                                    $dis_blk = $lot->blk;
                                    $dis_area = $lot->areaid;
                                    $dis_sect = $lot->sectid;
                                    $dis_class = $lot->lotclass;
                                    $dis_perlot = 0;

                                    $lotPrice = DB::connections($brcode1)
                                        ->table('tLotPrice')
                                        ->where('areaid', $dis_area)
                                        ->where('sectid', $dis_sect)
                                        ->where(function ($query) use ($dis_blk) {
                                            $query->where('blk', $dis_blk)->orWhere('blk', 'ALL');
                                        })
                                        ->where('lotclass', $dis_class)
                                        ->orderBy('blk')
                                        ->first();

                                    if ($lotPrice) {
                                        $dis_perlot = $lotPrice->perlot;
                                        $dis_nprice += $dis_nolots * $dis_perlot;
                                    }
                                }

                                $old_lot_llp = round($dis_tprice * 0.78, 2);
                                $new_lot_llp = round($dis_nprice * 0.78, 2);
                                $diff1 = $new_lot_llp - $old_lot_llp;

                                if ($diff1 > 0) {
                                    $appinc += round($diff1 * 0.5, 2);
                                }
                            }
                        }
                    }
                }

                if ($jl == 1) $jlamt = 60;

                SalesJournalHead::where('uid', $headuid)->update([
                    'term' => $terms,
                    'intrate' => $intrate,
                    'instamt' => $mi,
                    'juanslife' => $jlamt,
                    'prevcn' => $prevcn,
                    'prevcp' => $prevcp,
                    'prevlots' => $prevlots,
                    'epi' => $epi
                ]);

                $dis_sales -= $appinc;
                $netprice += $addtolot;

                $rs_fp = DB::connections($brcode1)
                    ->table('tSlBody')
                    ->where('ContractNumber', $contno)
                    ->where('RunBal', 0)
                    ->whereDate('RefDate', '>=', $date1)
                    ->whereDate('RefDate', '<=', $date2)
                    ->where('saleid', 2)
                    ->orderByDesc('UniqueId')
                    ->first();

                if ($rs_fp && $saleid == 2) {
                    $acde_1 = explode("\r", $rs_fp->acctcode);
                    $dr_1 = explode("\r", $rs_fp->debit);
                    $cashdiscount = 0;

                    foreach ($acde_1 as $key => $tmpacde) {
                        if (trim($tmpacde) === "502 210") {
                            $cashdiscount = round(floatval(str_replace(",", "", $dr_1[$key])), 2);
                            break;
                        }
                    }

                    $netprice -= $cashdiscount;
                    $dis_pcf = round($netprice * 0.1, 2);
                    $dis_vat = $netprice - round($netprice / 1.12, 2);
                    $dis_sales = $netprice - $dis_pcf;

                    $dis_sales -= $appinc;
                    $netprice += $addtolot;

                    SalesJournalLot::where('headuid', $headuid)->update([
                        'saletype' => 1,
                        'amount' => $netprice,
                        'pcf' => $dis_pcf,
                        'docfee' => $docfee,
                        'markup' => 0,
                        'vat' => $dis_vat,
                        'sales' => $dis_sales,
                        'transtype' => $trans,
                        'appraisal' => $appinc
                    ]);

                    SalesJournalTrivantage::where('headuid', $headuid)->update(['saletype' => 1]);
                } else {
                    if ($saleid == 0 || $saleid > 2) {
                        $saleid = 2;
                    }

                    SalesJournalLot::where('headuid', $headuid)->update([
                        'saletype' => 1,
                        'amount' => $netprice,
                        'pcf' => $dis_pcf,
                        'docfee' => $docfee,
                        'markup' => 0,
                        'vat' => $dis_vat,
                        'sales' => $dis_sales,
                        'transtype' => $trans,
                        'appraisal' => $appinc
                    ]);

                    SalesJournalTrivantage::where('headuid', $headuid)->update(['saletype' => $saleid]);
                }

                $finTblSjhead = SalesJournalHead::where('brcode', $brcode)
                    ->where('contno', $contno)
                    ->first();

                if ($finTblSjhead) {
                    $headuid = $finTblSjhead->uid;
                    $mydocfee = $docfee;
                    $mypcf = $dis_pcf;

                    $results = DB::connections($brcode1)
                        ->table('tlotbuybody')
                        ->select(
                            'tlotbuybody.lotid',
                            'tlotbuybody.lotprice',
                            DB::raw('tab1.areaname'),
                            DB::raw('tab1.areaid'),
                            DB::raw('tab1.lotend - tab1.lotstart + 1 as nolots'),
                            'tab1.lotstart',
                            'tab1.lotend'
                        )
                        ->leftJoin(DB::raw('(SELECT lotid, areaname, tlots.areaid, lotstart, lotend FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) AS tab1'), 'tlotbuybody.lotid', '=', 'tab1.lotid')
                        ->where('buyerscode', $buycode)
                        ->get();

                    $howmanyloops = 0;
                    $noofloops = 0;
                    $totalnetprices = 0;
                    foreach ($results as $lot) {
                        $howmanyloops++;
                    }

                    foreach ($results as $lot) {
                        $noofloops++;
                        $var1 = $lot["lotid"];
                        $var2 = round(floatval($lot["lotprice"]), 2);
                        $var3 = $var2 / $dis_totalcontprice1;
                        $var4 = round($netprice * $var3, 2);
                        $var5 = ceil(round($dis_pcf * $var3, 2));
                        $var6 = ceil(round($docfee * $var3, 2));
                        $var7 = round($dis_vat * $var3, 2);
                        $var8 = round($dis_sales * $var3, 2);

                        if ($noofloops == $howmanyloops) {
                            $var4 = $netprice - $totalnetprices;
                        } else {
                            $totalnetprices += $var4;
                        }

                        if ($mydocfee > $var6) {
                            $mydocfee -= $var6;
                        } else {
                            $var6 = $mydocfee;
                        }

                        if ($mypcf > $var5) {
                            $mypcf -= $var5;
                        } else {
                            $var5 = $mypcf;
                        }

                        SalesJournalLot::where('headuid', $headuid)
                            ->where('lotid', $var1)
                            ->update([
                                'amount' => $var4,
                                'pcf' => $var5,
                                'docfee' => $var6,
                                'vat' => $var7,
                                'sales' => $var8
                            ]);
                    }
                }

                //--AT NEED
                if ($atneed > 0) {
                    $getAtNeed = DB::connections($brcode1)
                        ->table('tAtNeed')
                        ->select(
                            'tatneed.lotid',
                            'tatneed.lotprice',
                            'tatneed.atneed',
                            'tab1.lotprice as origprice',
                            'tab1.totalprice as origtotalprice',
                            DB::raw('tatneed.lotprice - tab1.lotprice as docfee'),
                            DB::raw('tatneed.atneed - tab1.lotprice as markup'),
                            DB::raw('tlots.lotend - tlots.lotstart + 1 as nolots')
                        )
                        ->leftJoin('tlotbuybody as tab1', function ($join) use ($buycode) {
                            $join->on('tatneed.lotid', '=', 'tab1.lotid')
                                ->where('tab1.buyerscode', $buycode);
                        })
                        ->leftJoin('tlots', 'tatneed.lotid', '=', 'tlots.lotid')
                        ->where('tlots.opnumber', $opnumber)
                        ->get();

                    if ($getAtNeed->count() > 0) {
                        $record = $getAtNeed->first();

                        $totallotprice = round(floatval($record->origtotalprice), 2);
                        $lotid = trim($record->lotid);
                        $nolots = $record->nolots;
                        $amount = round(floatval($record->origprice), 2);
                        $pcf = round($amount * 0.1, 2);
                        $docfee = ceil(round(floatval($record->docfee), 2));
                        $markup = round(floatval($record->markup), 2);
                        $vat = $amount - round($amount / 1.12, 2);
                        $sales = $amount + $docfee - $pcf;

                        $totallotprice = max($totallotprice, 1);

                        $howmanylots = $nolots * ($amount / $totallotprice);
                        $remainlots = $nolots - $howmanylots;

                        if ($nolots == 1) {
                            SalesJournalLot::where('headuid', $headuid)
                                ->where('lotid', $lotid)
                                ->update([
                                    'saletype' => 1,
                                    'amount' => $amount,
                                    'pcf' => $pcf,
                                    'docfee' => $docfee,
                                    'markup' => $markup,
                                    'vat' => $vat,
                                    'sales' => $sales
                                ]);
                        } else {
                            SalesJournalLot::where('headuid', $headuid)
                                ->where('lotid', $lotid)
                                ->update([
                                    'nolots' => $remainlots
                                ]);

                            $resultsAtneed = DB::connections($brcode1)
                                ->table('tlotbuybody')
                                ->select(
                                    'tlotbuybody.lotid',
                                    'tlotbuybody.lotprice',
                                    'tab1.areaname',
                                    'tab1.areaid',
                                    DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'),
                                    'tab1.lotstart',
                                    'tab1.lotend'
                                )
                                ->leftJoin('tlots as tab1', function ($join) {
                                    $join->on('tlotbuybody.lotid', '=', 'tab1.lotid')
                                        ->leftJoin('lbbranchlotarea', 'tab1.areaid', '=', 'lbbranchlotarea.areaid');
                                })
                                ->where('tlotbuybody.buyerscode', $buycode)
                                ->where('tlotbuybody.lotid', $lotid)
                                ->get();

                            foreach ($resultsAtneed as $lot) {
                                $var1 = $lot["lotid"];
                                $var2 = round(floatval($lot["lotprice"]), 2);
                                $var3 = $lot["areaid"];
                                $var4 = $lot["areaname"];
                                $var5 = $lot["nolots"];
                                $var6 = $lot["lotstart"];
                                $var7 = $lot["lotend"];

                                SalesJournalLot::create([
                                    'headuid' => $headuid,
                                    'lotid' => $var1,
                                    'areaid' => $var3,
                                    'areaname' => $var4,
                                    'lotprice' => $var2,
                                    'lotstart' => $var6,
                                    'lotend' => $var7,
                                    'nolots' => $howmanylots,
                                    'saletype' => 1,
                                    'amount' => $amount,
                                    'pcf' => $pcf,
                                    'docfee' => $docfee,
                                    'markup' => $markup,
                                    'vat' => $vat,
                                    'sales' => $sales,
                                    'transtype' => $trans
                                ]);
                            }
                        }
                    }

                    //--CASH
                    if ($cash > 0) {
                        $resultsCash = DB::connections($brcode1)
                            ->table('tcashsales')
                            ->select(
                                'tcashsales.lotid',
                                'tcashsales.lotprice',
                                'tcashsales.cashsale',
                                'tcashsales.qty',
                                'tcashsales.docfee',
                                'tab1.lotprice as origprice',
                                'tab1.totalprice as origtotalprice',
                                DB::raw('tcashsales.totallotprice - tcashsales.cashsale as discount'),
                                DB::raw('tlots.lotend - tlots.lotstart + 1 as nolots')
                            )
                            ->leftJoin(DB::raw("(SELECT lotid, lotprice, totalprice FROM tlotbuybody WHERE buyerscode='$buycode') as tab1"), 'tcashsales.lotid', '=', 'tab1.lotid')
                            ->leftJoin('tlots', 'tcashsales.lotid', '=', 'tlots.lotid')
                            ->where('opnumber', $opnumber)
                            ->get();

                        if ($resultsCash->count() > 0) {
                            $recordCash = $resultsCash->first();

                            $totallotprice = round(floatval($recordCash->origtotalprice), 2);
                            $lotid = trim($recordCash->lotid);
                            $nolots = $recordCash->nolots;
                            $amount = round(floatval($recordCash->cashsale), 2);
                            $pcf = round($amount * 0.1, 2);
                            $docfee = ceil(round(floatval($recordCash->docfee), 2));
                            $vat = $amount - round($amount / 1.12, 2);
                            $sales = $amount + $docfee - $pcf;

                            $howmanylots = intval($recordCash->qty);
                            $remainlots = $nolots - $howmanylots;

                            if ($nolots == 1) {
                                SalesJournalLot::where('headuid', $headuid)
                                    ->where('lotid', $lotid)
                                    ->update([
                                        'saletype' => 1,
                                        'amount' => $amount,
                                        'pcf' => $pcf,
                                        'docfee' => $docfee,
                                        'vat' => $vat,
                                        'sales' => $sales
                                    ]);
                            } else {
                                SalesJournalLot::where('headuid', $headuid)
                                    ->where('lotid', $lotid)
                                    ->update([
                                        'nolots' => $remainlots
                                    ]);

                                $resultsLot = DB::connections($brcode1)
                                    ->table('tlotbuybody')
                                    ->select(
                                        'tlotbuybody.lotid',
                                        'tlotbuybody.lotprice',
                                        'tab1.areaname',
                                        'tab1.areaid',
                                        DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'),
                                        'tab1.lotstart',
                                        'tab1.lotend'
                                    )
                                    ->leftJoin('tlots as tab1', 'tlotbuybody.lotid', '=', 'tab1.lotid')
                                    ->leftJoin('lbbranchlotarea', 'tlots.areaid', '=', 'lbbranchlotarea.areaid')
                                    ->where('tlotbuybody.buyerscode', $buycode)
                                    ->where('tlotbuybody.lotid', $lotid)
                                    ->get();

                                foreach ($resultsLot as $lot) {
                                    $var1 = $lot->lotid;
                                    $var2 = round(floatval($lot->lotprice), 2);
                                    $var3 = $lot->areaid;
                                    $var4 = $lot->areaname;
                                    $var5 = $lot->nolots;
                                    $var6 = $lot->lotstart;
                                    $var7 = $lot->lotend;

                                    SalesJournalLot::create([
                                        'headuid' => $headuid,
                                        'lotid' => $var1,
                                        'areaid' => $var3,
                                        'areaname' => $var4,
                                        'lotprice' => $var2,
                                        'lotstart' => $var6,
                                        'lotend' => $var7,
                                        'nolots' => $howmanylots,
                                        'saletype' => 1,
                                        'amount' => $amount,
                                        'pcf' => $pcf,
                                        'docfee' => $docfee,
                                        'vat' => $vat,
                                        'sales' => $sales,
                                        'transtype' => $trans
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    //--Posting
    public function postSJ(Request $request)
    {

        $brcode = $request->brcode;
        $date1 = date("m/d/Y", strtotime($request->date_from));
        $date2 = date("m/d/Y", strtotime($request->date_to));
        $jvno = "";
        $curr_year = date("Y", strtotime($date1));
        $today = date("m/d/Y");
        $monthof = date("F Y", strtotime($date1));

        $sign1 = "";
        $sign2 = "";
        $sign3 = "";
        $rssign = tJvDvHead::where('brcode', $brcode)
            ->orderByDesc('jvdate')
            ->take(1)
            ->first();

        if ($rssign !== null) {
            $sign1 = trim(strtoupper($rssign->preparedby));
            $sign2 = trim(strtoupper($rssign->checkedby));
            $sign3 = trim(strtoupper($rssign->approvedby));
        }

        $finTblSjjvsum = SalesJournalJv::where('brcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->select('jvnumber')
            ->first();

        // Fetch jvnumber
        $jvno = $finTblSjjvsum ? trim($finTblSjjvsum->jvnumber) : '';

        // Check if jvnumber exists in tjvdvhead
        $tjvdvheadExists = tJvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvno)
            ->exists();

        if ($tjvdvheadExists) {
            return response()
                ->json(['message' => "NOTICE: SJ already posted under JV No. $jvno!"], 400);
        }

        //--POST

        SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->update(['posted' => 1]);

        SalesJournalEntry::where('bookcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->update(['posted' => 1]);

        SalesJournalEntry::where('date1', $date1)
            ->where('date2', $date2)
            ->where('bookcode', '')
            ->update(['bookcode' => $brcode]);

        if ($curr_year > 2017) {
            $rsbook = SalesJournalJv::where('bookcode', $brcode)
                ->where('date1', $date1)
                ->where('date2', $date2)
                ->distinct()
                ->orderBy('bookcode')
                ->get(['bookcode']);

            foreach ($rsbook as $row) {
                $book = $row->bookcode;
                $loop = 1;

                $results = SalesJournalJv::select('jvnumber', 'acctcode', 'acctname', DB::raw('SUM(debit) as debit'), DB::raw('SUM(credit) as credit'))
                    ->where('bookcode', $book)
                    ->where('date1', $date1)
                    ->where('date2', $date2)
                    ->groupBy('jvnumber', 'acctcode', 'acctname')
                    ->orderBy('credit')
                    ->orderBy('acctcode')
                    ->get();
                foreach ($results as $result) {
                    $jvno = $result->jvnumber;
                    $acctcode = trim($result->acctcode);
                    $acctname = trim(str_replace("'", "`", utf8_encode($result->acctname)));
                    $debit = round(floatval($result->debit), 2);
                    $credit = round(floatval($result->credit), 2);

                    if ($loop == 1) {
                        $loop++;

                        tJvDvHead::create([
                            'brcode' => $book,
                            'jvnumber' => $jvno,
                            'bookdate' => $date1,
                            'jvdate' => $today,
                            'particulars' => "To take up cost of sold lots and unrealized gross profits and to close the sales made for the month of $monthof",
                            'preparedby' => $sign1,
                            'checkedby' => $sign2,
                            'approvedby' => $sign3,
                            'remarks' => "",
                        ]);

                        tJvDvBody::create([
                            'brcode' => $book,
                            'jvnumber' => $jvno,
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $debit,
                            'credit' => $credit,
                        ]);

                        tJvDvAr::create([
                            'brcode' => $book,
                            'jvnumber' => $jvno,
                            'acctcode' => $acctcode,
                            'acctname' => $acctname,
                            'debit' => $debit,
                            'credit' => $credit,
                            'contractyear' => $curr_year,
                        ]);
                    }
                }
            }
        }
        return response()->json(['message' => "Please print JV No. $jvno"], 400);
    }

    //--Unposting
    public function unpostSj(Request $request)
    {

        $brcode = $request->brcode;
        $date1 = date("m/d/Y", strtotime($request->date_from));
        $date2 = date("m/d/Y", strtotime($request->date_to));
        $jvno = "";

        $rs = SalesJournalJv::where('brcode', $brcode)
            ->where('date1', $date1)
            ->where('date2', $date2)
            ->orderBy('jvnumber')
            ->first();

        $jvno = $rs ? trim($rs->jvnumber) : '';

        tJvDvHead::where('brcode', $brcode)->where('jvnumber', $jvno)->delete();
        SalesJournalJv::where('brcode', $brcode)->where('date1', $date1)->where('date2', $date2)->delete();
        SalesJournalEntry::where('brcode', $brcode)->where('date1', $date1)->where('date2', $date2)->delete();
        tJvDvBody::where('brcode', $brcode)->where('jvnumber', $jvno)->delete();
        tJvDvBodyDetail::where('brcode', $brcode)->where('jvnumber', $jvno)->delete();
        tJvDvAr::where('brcode', $brcode)->where('jvnumber', $jvno)->delete();

        SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->update(['posted' => 0]);

        return response()->json(['message' => "SJ Successfully unposted with JV No. $jvno"], 400);
    }

    //--SJ PRINT 3
    public function sjprint3(Request $request)
    {
        set_time_limit(0);
        $date_today = Carbon::now();

        $brcode = $request->brcode;
        $date1 =  $request->date_from;
        $date2 = $request->date_to;
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date1)) . "/1/" . date("Y", strtotime($date1))));
        $endmonth = date("m/t/Y", strtotime($date1));
        $monthof = date("F Y", strtotime($date1));
        $period = $date1 == $date2 ? $date1 : $date1 . " - " . $date2;
        $dis_jvno = date("Y-m", strtotime($date1)) . "-02";


        if ($date1 == $begmonth && $date2 == $endmonth) {
            $period = 'For the month of ' . $monthof;
        } else {
            $period = 'Covered Period: ' . $period;
        }

        $header = (object) [
            'branch_location' => 'BAESA',
            'period' => $period,
        ];
        $body = (object) [
            'installment' => [],
        ];

        // return ['header' => $header, 'body' => $body];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.SalesJournal.sales-journal',
            ['header' => $header, 'body' => $body]
        )->setPaper('legal', 'portrait');

        return $pdf->stream('workingpaper_' . $date_today . ".pdf");




        if ($brcode == '018') {
            $brcode1 = "IARS";
        } else {
            $brcode1 = "IARS_" . $brcode;
        }


        //-- crypts and entombments
        $cryptlots = DB::connection($brcode1)
            ->table('tLots')
            ->select('AreaId', 'LotType')
            ->where('LotType', 'crypt')
            ->distinct()
            ->get();


        if ($date1 == $begmonth && $date2 == $endmonth) $thisperiod = "For the month of " . $monthof;
        else $thisperiod = "Covered Period: " . $period;

        $arrentry = [];
        $arrjvent = [];
        $arrnolots = [];
        $arrtrivplan = [];

        $record = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        if (!$record) {
            return response()->json(['message' => "No data!"], 400);
        }

        $branch = LBBranch::where('brcode', $brcode)->first();

        // Check if a branch was found
        if ($branch) {
            $brloc = strtoupper(trim($branch->BrLoc));
            $address = strtoupper(trim($branch->BrAddress));
        }

        //-- Installment
        //-- Lot
        $withdata = "no";
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 2)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null && $rschk->isNotEmpty()) {
            $withdata = "yes";
        }
        // return $rschk;

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco["areaid"]);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
                }

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->select('devcost')
                    ->first();

                // Check if a record was found
                if ($rsdc) {
                    $devcost = round(floatval($rsdc->devcost), 2);
                }

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', '<>', 1);
                    })
                    ->orderBy('contno')
                    ->get();

                return $rslot;

                // Check if any records were found
                if ($rslot->isNotEmpty()) {

                    foreach ($rslot as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $prevcn = is_null($row1->prevcn) ? "" : trim($row1->prevcn);
                        $prevcp = $row1->prevcp == 0 ? "" : $row1->prevcp;
                        $prevlots = $row1->prevlots == 0 ? "" : $row1->prevlots;
                        $rem = "";

                        //-- Transtype
                        $apprinc = 0;
                        $fromupg = "no";
                        $rsupg = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->select('transtype', 'appraisal')
                            ->get();

                        // Check if any records were found
                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                $transtype = strtoupper(trim($row->transtype));
                                $appraisal = round(floatval($row->appraisal), 2);

                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $fromupg = "yes";
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                                }
                            }
                        }

                        //-- Lots
                        $rsdetail = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->selectRaw('SUM(nolots) AS col1, SUM(amount) AS col2, SUM(docfee) AS col3, SUM(pcf) AS col4, SUM(amount - pcf + docfee) AS col5')
                            ->first();

                        // Check if any records were found
                        if ($rsdetail) {
                            $newlots = intval($rsdetail->col1);
                            $newcp = round(floatval($rsdetail->col2), 2);
                            $newdocfee = round(floatval($rsdetail->col3), 2);
                            $newpcf = round(floatval($rsdetail->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc);
                                $newpcf = round($newcp * 0.1, 2);
                            }

                            // Calculate newsales
                            $newsales = $newcp - $newpcf + $newdocfee;

                            $inst_area_lot += $newlots;
                            $inst_area_contrec += $newcp;
                            $inst_area_docfee += $newdocfee;
                            $inst_area_pcf += $newpcf;
                            $inst_area_sales += $newsales;

                            $inst_total_lot += $newlots;
                            $inst_total_contrec += $newcp;
                            $inst_total_docfee += $newdocfee;
                            $inst_total_pcf += $newpcf;
                            $inst_total_sales += $newsales;

                            $arrjvent[] = [
                                "contrec" => $newcp,
                                "docfee" => $newdocfee,
                                "pcf" => $newpcf,
                                "sales" => $newsales,
                                "type" => "installment",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "installment",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 2)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";

                $rstriv = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', $brcode)
                                    ->where('expansion', 1);
                            })
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', '!=', $brcode);
                            });
                    })
                    ->orderBy('contno')
                    ->get();

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";

                        if ($buyer == "CANCELLED") {
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if ($trivtypes == "") {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }

                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }

                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "installment",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of if


        //-- Cash
        //-- Lot
        $withdata = "no";
        $rschk = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $date1, $date2) {
            $query->where('brcode', $brcode)
                ->whereBetween('contdate', [$date1, $date2])
                ->where('epi', 0);
        })
            ->where('saletype', 1)
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', $brcode)
                    ->where('expansion', 1);
            })
            ->whereNotIn('areaid', function ($query) use ($brcode) {
                $query->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('brcode', $brcode)
                    ->where('bookcode', '<>', $brcode);
            })
            ->first();

        // Check if a record was found
        if ($rschk !== null && $rschk->isNotEmpty()) {
            $withdata = "yes";
        }

        $nyear = date("Y", strtotime($date1));

        if ($withdata == "yes") {
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            //-- Per area
            $areas = SalesJournalLot::select('areaid', 'areaname')
                ->whereIn('headuid', function ($query) use ($brcode, $date1, $date2) {
                    $query->select('uid')
                        ->from('fin_tbl_sjhead')
                        ->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })
                ->whereNotIn('areaid', function ($query) use ($brcode) {
                    $query->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                })
                ->orderBy('areaname')
                ->distinct()
                ->get();

            // Process the fetched areas
            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                foreach ($cryptlots as $reco) {
                    $chk_areaid = trim($reco["areaid"]);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = "crypt";
                        return;
                    }
                }

                //-- Dev cost
                $rsdc = areaGPR::where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->select('devcost')
                    ->first();

                // Check if a record was found
                if ($rsdc) {
                    $devcost = round(floatval($rsdc->devcost), 2);
                }

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', '<>', 1);
                    })
                    ->orderBy('contno')
                    ->get();

                // Check if any records were found
                if ($rslot->isNotEmpty()) {

                    foreach ($rslot as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $prevcn = is_null($row1->prevcn) ? "" : trim($row1->prevcn);
                        $prevcp = $row1->prevcp == 0 ? "" : $row1->prevcp;
                        $prevlots = $row1->prevlots == 0 ? "" : $row1->prevlots;
                        $rem = "";

                        //-- Transtype
                        $apprinc = 0;
                        $fromupg = "no";
                        $rsupg = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->select('transtype', 'appraisal')
                            ->get();

                        // Check if any records were found
                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                $transtype = strtoupper(trim($row->transtype));
                                $appraisal = round(floatval($row->appraisal), 2);

                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $fromupg = "yes";
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
                                }
                            }
                        }

                        //-- Lots
                        $rsdetail = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->selectRaw('SUM(nolots) AS col1, SUM(amount) AS col2, SUM(docfee) AS col3, SUM(pcf) AS col4, SUM(amount - pcf + docfee) AS col5')
                            ->first();

                        // Check if any records were found
                        if ($rsdetail) {
                            $newlots = intval($rsdetail->col1);
                            $newcp = round(floatval($rsdetail->col2), 2);
                            $newdocfee = round(floatval($rsdetail->col3), 2);
                            $newpcf = round(floatval($rsdetail->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc);
                                $newpcf = round($newcp * 0.1, 2);
                            }

                            // Calculate newsales
                            $newsales = $newcp - $newpcf + $newdocfee;

                            $inst_area_lot += $newlots;
                            $inst_area_contrec += $newcp;
                            $inst_area_docfee += $newdocfee;
                            $inst_area_pcf += $newpcf;
                            $inst_area_sales += $newsales;

                            $inst_total_lot += $newlots;
                            $inst_total_contrec += $newcp;
                            $inst_total_docfee += $newdocfee;
                            $inst_total_pcf += $newpcf;
                            $inst_total_sales += $newsales;

                            $arrjvent[] = [
                                "contrec" => $newcp,
                                "docfee" => $newdocfee,
                                "pcf" => $newpcf,
                                "sales" => $newsales,
                                "type" => "cash",
                                "payfor" => $payfor1,
                                "triv" => ""
                            ];
                        }
                    }
                    $arrnolots[] = [
                        "areaid" => $areaid,
                        "nolots" => $inst_area_lot,
                        "type" => "cash",
                        "devcost" => $devcost,
                        "ltype" => $payfor1
                    ];
                }
                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => $inst_total_docfee,
                    "pcf" => $inst_total_pcf,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "lot",
                    "triv" => ""
                ];
            } //--end

            //-- Trivantage
            $withdata = "no";

            $rschk = SalesJournalTrivantage::whereHas('sjlot', function ($query) use ($brcode, $date1, $date2) {
                $query->whereHas('head', function ($subquery) use ($brcode, $date1, $date2) {
                    $subquery->where('brcode', $brcode)
                        ->whereBetween('contdate', [$date1, $date2])
                        ->where('epi', 0);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', $brcode)
                        ->where('expansion', 1);
                })->whereNotIn('areaid', function ($innerQuery) use ($brcode) {
                    $innerQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('brcode', $brcode)
                        ->where('bookcode', '<>', $brcode);
                });
            })->where('saletype', 1)->first();

            if ($rschk) {
                $withdata = "yes";
            }

            if ($withdata == "yes") {
                $inst_total_contrec = 0;
                $inst_total_sales = 0;
                $trivtypes = "";

                $rstriv = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', function ($query) use ($brcode) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', $brcode)
                                    ->where('expansion', 1);
                            })
                            ->whereNotIn('areaid', function ($query) use ($brcode) {
                                $query->select('areaid')
                                    ->distinct()
                                    ->from('fin_tbl_areagpr')
                                    ->where('brcode', $brcode)
                                    ->where('bookcode', '!=', $brcode);
                            });
                    })
                    ->orderBy('contno')
                    ->get();

                if ($rstriv->isNotEmpty()) {
                    foreach ($rstriv as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $rem = "";

                        if ($buyer == "CANCELLED") {
                        }

                        //--Plan
                        $rs11 = SalesJournalTrivantage::where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->get();

                        $arrtrivplan = [];

                        foreach ($rs11 as $row11) {
                            if ($trivtypes == "") {
                                $trivtypes = trim(strtoupper($row11->trivtype));
                            }

                            $arrtrivplan[] = [
                                "trivtype" => $row11->trivtype,
                                "planprice" => $row11->planprice,
                                "vat" => $row11->vat,
                                "sales" => $row11->sales,
                                "saletype" => $row11->saletype
                            ];
                        }

                        $rsdetail = SalesJournalTrivantage::selectRaw('SUM(planprice) AS col1, SUM(sales) AS col2')
                            ->where('headuid', $headuid)
                            ->where('saletype', 2)
                            ->first();

                        $planamt = $rsdetail->col1 ?? 0;
                        $salesamt = $rsdetail->col2 ?? 0;

                        if ($planamt > 0) {
                            $inst_total_contrec += $planamt;
                            $inst_total_sales += $salesamt;
                        }
                    }
                }

                $arrentry[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];

                $arrjvent[] = [
                    "contrec" => $inst_total_contrec,
                    "docfee" => 0,
                    "pcf" => 0,
                    "sales" => $inst_total_sales,
                    "type" => "cash",
                    "payfor" => "plan",
                    "triv" => $trivtypes
                ];
            }
        } //--end of if

        //-- SJ Entries
        $sjentry = "";
        $juanslife = 0;
        $juancount = 0;
        $juanremit = 0;
        $juanincome = 0;

        $juanslife = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->whereIn('uid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_sjlot')
                    ->whereNotIn('areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', '!=', $brcode);
                    })
                    ->whereNotIn('areaid', function ($query) use ($brcode) {
                        $query->select('areaid')
                            ->distinct()
                            ->from('fin_tbl_areagpr')
                            ->where('brcode', $brcode)
                            ->where('bookcode', $brcode)
                            ->where('expansion', 1);
                    });
            })
            ->selectRaw('SUM(juanslife * 12) AS jl')
            ->value('jl');
    }
}
