<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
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
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesJournalCtrl extends Controller
{
    //--check if data is posted
    public function checkIfPosted(Request $request)
    {

        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $sjhead = SalesJournalHead::where('brcode', '=', $request->brcode)
            ->whereBetween('contdate', [$date_periods->start_period, $date_periods->end_period])
            ->where('posted', 1)
            ->first();

        if (!$sjhead) {
            
            $sjheadDate = SalesJournalHead::where('brcode', '=', $request->brcode)
                ->orderBy('contdate')
                ->value('contdate');

            if (!$sjheadDate) {
                // Handle case when no record exists for the branch
            } else {
                return response()
                    ->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }
    }

    //--gathering of data
    public function getAllData(Request $request)
    {
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);
        $currentMonth = date("n", strtotime($date_periods->start_period));
        $currentYear = date("Y", strtotime($date_periods->start_period));
        $date21 = date("m/d/Y", strtotime($date_periods->end_period)) . " 23:59";

        //--Remove data
        $sjheads = SalesJournalHead::where('brcode', '=', $request->brcode)
            ->whereBetween('contdate', [$date_periods->start_period, $date_periods->end_period])
            ->get();

        foreach ($sjheads as $sjhead) {
            $del_uid = $sjhead->uid;

            SalesJournalHead::where('uid', $del_uid)->delete();
            SalesJournalLot::where('headuid', $del_uid)->delete();
            SalesJournalTrivantage::where('headuid', $del_uid)->delete();
        }

        //--All contracts
        $pnpas = tPNPA::select('contractnumber', 'buyerscode', 'opnumber', 'contractdate', 'contractyear', 'lastname', 'firstname', 'middlename', 'cancelled', 'canceldate')
            ->whereDate('contractdate', '>=', $date_periods->start_period)
            ->whereDate('contractdate', '<=', $date21)
            ->get();

        foreach ($pnpas as $pnpa) {
            $contractNumber = trim($pnpa->contractnumber);
            $contractDate = substr($pnpa->contractdate, 0, 10);
            $contractYear = $pnpa->contractyear;
            $buyersCode = trim($pnpa->buyerscode);
            $opNumber = trim($pnpa->opnumber);
            $client = rtrim($pnpa->lastname) . ', ' . rtrim($pnpa->firstname) . ' ' . rtrim($pnpa->middlename);
            $client = str_replace("Ñ", "N", utf8_encode($client));
            $client = str_replace("'", "`", $client);
            $cancel = $pnpa->cancelled ?? 0;
            $cancelDate = $pnpa->canceldate ?? date("Y-m-d", strtotime("3000-01-01"));
            $cancelMonth = date("n", strtotime($cancelDate));
            $cancelYear = date("Y", strtotime($cancelDate));
            if ($cancel == 1 && $cancelMonth == $currentMonth && $cancelYear == $currentYear) {
                $client = "CANCELLED";
            }
            $dis_totalcontprice1 = 0;
            $dis_totalcontprice2 = 0;
            $addtolot = 0;

            //--Head
            $sales_head = (array) [
                'brcode',
                'contno' => $contractNumber,
                'contdate' => $contractDate,
                'contyear' => $contractYear,
                'buyer' => $client,
                'remarks',
            ];

            try {
                SalesJournalHead::create($sales_head);

                DB::commit();
                return response()
                    ->json(['message' => "Saving has been successful!"]);
            } catch (QueryException $e) {
                // Something went wrong with the query
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]);
            }

            //--UniqueId
            $uniqueId = SalesJournalHead::where('brcode', $request->brcode)
                ->where('contno', $contractNumber)
                ->first();

            if ($uniqueId) {
                // If a record is found, get its unique identifier
                $headuid = $uniqueId->uid;

                $lotBuyBodies = tLotBuybody::select('tlotbuybody.lotid', 'tlotbuybody.lotprice', 'tab1.areaname', 'tab1.areaid', DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'), 'tab1.lotstart', 'tab1.lotend', 'tab1.crypt_class')
                    ->leftJoin(DB::raw('(SELECT lotid, areaname, tlots.areaid, lotstart, lotend, crypt_class FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tab1'), 'tlotbuybody.lotid', '=', 'tab1.lotid')
                    ->where('buyerscode', '=', $buyersCode)
                    ->get();

                foreach ($lotBuyBodies as $lotId) {
                    $idLot = $lotId["lotid"];
                    $lotPrice = round(floatval($lotId["lotprice"]), 2);
                    $areaId = $lotId["areaid"];
                    $areaName = $lotId["areaname"];
                    $noLots = intval($lotId["nolots"]);
                    $lotStart = intval($lotId["lotstart"]);
                    $lotEnd = intval($lotId["lotend"]);
                    $cryptClass = $lotId["crypt_class"];
                    $dis_totalcontprice1 += $lotPrice;

                    $eternalPlan = tExpand::where('brcode', '=', $request->brcode)
                        ->where('areaid', '=', $areaId)
                        ->where('reporttag', '=', 'EPI')
                        ->first();

                    if (count($eternalPlan) > 0) {
                        $eternalPlan = 1;
                    } else {
                        $eternalPlan = 0;
                    }

                    $sales_lot = (array) [
                        'headuid' => $headuid,
                        'lotid' => $idLot,
                        'areaid' => $areaId,
                        'areaname' => $areaName,
                        'lotprice' => $lotPrice,
                        'lotstart' => $lotStart,
                        'lotend' => $lotEnd,
                        'nolots' => $noLots,
                        'saletype' => 2,
                        'category' => $cryptClass,
                    ];

                    try {
                        SalesJournalLot::create($sales_lot);

                        DB::commit();
                        return response()
                            ->json(['message' => "Saving has been successful!"]);
                    } catch (QueryException $e) {
                        // Something went wrong with the query
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ]);
                    }
                }


                // Retrieve triv plans for the given contract number
                $trivPlans = tTrivplan::where('contractnumber', $contractNumber)->get();

                foreach ($trivPlans as $plan) {
                    $trivantageAmount = round(floatval($plan->trivamount), 2);
                    $trivantageType = strtoupper(trim($plan->trivtype));

                    if ($request->brcode === "021" && $trivantageType === "TRIVANTAGE GOLD") {
                        $trivantageAmount -= 3000;
                        $addtolot += 3000;
                    }

                    $trivantageVat = $trivantageAmount - round($trivantageAmount / 1.12, 2);
                    $dis_totalcontprice2 += $trivantageAmount;

                    $sales_triv = (array) [
                        'headuid' => $headuid,
                        'planprice' => $trivantageAmount,
                        'vat' => $trivantageVat,
                        'sales' => $trivantageAmount,
                        'trivtype' => $trivantageType,
                        'saletype' => 2,
                        'category' => $cryptClass,
                    ];

                    try {
                        SalesJournalTrivantage::create($sales_triv);

                        DB::commit();
                        return response()
                            ->json(['message' => "Saving has been successful!"]);
                    } catch (QueryException $e) {
                        // Something went wrong with the query
                        DB::rollback();
                        return response()->json([
                            'success' => false,
                            'message' => 'Error: ' . $e->getMessage()
                        ]);
                    }
                }

                if ($cancel == 1 && $cancelMonth == $currentMonth && $cancelYear == $currentYear) {
                    continue;
                }
            }


            //--OP
            $rsop = tOP_Modified::select(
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
            ->where('tOP_Modified.opnumber', $opNumber)
            ->first();

            if ($rsop->isEmpty()) {
                $rsop = tOrderpayment::select(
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
                    ->where('tOrderPayment.opnumber', $opNumber)
                    ->get();
            }

            $rsop = tPNPA::select(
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
            ->where('tPNPA.OPNumber', $opNumber)
            ->first();

            if ($rsop->isNotEmpty()) {
                $appraisal = 0;
                $totalAmount = round($rsop->totalamount, 2);
                $atNeed = round($rsop->atneed, 2);
                $cashSale = round($rsop->cashsale, 2);
                $transSale = $rsop->transsale ? strtoupper(trim($rsop->transsale)) : '';
                $jl = $rsop->jl ?? 0;
                $jlAmount = 0;
                $prevCn = $rsop->prevcn ?? '';
                $prevCp = 0;
                $prevLots = 0;
                $contractPrice = round($rsop->contractprice, 2);
                $saleId = $rsop->saleid;
                $terms = $rsop->terms;
                $mi = round($rsop->amortization, 2);
                $interestRate = intval(str_replace("%", "", $rsop->interestrate)) / 100;
                $docFee = ceil(round($rsop->docfee, 2));
                $netPrice = $contractPrice - $docFee;
                $dis_pcf = round($netPrice * 0.1, 2);
                $dis_vat = $netPrice - round($netPrice / 1.12, 2);
                $dis_sales = $contractPrice - $dis_pcf;

                $rsjl = tJuansLife::where('contract', $contractNumber)->first();
                $jl = $rsjl ? 1 : 0;

                if ($transSale=="UPGRADE" || $transSale=="UPGRADED") {
                    if ($prevCn!="") {

                        $rsprevcn = tSlHead::where('contractnumber', $prevCn)->first();
                        $prevCp = $rsprevcn ? round($rsprevcn->contractprice, 2) : 0;

                        $rsprevcn = tSlLots::where('contractnumber', $prevCn)->first();

                        if ($rsprevcn) {
                            $dislots = $rsprevcn->lots ?? "1";
                            $dislotsarray = explode("-", $dislots);
                            $prevLots = count($dislotsarray) > 1 ? intval($dislotsarray[1]) - intval($dislotsarray[0]) : 1;
                        } else {
                            $prevLots = 0;
                        }

                        //--Appraisal increase
                        $previousLots = tPNPA::where('contractnumber', $prevCn)->first();

                        if ($previousLots) {
                            foreach ($previousLots->lots as $plot) {
                                $dis_lotid = $plot->lotid;
                                $dis_tprice = $plot->totalprice;
                                $dis_nprice = 0;

                                $lot = tLots::selectRaw('(lotend - lotstart + 1) as nolots')
                                            ->where('lotid', $dis_lotid)
                                            ->first();

                                if ($lot) {
                                    $dis_nolots = $lot->nolots;
                                    $dis_blk = $lot->blk;
                                    $dis_area = $lot->areaid;
                                    $dis_sect = $lot->sectid;
                                    $dis_class = $lot->lotclass;
                                    $dis_perlot = 0;

                                    $lotPrice = tLotPrice::where('areaid', $dis_area)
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
                                    $appraisal += round($diff1 * 0.5, 2);
                                }
                            }
                        }
                    }
                }

                if ($jl==1) $jlAmount = 60;

                SalesJournalHead::where('uid', $headuid)->update([
                    'term' => $terms,
                    'intrate' => $interestRate,
                    'instamt' => $mi,
                    'juanslife' => $jlAmount,
                    'prevcn' => $prevCn,
                    'prevcp' => $prevCp,
                    'prevlots' => $prevLots,
                    'epi' => $eternalPlan
                ]);

                $dis_sales -= $appraisal; 
		        $netPrice += $addtolot;

                $rs_fp = tSlBody::where('ContractNumber', $contractNumber)
                ->where('RunBal', 0)
                ->whereDate('RefDate', '>=', $date_periods->start_period)
                ->whereDate('RefDate', '<=', $date_periods->end_period)
                ->where('saleid', 2)
                ->orderByDesc('UniqueId')
                ->first();

                if ($rs_fp && $saleId==2) {
                    $acde_1 = explode("\r", $rs_fp->acctcode);
                    $dr_1 = explode("\r", $rs_fp->debit);
                    $cashdiscount = 0;

                    foreach ($acde_1 as $key => $tmpacde) {
                        if (trim($tmpacde) === "502 210") {
                            $cashdiscount = round(floatval(str_replace(",", "", $dr_1[$key])), 2);
                            break;
                        }
                    }
                    
                    $netPrice -= $cashdiscount;
                    $dis_pcf = round($netPrice * 0.1, 2);
                    $dis_vat = $netPrice - round($netPrice / 1.12, 2);
                    $dis_sales = $netPrice - $dis_pcf;
                    
                    $dis_sales -= $appraisal;
                    $netPrice += $addtolot;

                    SalesJournalLot::where('headuid', $headuid)->update([
                        'saletype' => 1,
                        'amount' => $netPrice,
                        'pcf' => $dis_pcf,
                        'docfee' => $docFee,
                        'markup' => 0,
                        'vat' => $dis_vat,
                        'sales' => $dis_sales,
                        'transtype' => $transSale,
                        'appraisal' => $appraisal
                    ]);
                    
                    SalesJournalTrivantage::where('headuid', $headuid)->update(['saletype' => 1]);

                } else {
                    if ($saleId==0 || $saleId>2) { $saleId = 2; }

                    SalesJournalLot::where('headuid', $headuid)->update([
                        'saletype' => 1,
                        'amount' => $netPrice,
                        'pcf' => $dis_pcf,
                        'docfee' => $docFee,
                        'markup' => 0,
                        'vat' => $dis_vat,
                        'sales' => $dis_sales,
                        'transtype' => $transSale,
                        'appraisal' => $appraisal
                    ]);
                    
                    SalesJournalTrivantage::where('headuid', $headuid)->update(['saletype' => $saleId]);
                }

                $finTblSjhead = SalesJournalHead::where('brcode', $request->brcode)
                    ->where('contno', $contractNumber)
                    ->first();

                if ($finTblSjhead) {
                    $headuid = $finTblSjhead->uid;
                    $mydocfee = $docFee;
                    $mypcf = $dis_pcf;

                    $results = tLotBuybody::select(
                        'tlotbuybody.lotid', 
                        'tlotbuybody.lotprice', 
                        DB::raw('tab1.areaname'),
                        DB::raw('tab1.areaid'), 
                        DB::raw('tab1.lotend - tab1.lotstart + 1 as nolots'),
                        'tab1.lotstart',
                        'tab1.lotend'
                    )
                    ->leftJoin(DB::raw('(SELECT lotid, areaname, tlots.areaid, lotstart, lotend FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) AS tab1'), 'tlotbuybody.lotid', '=', 'tab1.lotid')
                    ->where('buyerscode', $buyersCode)
                    ->get();
                
                    $howmanyloops = 0; $noofloops = 0; $totalnetprices = 0;
                    foreach ($results as $lot) {
                        $howmanyloops++;
                    }

                    foreach ($results as $lot) {
                        $noofloops++;
                        $var1 = $lot["lotid"];
                        $var2 = round(floatval($lot["lotprice"]), 2);
                        $var3 = $var2 / $dis_totalcontprice1;
                        $var4 = round($netPrice * $var3, 2);
                        $var5 = ceil(round($dis_pcf * $var3, 2));
                        $var6 = ceil(round($docFee * $var3, 2));
                        $var7 = round($dis_vat * $var3, 2);
                        $var8 = round($dis_sales * $var3, 2);
                    
                        if ($noofloops == $howmanyloops) {
                            $var4 = $netPrice - $totalnetprices;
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
                if($atNeed>0){
                    $getAtNeed = tAtNeed::select(
                        'tatneed.lotid',
                        'tatneed.lotprice',
                        'tatneed.atneed',
                        'tab1.lotprice as origprice',
                        'tab1.totalprice as origtotalprice',
                        DB::raw('tatneed.lotprice - tab1.lotprice as docfee'),
                        DB::raw('tatneed.atneed - tab1.lotprice as markup'),
                        DB::raw('tlots.lotend - tlots.lotstart + 1 as nolots')
                    )
                    ->leftJoin('tlotbuybody as tab1', function ($join) use ($buyersCode) {
                        $join->on('tatneed.lotid', '=', 'tab1.lotid')
                            ->where('tab1.buyerscode', $buyersCode);
                    })
                    ->leftJoin('tlots', 'tatneed.lotid', '=', 'tlots.lotid')
                    ->where('tlots.opnumber', $opNumber)
                    ->get();

                    if($getAtNeed->count() > 0){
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

                        if ($nolots==1) {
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

                            $resultsAtneed = tLotBuybody::select(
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
                            ->where('tlotbuybody.buyerscode', $buyersCode)
                            ->where('tlotbuybody.lotid', $lotid)
                            ->get();

                            foreach ($resultsAtneed as $lot) {
                                $var1 = $lot["lotid"];
                                $var2 = round(floatval($lot["lotprice"]),2);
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
                                    'transtype' => $transSale
                                ]);
                            }
                        }
                    }

                    //--CASH
                    if($cashSale>0){
                        $resultsCash = tCashSales::select(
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
                        ->leftJoin(DB::raw("(SELECT lotid, lotprice, totalprice FROM tlotbuybody WHERE buyerscode='$buyersCode') as tab1"), 'tcashsales.lotid', '=', 'tab1.lotid')
                        ->leftJoin('tlots', 'tcashsales.lotid', '=', 'tlots.lotid')
                        ->where('opnumber', $opNumber)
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

                            if($nolots==1){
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

                                $resultsLot = tLotBuybody::select(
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
                                ->where('tlotbuybody.buyerscode', $buyersCode)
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
                                        'transtype' => $transSale
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    public function postSJ(Request $request){

        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $curr_year = date("Y", strtotime($date_periods->start_period));
        $today = date("m/d/Y");
        $monthof = date("F Y", strtotime($date_periods->start_period));

        $sign1 = ""; $sign2 = ""; $sign3 = "";
        $rssign = tJvDvHead::where('brcode', $request->brcode)
                ->orderByDesc('jvdate')
                ->take(1)
                ->first();

            if ($rssign !== null) {
                $sign1 = trim(strtoupper($rssign->preparedby));
                $sign2 = trim(strtoupper($rssign->checkedby));
                $sign3 = trim(strtoupper($rssign->approvedby));
            }

        $finTblSjjvsum = SalesJournalJv::where('brcode', $request->brcode)
            ->where('date1', $date_periods->start_period)
            ->where('date2', $date_periods->end_period)
            ->select('jvnumber')
            ->first();

        // Fetch jvnumber
        $jvno = $finTblSjjvsum ? trim($finTblSjjvsum->jvnumber) : '';

        // Check if jvnumber exists in tjvdvhead
        $tjvdvheadExists = tJvDvHead::where('brcode', $request->brcode)
            ->where('jvnumber', $jvno)
            ->exists();

        if ($tjvdvheadExists) {
            return response()
                ->json(['message' => "NOTICE: SJ already posted under JV No. $jvno!"], 400);
        }

        //--POST

        SalesJournalHead::where('brcode', $request->brcode)
        ->whereBetween('contdate', [$date_periods->start_period, $date_periods->end_period])
        ->update(['posted' => 1]);

        SalesJournalEntry::where('bookcode', $request->brcode)
        ->whereBetween('contdate', [$date_periods->start_period, $date_periods->end_period])
        ->update(['posted' => 1]);

        SalesJournalEntry::where('date1', $date_periods->start_period)
        ->where('date2', $date_periods->end_period)
        ->where('bookcode', '')
        ->update(['bookcode' => $request->brcode]);

        if ($curr_year>2017) {
            $rsbook = SalesJournalJv::where('bookcode', $request->brcode)
                    ->where('date1', $date_periods->start_period)
                    ->where('date2', $date_periods->end_period)
                    ->distinct()
                    ->orderBy('bookcode')
                    ->get(['bookcode']);

                    foreach ($rsbook as $row) {
                        $book = $row->bookcode;
                        $loop = 1;

                        $results = SalesJournalJv::select('jvnumber', 'acctcode', 'acctname', DB::raw('SUM(debit) as debit'), DB::raw('SUM(credit) as credit'))
                                ->where('bookcode', $book)
                                ->where('date1', $date_periods->start_period)
                                ->where('date2', $date_periods->end_period)
                                ->groupBy('jvnumber', 'acctcode', 'acctname')
                                ->orderBy('credit')
                                ->orderBy('acctcode')
                                ->get();
                                foreach ($results as $result) {
                                    $jvno = $result->jvnumber; 
                                    $acctcode = trim($result->acctcode);
                                    $acctname = trim(str_replace("'", "`", utf8_encode($result->acctname)));
                                    $debit = round(floatval($result->debit),2);
                                    $credit = round(floatval($result->credit),2);

                                    if ($loop==1) {
                                        $loop++;

                                        tJvDvHead::create([
                                            'brcode' => $book,
                                            'jvnumber' => $jvno,
                                            'bookdate' => $date_periods->end_period,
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

    public function unpostSj(Request $request){
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $curr_year = date("Y", strtotime($date_periods->start_period));
        $today = date("m/d/Y");
        $monthof = date("F Y", strtotime($date_periods->start_period));

        $rs = SalesJournalJv::where('brcode', $request->brcode)
            ->where('date1', $date_periods->start_period)
            ->where('date2', $date_periods->end_period)
            ->orderBy('jvnumber')
            ->first();

            $jvno = $rs ? trim($rs->jvnumber) : '';

            tJvDvHead::where('brcode', $request->brcode)->where('jvnumber', $jvno)->delete();
            SalesJournalJv::where('brcode', $request->brcode)->where('date1', $date_periods->start_period)->where('date2', $date_periods->end_period)->delete();
            SalesJournalEntry::where('brcode', $request->brcode)->where('date1', $date_periods->start_period)->where('date2', $date_periods->end_period)->delete();
            tJvDvBody::where('brcode', $request->brcode)->where('jvnumber', $jvno)->delete();
            tJvDvBodyDetail::where('brcode', $request->brcode)->where('jvnumber', $jvno)->delete();
            tJvDvAr::where('brcode', $request->brcode)->where('jvnumber', $jvno)->delete();

            SalesJournalHead::where('brcode', $request->brcode)
            ->whereBetween('contdate', [$date_periods->start_period, $date_periods->end_period])
            ->update(['posted' => 0]);

            return response()->json(['message' => "SJ Successfully unposted with JV No. $jvno"], 400);
    }

    public function print(Request $request){
        $selectedDate = new DateHelperCtrl();

        $date_periods = $selectedDate->dateRangeHandler((object) ['mnth' => $request->month, 'yr' => $request->year]);

        $brcode = $request->brcode;
        $dateStart = $date_periods->start_period;
        $dateEnd = $date_periods->end_period;

        //-- Installment
        //-- Lot
        $withdata = "no";

        // Retrieve the first record from SjLot matching the given criteria
        $lot = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $dateStart, $dateEnd) {
                $query->where('brcode', $brcode)
                    ->whereBetween('contdate', [$dateStart, $dateEnd]);
            })
            ->where('saletype', 2)
            ->first();

        // Check if a record was found
        if ($lot !== null) {
            $withdata = "yes";

            // Perform calculations or operations if data is present
            $inst_total_lot = 0;
            $inst_total_contrec = 0;
            $inst_total_docfee = 0;
            $inst_total_pcf = 0;
            $inst_total_sales = 0;

            $areas = SalesJournalLot::whereIn('headuid', function ($query) use ($brcode, $dateStart, $dateEnd) {
                $query->select('uid')
                      ->from('fin_tbl_sjhead')
                      ->where('brcode', $brcode)
                      ->whereBetween('contdate', [$dateStart, $dateEnd]);
            })
            ->select('areaid', 'areaname')
            ->distinct()
            ->orderBy('areaname')
            ->get();

            foreach ($areas as $area) {
                $areaid = trim($area->areaid);
                // Replace 'Ñ' with 'N' and encode areaname to utf8
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
            
                $sjHeads = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$dateStart, $dateEnd])
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', 2);
                    })
                    ->orderBy('contno')
                    ->get();

                // Check if any records were found
                if ($sjHeads->isNotEmpty()) {
                    foreach ($sjHeads as $row1) {
                        $headuid = $row1->uid;
                        $contdate = substr($row1->contdate, 0, 10);
                        $contno = $row1->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($row1->buyer)));
                        $prevcn = $row1->prevcn ?? '';
                        $prevcp = $row1->prevcp == 0 ? '' : $row1->prevcp;
                        $prevlots = $row1->prevlots == 0 ? '' : $row1->prevlots;
                        $rem = "";

                        //--Transtype
                        $apprinc = 0; $fromupg = "no";
                        $record = SalesJournalLot::where('headuid', $headuid)
                                ->where('areaid', $areaid)
                                ->first();

                            if ($record) {
                                $transtype = strtoupper(trim($record->transtype));

                                if (in_array($transtype, ['UPGRADE', 'UPGRADED'])) {
                                    $frompug = "yes";
                                    $apprinc = round(floatval($record->appraisal), 2);
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $apprinc";
                                } elseif (in_array($transtype, ['TRANSFER', 'DOWNGRADE', 'REINSTATE', 'REINSTATEMENT', 'RESTRUCTURE'])) {
                                    //--tr td table here
                                }
                            }

                        //--Lot
                        $result = SalesJournalLot::selectRaw('SUM(nolots) as col1, SUM(amount) as col2, SUM(docfee) as col3, SUM(pcf) as col4, SUM(amount - pcf + docfee) as col5')
                            ->where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 2)
                            ->first();

                        if ($result) {
                            $newlots = intval($result->col1);
                            $newcp = round(floatval($result->col2), 2);
                            $newdocfee = round(floatval($result->col3), 2);
                            $newpcf = round(floatval($result->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc); // Adjusting for previous values
                                $newpcf = round($newcp * 0.1, 2); // Calculating new pcf
                            }

                            $newsales = $newcp - $newpcf + $newdocfee; // Calculating new sales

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
                        }
                    }
                }
            }
        }
        //--Trivantage
        $withdata = SalesJournalTrivantage::whereHas('head', function ($query) use ($brcode, $dateStart, $dateEnd) {
            $query->where('brcode', $brcode)
                  ->whereBetween('contdate', [$dateStart, $dateEnd]);
        })
        ->where('saletype', 2)
        ->exists();
    
        if ($withdata) {
            $inst_total_contrec = 0;
            $inst_total_sales = 0;

            $heads = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$dateStart, $dateEnd])
                    ->orderBy('contno')
                    ->get();

                foreach ($heads as $head) {
                    $headuid = $head->uid;
                    $contdate = substr($head->contdate, 0, 10);
                    $contno = $head->contno;
                    $buyer = str_replace("Ñ", "N", trim(utf8_encode($head->buyer)));

                    // Skip processing if buyer is "CANCELLED"
                    if ($buyer === "CANCELLED") {
                        continue;
                    }

                    //--PLAN

                    $result = SalesJournalTrivantage::where('headuid', $headuid)
                    ->where('saletype', 2)
                    ->selectRaw('SUM(planprice) as col1, SUM(sales) as col2')
                    ->first();
                
                    $planamt = $result ? round(floatval($result->col1), 2) : 0;
                    $salesamt = $result ? round(floatval($result->col2), 2) : 0;

                    $inst_total_contrec += $planamt;
				    $inst_total_sales += $salesamt;
                
                }
        }

        //-- CASH
        //-- Lot
        $withdata = "no";

        $withdata = SalesJournalLot::whereHas('head', function ($query) use ($brcode, $dateStart, $dateEnd) {
            $query->where('brcode', $brcode)
                  ->whereBetween('contdate', [$dateStart, $dateEnd]);
        })
        ->where('saletype', 1)
        ->exists();
    
        if ($withdata) {
            $inst_total_lot = $inst_total_contrec = $inst_total_docfee = $inst_total_pcf = $inst_total_sales = 0;
        }

        //-- Per area
        $areas = SalesJournalLot::whereIn('headuid', function ($query) use ($brcode, $dateStart, $dateEnd) {
            $query->select('uid')
                  ->from('fin_tbl_sjhead')
                  ->where('brcode', $brcode)
                  ->whereBetween('contdate', [$dateStart, $dateEnd]);
        })
        ->distinct()
        ->orderBy('areaname')
        ->get();
    
        foreach ($areas as $area) {
            $areaid = trim($area->areaid);
            $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
            
            $inst_area_lot = $inst_area_contrec = $inst_area_docfee = $inst_area_pcf = $inst_area_sales = 0;

            $heads = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$dateStart, $dateEnd])
                    ->whereIn('uid', function ($query) use ($areaid) {
                        $query->select('headuid')
                            ->from('fin_tbl_sjlot')
                            ->where('areaid', $areaid)
                            ->where('saletype', 1)
                            ->distinct();
                    })
                    ->orderBy('contno')
                    ->get();

                if ($heads->isNotEmpty()) {
                    foreach ($heads as $head) {
                        $headuid = $head->uid;
                        $contdate = substr($head->contdate, 0, 10);
                        $contno = $head->contno;
                        $buyer = str_replace("Ñ", "N", trim(utf8_encode($head->buyer)));
                        $prevcn = $head->prevcn;
                        $prevcp = $head->prevcp == 0 ? "" : $head->prevcp;
                        $prevlots = $head->prevlots == 0 ? "" : $head->prevlots;
                        $rem = "";

                        //--Transtype
                        $apprinc = 0; $fromupg = "no";
                        $record = SalesJournalLot::where('headuid', $headuid)
                                ->where('areaid', $areaid)
                                ->first();

                            if ($record) {
                                $transtype = strtoupper(trim($record->transtype));

                                if (in_array($transtype, ['UPGRADE', 'UPGRADED'])) {
                                    $frompug = "yes";
                                    $apprinc = round(floatval($record->appraisal), 2);
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $apprinc";
                                } elseif (in_array($transtype, ['TRANSFER', 'DOWNGRADE', 'REINSTATE', 'REINSTATEMENT', 'RESTRUCTURE'])) {
                                    //--tr td table here
                                }
                            }
                        //--LOTS
                        $result = SalesJournalLot::selectRaw('SUM(nolots) as col1, SUM(amount) as col2, SUM(docfee) as col3, SUM(pcf) as col4, SUM(amount - pcf + docfee) as col5')
                            ->where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->where('saletype', 1)
                            ->first();

                        if ($result) {
                            $newlots = intval($result->col1);
                            $newcp = round(floatval($result->col2), 2);
                            $newdocfee = round(floatval($result->col3), 2);
                            $newpcf = round(floatval($result->col4), 2);

                            if ($rem !== "") {
                                $newlots -= $prevlots;
                                $newcp -= ($prevcp + $apprinc); // Adjusting for previous values
                                $newpcf = round($newcp * 0.1, 2); // Calculating new pcf
                            }

                            $newsales = $newcp - $newpcf + $newdocfee; // Calculating new sales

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
                        }
                    }
                }
        }
    //--Trivantage
    $withdata = SalesJournalTrivantage::whereHas('head', function ($query) use ($brcode, $dateStart, $dateEnd) {
        $query->where('brcode', $brcode)
              ->whereBetween('contdate', [$dateStart, $dateEnd]);
    })
    ->where('saletype', 1)
    ->exists();

    if ($withdata) {
        $inst_total_contrec = 0;
        $inst_total_sales = 0;

        $heads = SalesJournalHead::where('brcode', $brcode)
                ->whereBetween('contdate', [$dateStart, $dateEnd])
                ->orderBy('contno')
                ->get();

            foreach ($heads as $head) {
                $headuid = $head->uid;
                $contdate = substr($head->contdate, 0, 10);
                $contno = $head->contno;
                $buyer = str_replace("Ñ", "N", trim(utf8_encode($head->buyer)));

                // Skip processing if buyer is "CANCELLED"
                if ($buyer === "CANCELLED") {
                    continue;
                }

                //--PLAN

                $result = SalesJournalTrivantage::where('headuid', $headuid)
                ->where('saletype', 2)
                ->selectRaw('SUM(planprice) as col1, SUM(sales) as col2')
                ->first();
            
                $planamt = $result ? round(floatval($result->col1), 2) : 0;
                $salesamt = $result ? round(floatval($result->col2), 2) : 0;

                $inst_total_contrec += $planamt;
                $inst_total_sales += $salesamt;
            
            }
    }
    

    

    }
}
