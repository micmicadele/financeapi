<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesJournalCtrl extends Controller
{

    //--gathering of data
    public function getAllData(Request $request)
    {
        $helper = new DateHelperCtrl();
        $database = 'IARS';

        $details = (array) [
            'branch_code' => $request->brcode,
            'date1' => date("Y-m-d", strtotime($request->start_period)),
            'date2' => date("Y-m-d", strtotime($request->end_period)),
            'prev_date1' => date("Y-m-01", strtotime('-1 month ' . $request->start_period)),
            'prev_date2' => date("Y-m-t", strtotime('-1 month ' . $request->start_period)),
            'current_month' => date("F", strtotime($request->start_period)),
            'current_year' => date("Y", strtotime($request->start_period)),
            'remarks' => 'e-' . trim($request->UserID) . " [" . date("mdYHi") . "]",
        ];

        switch (true) {
            case $details['branch_code'] != '018':
                $database = "IARS_" . $details['branch_code'];
                break;
        }

        //check if posted
        $is_posted_previous = $this->checkSJPreviousIfPosted($details);

        if (!empty($is_posted_previous)) {
            return $is_posted_previous;
        }

        $is_posted_current = $this->checkSJIfPosted($details);

        if (!empty($is_posted_current)) {
            return $is_posted_current;
        }

        //delete everything
        $this->deleteData($details);

        try {
            //--All contracts
            $CONTRACTS = DB::connection($database)
                ->table('tPNPA')
                ->select(
                    'contractnumber',
                    'buyerscode',
                    'opnumber',
                    'contractdate',
                    'contractyear',
                    DB::raw("CONCAT(RTRIM(lastname), ', ',RTRIM(firstname),' ', RTRIM(middlename)) as client_name"),
                    'cancelled',
                    'canceldate'
                )
                ->whereBetween(DB::raw('CAST(contractdate as date)'), [$details['date1'], $details['date2']])
                ->get();

            foreach ($CONTRACTS as $pnpa) {
                $contract_number = trim($pnpa->contractnumber);
                $contract_date = substr($pnpa->contractdate, 0, 10);
                $contract_year = $pnpa->contractyear;
                $buyers_code = trim($pnpa->buyerscode);
                $op_number = trim($pnpa->opnumber);
                $client = $pnpa->client_name;

                $cancelled = is_null($pnpa->cancelled) ? 0 : intval($pnpa->cancelled);
                $cancel_date = is_null($pnpa->canceldate) ? date("Y-m-d", strtotime("3000/1/1")) : date("Y-m-d", strtotime($pnpa->canceldate));
                $cancel_month = date("n", strtotime($cancel_date));
                $cancel_year = date("Y", strtotime($cancel_date));

                if ($cancelled == 1 && ($cancel_month == $details['current_month']) && ($cancel_year == $details['current_year'])) {
                    $client = "CANCELLED";
                }

                $dis_totalcontprice1 = 0;
                $dis_totalcontprice2 = 0;
                $addtolot = 0;

                //create journal head
                $UniqueID = SalesJournalHead::create((array) [
                    'brcode' => $details['branch_code'],
                    'contno' => $contract_number,
                    'contdate' => $contract_date,
                    'contyear' => $contract_year,
                    'buyer' => $client,
                    'remarks' => $details['remarks'],
                ]);

                if (!empty($UniqueID)) {

                    $head_uid = $UniqueID->id;

                    $lotBuyBodies = DB::connection($database)
                        ->table('tlotbuybody')
                        ->select(
                            'tlotbuybody.lotid',
                            'tlotbuybody.lotprice',
                            'tab1.areaname',
                            'tab1.areaid',
                            DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'),
                            'tab1.lotstart',
                            'tab1.lotend',
                            'tab1.crypt_class'
                        )
                        ->leftJoin(DB::raw('(SELECT lotid, areaname, tlots.areaid, lotstart, lotend, crypt_class FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid=lbbranchlotarea.areaid) As tab1'), 'tlotbuybody.lotid', '=', 'tab1.lotid')
                        ->where('buyerscode', '=', $buyers_code)
                        ->get();

                    foreach ($lotBuyBodies as $lotId) {
                        $var1 = $lotId->lotid;
                        $var2 = round(floatval($lotId->lotprice), 2);
                        $var3 = $lotId->areaid;
                        $var4 = $lotId->areaname;
                        $var5 = intval($lotId->nolots);
                        $var6 = intval($lotId->lotstart);
                        $var7 = intval($lotId->lotend);
                        $var10 = $lotId->crypt_class;
                        $dis_totalcontprice1 += $var2;

                        $eternalPlan = DB::connection($database)
                            ->table('tExpand')
                            ->where('brcode', '=', $details['branch_code'])
                            ->where('areaid', '=', $var3)
                            ->where('reporttag', '=', 'EPI')
                            ->first();

                        if (!empty($eternalPlan)) {
                            $epi = 1;
                        } else {
                            $epi = 0;
                        }

                        $sales_lot = (array) [
                            'headuid' => $head_uid,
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

                        SalesJournalLot::create($sales_lot);
                    }

                    $trivPlans = DB::connection($database)
                        ->table('tTrivplan')
                        ->where('contractnumber', $contract_number)->get();

                    foreach ($trivPlans as $plan) {
                        $var1 = round(floatval($plan->trivamount), 2);
                        $var2 = strtoupper(trim($plan->trivtype));

                        if ($details['branch_code'] === "021" && $var2 === "TRIVANTAGE GOLD") {
                            $var1 -= 3000;
                            $addtolot += 3000;
                        }

                        $var3 = $var1 - round($var1 / 1.12, 2);
                        $dis_totalcontprice2 += $var1;

                        SalesJournalTrivantage::create((array) [
                            'headuid' => $head_uid,
                            'planprice' => $var1,
                            'vat' => $var3,
                            'sales' => $var1,
                            'trivtype' => $var2,
                            'saletype' => 2,
                            'category' => $var10,
                        ]);
                    }
                }
                //continue loop if met
                if ($cancelled == 1 && ($cancel_month == $details['current_month']) && ($cancel_year == $details['current_year'])) {
                    continue;
                }
                //--OP  
                $rsop = DB::connection($database)
                    ->table('top_modified')
                    ->select(
                        DB::raw('contractprice - trivantage as contractprice'),
                        DB::raw('(TotalDocFee) as docfee'),
                        'totalamount',
                        'atneed',
                        'spotcash as cashsale',
                        'promoamt as discount',
                        'saleid',
                        'terms',
                        'mi as amortization',
                        'tab1.transsale',
                        'tab1.interestrate',
                        'tab1.remarks as prevcn',
                        'tab1.jl'
                    )
                    ->leftJoin('tpnpa', 'tOP_Modified.opnumber', '=', 'tpnpa.opnumber')
                    ->leftJoin('tslhead', 'tslhead.contractnumber', '=', 'tpnpa.contractnumber')
                    ->select(
                        'tslhead.transsale as transsale',
                        'tslhead.interestrate as interestrate',
                        'tslhead.remarks as prevcn',
                        'tpnpa.jl as jl'
                    )
                    ->where('tOP_Modified.opnumber', $op_number)
                    ->first();

                if (empty($rsop)) {

                    $rsop = DB::connection($database)
                        ->table('tOrderPayment')
                        ->select(
                            'totalamount',
                            'atneed',
                            'cashsale',
                            'tOrderPayment.discount',
                            'tOrderPayment.contractprice',
                            'saleid',
                            'tOrderPayment.terms',
                            'amortization',
                            'docfee',
                            'tslhead.transsale',
                            'tslhead.interestrate',
                            'tslhead.remarks as prevcn',
                            'tpnpa.jl'
                        )
                        ->leftJoin('tpnpa', 'tpnpa.opnumber', '=', 'tOrderPayment.opnumber')
                        ->leftJoin('tslhead', 'tslhead.contractnumber', '=', 'tpnpa.contractnumber')
                        ->where('tOrderPayment.opnumber', $op_number)
                        ->get();
                }

                $rsop = DB::connection($database)
                    ->table('tPNPA')
                    ->select(
                        'tPNPA.ContractPrice as totalamount',
                        'Cancelled as atneed',
                        'Cancelled as cashsale',
                        'Cancelled as discount',
                        'tSlHead.ContractPrice as contractprice',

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
                    ->where('tPNPA.OPNumber', $op_number)
                    ->first();

                if (!empty($rsop)) {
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

                    $rsjl = DB::connection($database)
                        ->table('tjuanslife')
                        ->where('contract', $contract_number)->first();

                    $jl = $rsjl ? 1 : 0;

                    if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                        if ($prevcn != "") {

                            $rsprevcn = DB::connection($database)
                                ->table('tSlhead')
                                ->where('contractnumber', $prevcn)->first();
                            $prevcp = $rsprevcn ? round($rsprevcn->contractprice, 2) : 0;

                            $rsprevcn = DB::connection($database)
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
                            $prev_lot_from_buy_body = DB::connection($database)
                                ->table('tlotbuybody')
                                ->select('buyerscode')
                                ->where('contractnumber', $prevcn)
                                ->get()
                                ->toArray();

                            $previousLots = DB::connection($database)
                                ->table('tlotbuybody')
                                ->select('lotid', 'totalprice')
                                ->whereIn('buyerscode', $prev_lot_from_buy_body)
                                ->get();

                            if (($previousLots)) {
                                foreach ($previousLots->lots as $plot) {
                                    $dis_lotid = $plot->lotid;
                                    $dis_tprice = $plot->totalprice;
                                    $dis_nprice = 0;

                                    $lot = DB::connection($database)
                                        ->table('tLots')
                                        ->selectRaw('(lotend - lotstart + 1) as nolots', 'blk', 'areaid', 'sectid', 'lotclass')
                                        ->where('lotid', $dis_lotid)
                                        ->first();

                                    if ($lot) {
                                        $dis_nolots = $lot->nolots;
                                        $dis_blk = $lot->blk;
                                        $dis_area = $lot->areaid;
                                        $dis_sect = $lot->sectid;
                                        $dis_class = $lot->lotclass;
                                        $dis_perlot = 0;

                                        $lotPrice = DB::connection($database)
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

                    if ($jl == 1)
                        $jlamt = 60;

                    SalesJournalHead::where('uid', $head_uid)->update([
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

                    $rs_fp = DB::connection($database)
                        ->table('tSlBody')
                        ->where('ContractNumber', $contract_number)
                        ->where('RunBal', 0)
                        ->whereBetween('RefDate', [$details['date1'], $details['date2']])
                        // ->where('saleid', 2)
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

                        SalesJournalLot::where('headuid', $head_uid)->update([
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

                        SalesJournalTrivantage::where('headuid', $head_uid)->update(['saletype' => 1]);
                    } else {
                        if ($saleid == 0 || $saleid > 2) {
                            $saleid = 2;
                        }

                        SalesJournalLot::where('headuid', $head_uid)->update([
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

                        SalesJournalTrivantage::where('headuid', $head_uid)->update(['saletype' => $saleid]);
                    }

                    $finTblSjhead = SalesJournalHead::where('brcode', $details['branch_code'])
                        ->where('contno', $contract_number)
                        ->first();

                    if ($finTblSjhead) {
                        $headuid = $finTblSjhead->uid;
                        $mydocfee = $docfee;
                        $mypcf = $dis_pcf;

                        $results = DB::connection($database)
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
                            ->where('buyerscode', $buyers_code)
                            ->get();

                        $howmanyloops = 0;
                        $noofloops = 0;
                        $totalnetprices = 0;
                        foreach ($results as $lot) {
                            $howmanyloops++;
                        }

                        foreach ($results as $lot) {
                            $noofloops++;
                            $var1 = $lot->lotid;
                            $var2 = round(floatval($lot->lotprice), 2);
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
                        $getAtNeed = DB::connection($database)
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
                            ->leftJoin('tlotbuybody as tab1', function ($join) use ($buyers_code) {
                                $join->on('tatneed.lotid', '=', 'tab1.lotid')
                                    ->where('tab1.buyerscode', $buyers_code);
                            })
                            ->leftJoin('tlots', 'tatneed.lotid', '=', 'tlots.lotid')
                            ->where('opnumber', $op_number)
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

                                $resultsAtneed = DB::connection($database)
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
                                    ->where('tlotbuybody.buyerscode', $buyers_code)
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
                            $resultsCash = DB::connection($database)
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
                                ->leftJoin(DB::raw("(SELECT lotid, lotprice, totalprice FROM tlotbuybody WHERE buyerscode='$buyers_code') as tab1"), 'tcashsales.lotid', '=', 'tab1.lotid')
                                ->leftJoin('tlots', 'tcashsales.lotid', '=', 'tlots.lotid')
                                ->where('opnumber', $op_number)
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

                                    $resultsLot = DB::connection($database)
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
                                        ->where('tlotbuybody.buyerscode', $buyers_code)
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
            DB::commit();
            return response()
                ->json([
                    'message' => "Extraction has been successful!",
                    'params' => [
                        'branch_code' => $details['branch_code'],
                        'date_from' => $details['date1'],
                        'date_to' => $details['date2']
                    ]
                ]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    //--Posting
    public function postSJ(Request $request)
    {
        $helper = new DateHelperCtrl();
        $current_month = $helper->dateRangeHandler((object) ['yr' => $request->year, 'mnth' => $request->month]);
        $today = date('Y-m-d');

        $details = (array) [
            'branch_code' => $request->brcode,
            'date1' => $current_month->start_period,
            'date2' => $current_month->end_period,
            'current_year' => $request->year,
            'remarks' => date("F Y", strtotime($current_month->start_period)),
        ];

        $with_data = $this->checkData($details);

        if (!empty($with_data)) {
            return $with_data;
        }

        $signatories = (object) 
            [
                'sign1' => '',
                'sign2' => '',
                'sign3' => '',
            ];

        $previous_signatories = tJvDvHead::select('preparedby', 'checkedby', 'approvedby')
            ->where('brcode', $details['branch_code'])
            ->orderByDesc('jvdate')
            ->first();

        if (!empty($previous_signatories)) {
            $signatories->sign1 = trim(strtoupper($previous_signatories->preparedby));
            $signatories->sign2 = trim(strtoupper($previous_signatories->checkedby));
            $signatories->sign3 = trim(strtoupper($previous_signatories->approvedby));
        }

        //--POST
        SalesJournalHead::where('brcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['date1'], $details['date2']])
            ->update(['posted' => 1]);

        SalesJournalEntry::where('bookcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['date1'], $details['date2']])
            ->update(['posted' => 1]);

        SalesJournalEntry::where('date1', $details['date1'])
            ->where('date2', $details['date2'])
            ->where('bookcode', '')
            ->update(['bookcode' => $details['branch_code']]);

        if ($details['current_year'] > 2017) {

            $rsbook = SalesJournalJv::select('bookcode')
                ->where('bookcode', $details['branch_code'])
                ->where('date1', $details['date1'])
                ->where('date2', $details['date2'])
                ->distinct('bookcode')
                ->orderBy('bookcode')
                ->get();

            foreach ($rsbook as $row) {
                $book = $row->bookcode;
                $loop = 1;

                $results = SalesJournalJv::select('jvnumber', 'acctcode', 'acctname', DB::raw('SUM(debit) as debit'), DB::raw('SUM(credit) as credit'))
                    ->where('bookcode', $book)
                    ->where('date1', $details['date1'])
                    ->where('date2', $details['date2'])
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
                            'bookdate' => $details['date1'],
                            'jvdate' => $today,
                            'particulars' => "To take up cost of sold lots and unrealized gross profits and to close the sales made for the month of " . $details['remarks'],
                            'preparedby' => $signatories->sign1,
                            'checkedby' => $signatories->sign2,
                            'approvedby' => $signatories->sign3,
                            'remarks' => "",
                        ]);
                    }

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
                        'contractyear' => $details['current_year'],
                    ]);
                }
            }
        }
        return response()->json(['message' => "Please print JV No. $jvno"], 400);
    }

    //--Unposting
    public function unpostSj(Request $request)
    {
        $helper = new DateHelperCtrl();
        $current_month = $helper->dateRangeHandler((object) ['yr' => $request->year, 'mnth' => $request->month]);
        $jv_number = '';

        $details = (array) [
            'branch_code' => $request->brcode,
            'date1' => $current_month->start_period,
            'date2' => $current_month->end_period,
            'current_year' => $request->year,
            'remarks' => 'u-' . trim($request->UserID) . " [" . date("mdYHi") . "]",
        ];

        $is_with_data = $this->checkData($details, 'unposting');

        if (empty($is_with_data)) {
            return $is_with_data;
        }

        $sales_journal = SalesJournalJv::where('brcode', $details['branch_code'])
            ->where('date1', $details['date1'])
            ->where('date2', $details['date2'])
            ->orderBy('jvnumber')
            ->first();

        if (!empty($sales_journal)) {
            $jv_number = $sales_journal->jvnumber ? trim($sales_journal?->jvnumber) : '';

            tJvDvHead::where('brcode', $details['branch_code'])->where('jvnumber', $jv_number)->delete();
            SalesJournalJv::where('brcode', $details['branch_code'])->where('date1', $details['date1'])->where('date2', $details['date2'])->delete();
            SalesJournalEntry::where('brcode', $details['branch_code'])->where('date1', $details['date1'])->where('date2', $details['date2'])->delete();
            tJvDvBody::where('brcode', $details['branch_code'])->where('jvnumber', $jv_number)->delete();
            tJvDvBodyDetail::where('brcode', $details['branch_code'])->where('jvnumber', $jv_number)->delete();
            tJvDvAr::where('brcode', $details['branch_code'])->where('jvnumber', $jv_number)->delete();

            SalesJournalHead::where('brcode', $details['branch_code'])
                ->whereBetween('contdate', [$details['date1'], $details['date2']])
                ->update(['posted' => 0]);

            return response()->json(['message' => "SJ Successfully unposted with JV No. " . $jv_number], 200);
        }

        return response()->json(['message' => "Unposting of JV No. " . $jv_number . " has failed!"], 400);
    }


    public function deleteData(array $details)
    {
        //--Remove data
        $sjheads = SalesJournalHead::select('uid')
            ->where('brcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['date1'], $details['date2']])
            ->get();

        foreach ($sjheads as $sjhead) {
            $del_uid = $sjhead->uid;

            SalesJournalHead::where('uid', $del_uid)->delete();
            SalesJournalLot::where('headuid', $del_uid)->delete();
            SalesJournalTrivantage::where('headuid', $del_uid)->delete();
        }
    }

    public function checkSJPreviousIfPosted(array $details)
    {
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['prev_date1'], $details['prev_date2']])
            ->where('posted', 1)
            ->first();

        if (empty($sjhead)) {

            $sjheadDate = SalesJournalHead::where('brcode', $details['branch_code'])
                ->orderBy('contdate', 'desc')
                ->first();

            if (empty($sjheadDate)) {
                return response()->json(['message' => "NOTICE: Previous month not yet posted!"], 400);
            }
        }
    }

    public function checkData(array $details, $type = 'posting')
    {
        //--check if w/ data
        $sjhead = SalesJournalHead::where('brcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['date1'], $details['date2']])
            ->first();

        if (empty($sjhead)) {
            return response()->json(['message' => "NOTICE: No data within the defined period!"], 400);
        }

        if ($type == 'posting') {
            $SJ_JV_SUM = SalesJournalJv::where('brcode', $details['branch_code'])
                ->where('date1', $details['date1'])
                ->where('date2', $details['date2'])
                ->select('jvnumber')
                ->first();

            // Fetch jvnumber
            $jv_number = $SJ_JV_SUM ? trim($SJ_JV_SUM->jvnumber) : '';

            // Check if jvnumber exists in tjvdvhead
            $JV_DV_HEAD = tJvDvHead::select('jvnumber')
                ->where('brcode', $details['branch_code'])
                ->where('jvnumber', $jv_number)
                ->first();

            if (!empty($JV_DV_HEAD)) {
                return response()->json(['message' => 'NOTICE: SJ already posted under JV No. ' . $jv_number]);
            }
        }
    }

    public function checkSJIfPosted(array $details)
    {
        //--check if data is posted
        $sjhead = SalesJournalHead::where('brcode', $details['branch_code'])
            ->whereBetween('contdate', [$details['date1'], $details['date2']])
            ->where('posted', 1)
            ->first();

        if (!empty($sjhead)) {

            return response()->json([
                'message' => "NOTICE: Some records already posted!",
                'params' => [
                    'branch_code' => $details['branch_code'],
                    'date_from' => $details['date1'],
                    'date_to' => $details['date2']
                ]
            ], 200);
        }
    }
}
