<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiChildCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingEpiMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingExpsnCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJPrintingMotherCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing\SJUnpostCtrl;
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
    public function print(Request $request)
    {

        set_time_limit(0);
        $date_from = $request->date_from;
        $date_to = $request->date_to;
        $branch_code = $request->branch_code;
        $userid = $request->userid;
        $format = $request->input('format');
        // Choose the controller class based on type
        $ctrl = match ($request->type) {
            'sjprint' => new SJPrintingCtrl(),
            'first' => new SJPrinting1Ctrl(),
            'second' => new SJPrinting2Ctrl(),
            'thirdM' => new SJPrintingMotherCtrl(),
            'thirdC' => new SJPrintingChildCtrl(),
            'epiM' => new SJPrintingEpiMotherCtrl(),
            'epiC' => new SJPrintingEpiChildCtrl(),
            'expansion' => new SJPrintingExpsnCtrl(),
            'unpost' => new SJUnpostCtrl(),
            default => null,
        };

        if (!$ctrl) {
            return response()->json(['message' => 'Invalid type'], 400);
        }


        return $ctrl->SJPrint($date_from, $date_to, $branch_code, $userid, $format);
    }
    //--gathering of data
    public function getAllData(Request $request)
    {
        $helper = new DateHelperCtrl();
        $database = 'sqlsrv';

        $details = (array) [
            'branch_code' => trim($request->BrCode),
            'date1' => date("Y-m-d", strtotime($request->start_period)),
            'date2' => date("Y-m-d", strtotime($request->end_period)),
            'prev_date1' => date("Y-m-01", strtotime('-1 month ' . $request->start_period)),
            'prev_date2' => date("Y-m-t", strtotime('-1 month ' . $request->start_period)),
            'current_month' => date("F", strtotime($request->start_period)),
            'current_year' => date("Y", strtotime($request->start_period)),
            'remarks' => 'e-' . trim($request->UserId) . " [" . date("mdYHi") . "]",
        ];

        // switch (true) {
        //     case $details['branch_code'] != '018':
        //         $database = "IARS_" . $details['branch_code'];
        //         break;
        // }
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
            $CONTRACTS = tPNPA::select(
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
                $cancel_month = date("F", strtotime($cancel_date));
                $cancel_year = date("Y", strtotime($cancel_date));

                if ($cancelled == 1 && ($cancel_month == $details['current_month']) && ($cancel_year == $details['current_year'])) {
                    $client = "CANCELLED";
                }

                $dis_totalcontprice1 = 0;
                $dis_totalcontprice2 = 0;
                $addtolot = 0;

                //create journal head
                SalesJournalHead::create((array) [
                    'brcode' => $details['branch_code'],
                    'contno' => $contract_number,
                    'contdate' => $contract_date,
                    'contyear' => $contract_year,
                    'buyer' => $client,
                    'remarks' => $details['remarks'],
                ]);

                //-- Unique ID
                $rsuid = SalesJournalHead::where('brcode', $details['branch_code'])
                    ->where('contno', $contract_number)
                    ->first();

                if (!empty($rsuid)) {

                    $head_uid = $rsuid->uid;
                    //-- Lot
                    $lotBuyBodies = tLotBuybody::leftJoin(
                        DB::raw('(SELECT tlots.lotid, lbbranchlotarea.areaname, tlots.areaid, tlots.lotstart, tlots.lotend, tlots.crypt_class FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid = lbbranchlotarea.areaid) as tab1'),
                        'tlotbuybody.lotid',
                        '=',
                        'tab1.lotid'
                    )
                        ->select(
                            'tlotbuybody.lotid',
                            'tlotbuybody.lotprice',
                            'tab1.areaname',
                            'tab1.areaid',
                            DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'),
                            'tab1.lotstart',
                            'tab1.lotend',
                            'tab1.crypt_class'
                        )->where('buyerscode', '=', $buyers_code)->get();
                    //$final_array['LOT'][] = $lotBuyBodies;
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

                        $eternalPlan = tExpand::where('BrCode', '=', $details['branch_code'])
                            ->where('AreaId', '=', $var3)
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

                    $trivPlans = tTrivplan::select('TrivAmount', 'TrivType')
                        ->where('ContractNumber', $contract_number)
                        ->get();

                    foreach ($trivPlans as $plan) {
                        $var1 = round(floatval($plan->TrivAmount), 2);
                        $var2 = strtoupper(trim($plan->TrivType));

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
                $rsop = tOP_Modified::select(
                    'trivantage',
                    'totalamount',
                    'atneed',
                    DB::raw('spotcash AS cashsale'),
                    DB::raw('promoamt AS discount'),
                    DB::raw('(contprice - trivantage) AS contractprice'),
                    'saleid',
                    'terms',
                    DB::raw('mi AS amortization'),
                    DB::raw('(TotalDocFee) AS docfee'),
                    'tab1.transsale',
                    'tab1.interestrate',
                    DB::raw('tab1.remarks AS prevcn'),
                    'tab1.jl'
                )
                    ->leftJoin(DB::raw('(
        SELECT transsale, opnumber, tslhead.interestrate, tslhead.remarks, tpnpa.jl
        FROM tslhead
        LEFT JOIN tpnpa ON tslhead.contractnumber = tpnpa.contractnumber
    ) as tab1'), 'top_modified.opnumber', '=', 'tab1.opnumber')
                    ->where('top_modified.opnumber', $op_number)
                    ->first();

                if (!$rsop) {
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
                        'tab1.transsale',
                        'tab1.interestrate',
                        DB::raw('tab1.remarks as prevcn'),
                        'tab1.jl'
                    )
                        ->leftJoin(DB::raw('(
                    SELECT transsale, opnumber, tslhead.interestrate, tslhead.remarks, tpnpa.jl
                    FROM tslhead
                    LEFT JOIN tpnpa ON tslhead.contractnumber = tpnpa.contractnumber
                ) as tab1'), 'tOrderPayment.opnumber', '=', 'tab1.opnumber')
                        ->where('tOrderPayment.opnumber', $op_number)
                        ->first();
                }


                if (!$rsop) {
                    $rsop = tPNPA::select(
                        'tPNPA.ContractPrice as totalamount',
                        'tPNPA.Cancelled as atneed',
                        'tPNPA.Cancelled as cashsale',
                        'tPNPA.Cancelled as discount',
                        'tPNPA.ContractPrice as contractprice',
                        'tPNPA.Printed as saleid',
                        'tPNPA.Cancelled as terms',
                        'tPNPA.Cancelled as amortization',
                        'tPNPA.Cancelled as docfee',
                        'tSlHead.TransSale as transsale',
                        'tSlHead.InterestRate as interestrate',
                        'tSlHead.remarks as prevcn',
                        'tPNPA.jl'
                    )
                        ->leftJoin('tSlHead', 'tSlHead.ContractNumber', '=', 'tPNPA.ContractNumber')
                        ->where('tPNPA.OPNumber', $op_number)
                        ->first();
                }

                if ($rsop) {
                    $appinc = 0;
                    $totalamt = round(floatval($rsop->totalamount ?? 0), 2);
                    $atneed = round(floatval($rsop->atneed ?? 0), 2);
                    $cash = round(floatval($rsop->cashsale ?? 0), 2);
                    $trans = $rsop->transsale ? strtoupper(trim($rsop->transsale)) : '';
                    $jl = intval($rsop->jl ?? 0);
                    $jlamt = 0;
                    $prevcn = trim($rsop->prevcn ?? '');
                    $prevcp = 0;
                    $prevlots = 0;
                    $contprice = round(floatval($rsop->contractprice ?? 0), 2);
                    $saleid = intval($rsop->saleid ?? 0);
                    $terms = intval($rsop->terms ?? 0);
                    $mi = round(floatval($rsop->amortization ?? 0), 2);
                    $intrate = isset($rsop->interestrate) ? intval(str_replace("%", "", $rsop->interestrate)) / 100 : 0;
                    $docfee = ceil(round(floatval($rsop->docfee ?? 0), 2));
                    ///Note For Testing only
                    // if ($buyers_code === '004-020537') {
                    // $docfee = 4000;
                    // }

                    $netprice = $contprice - $docfee;
                    $dis_pcf = round($netprice * 0.1, 2);
                    $dis_vat = $netprice - round($netprice / 1.12, 2);
                    $dis_sales = $contprice - $dis_pcf;

                    $rsjl = tJuansLife::where('contract', $contract_number)
                        ->first();

                    $jl = $rsjl ? 1 : 0;

                    if ($trans == "UPGRADE" || $trans == "UPGRADED") {
                        if ($prevcn != "") {

                            $rsprevcn = tSlHead::select('contractprice')
                                ->where('contractnumber', $prevcn)
                                ->first();
                            $prevcp = $rsprevcn ? round(floatval($rsprevcn->contractprice ?? 0), 2) : 0;

                            $rsprevcn = tSlLots::select('lots')
                                ->where('contractnumber', $prevcn)
                                ->get();

                            if ($rsprevcn) {
                                foreach ($rsprevcn as $row) {
                                    $dislots = $row->lots ?? "1";
                                    $dislotsarray = explode("-", $dislots);

                                    $prevlots += count($dislotsarray) > 1
                                        ? intval($dislotsarray[1]) - intval($dislotsarray[0])
                                        : 1;
                                }
                            } else {
                                $prevlots = 1;
                            }

                            //--Appraisal increase
                            $prev_lot_from_buy_body = tPNPA::where('contractnumber', $prevcn)->pluck('buyerscode')
                                ->toArray();

                            $previousLots = tLotBuybody::select('lotid', 'totalprice')
                                ->whereIn('buyerscode', $prev_lot_from_buy_body)
                                ->get();

                            if ($previousLots) {
                                foreach ($previousLots->lots as $plot) {
                                    $dis_lotid = $plot->lotid;
                                    $dis_tprice = $plot->totalprice;
                                    $dis_nprice = 0;

                                    $lot = tLots::selectRaw('(lotend - lotstart + 1) as nolots, blk, areaid, sectid, lotclass')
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
                                            $dis_perlot = $lotPrice->PerLot;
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

                        ;
                        if ($jl == 1) {
                            $jlamt = 60;
                        }

                        SalesJournalHead::where('uid', $head_uid)->update([
                            'term' => $terms,
                            'intrate' => $intrate,
                            'instamt' => $mi,
                            'juanslife' => $jlamt,
                            'prevcn' => $prevcn,
                            'prevcp' => $prevcp,
                            'prevlots' => $prevlots,
                            'epi' => $epi,
                        ]);

                        $dis_sales -= $appinc;
                        $netprice += $addtolot;

                        $rs_fp = tSlBody::where('ContractNumber', $contract_number)
                            ->where('RunBal', 0)
                            ->whereBetween(DB::raw('CAST(RefDate AS DATE)'), [$details['date1'], $details['date2']])
                            ->orderByDesc('UniqueId')
                            ->select('acctcode', 'debit')
                            ->first();

                        if (!empty($rs_fp) && $saleid == 2) {

                            $acde_1 = preg_split('/\r/', $rs_fp->acctcode);
                            $dr_1 = preg_split('/\r/', $rs_fp->debit);
                            $cashdiscount = 0;

                            for ($i = 0; $i < count($acde_1); $i++) {
                                $tmpacde = trim($acde_1[$i]);
                                if ($tmpacde == "502 210") {
                                    $cashdiscount = round(floatval(str_replace(",", "", $dr_1[$i])), 2);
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
                                'appraisal' => $appinc,
                            ]);

                            SalesJournalTrivantage::where('headuid', $head_uid)->update(['saletype' => 1]);
                        } else {

                            if ($saleid == 0 || $saleid > 2) {
                                $saleid = 2;
                            }

                            SalesJournalLot::where('headuid', $head_uid)->update([
                                'saletype' => $saleid,
                                'amount' => $netprice,
                                'pcf' => $dis_pcf,
                                'docfee' => $docfee,
                                'markup' => 0,
                                'vat' => $dis_vat,
                                'sales' => $dis_sales,
                                'transtype' => $trans,
                                'appraisal' => $appinc,
                            ]);

                            SalesJournalTrivantage::where('headuid', $head_uid)->update(['saletype' => $saleid]);
                        }

                        //-- Unique ID
                        $finTblSjhead = SalesJournalHead::where('brcode', $details['branch_code'])
                            ->where('contno', $contract_number)
                            ->first();

                        if ($finTblSjhead) {
                            $headuid = $finTblSjhead->uid;
                            $mydocfee = $docfee;
                            $mypcf = $dis_pcf;

                            //-- Lot
                            $results = tLotBuybody::leftJoin('tlots', 'tlotbuybody.lotid', '=', 'tlots.lotid')
                                ->leftJoin('lbBranchLotArea', 'tlots.areaid', '=', 'lbBranchLotArea.areaid')
                                ->where('tlotbuybody.buyerscode', $buyers_code)
                                ->select(
                                    'tlotbuybody.lotid',
                                    'tlotbuybody.lotprice',
                                    'lbBranchLotArea.areaname',
                                    'tlots.areaid',
                                    DB::raw('(tlots.lotend - tlots.lotstart + 1) as nolots'),
                                    'tlots.lotstart',
                                    'tlots.lotend'
                                )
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

                                $var6 = min($var6, $mydocfee);
                                $mydocfee -= $var6;

                                $var5 = min($var5, $mypcf);
                                $mypcf -= $var5;

                                SalesJournalLot::where('headuid', $headuid)
                                    ->where('lotid', $var1)
                                    ->update([
                                        'amount' => $var4,
                                        'pcf' => $var5,
                                        'docfee' => $var6,
                                        'vat' => $var7,
                                        'sales' => $var8,
                                    ]);
                            }
                        }
                        //--AT NEED
                        if ($atneed > 0) {
                            $getAtNeed = tAtNeed::leftJoinSub(
                                DB::connection($database)
                                    ->table('tLotBuyBody')
                                    ->select('lotid', 'lotprice', 'totalprice')
                                    ->where('buyerscode', $buyers_code),
                                'tab1',
                                'tAtNeed.lotid',
                                '=',
                                'tab1.lotid'
                            )
                                ->leftJoin('tlots', 'tAtNeed.lotid', '=', 'tlots.lotid')
                                ->where('tAtNeed.opnumber', $op_number)
                                ->select([
                                    'tAtNeed.lotid',
                                    'tAtNeed.lotprice',
                                    'tAtNeed.atneed',
                                    DB::raw('tab1.lotprice AS origprice'),
                                    DB::raw('tab1.totalprice AS origtotalprice'),
                                    DB::raw('tAtNeed.lotprice - tab1.lotprice AS docfee'),
                                    DB::raw('tAtNeed.atneed - tab1.lotprice AS markup'),
                                    DB::raw('lotend - lotstart + 1 AS nolots'),
                                ])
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
                                            'sales' => $sales,
                                        ]);
                                } else {
                                    SalesJournalLot::where('headuid', $headuid)
                                        ->where('lotid', $lotid)
                                        ->update([
                                            'nolots' => $remainlots,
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
                                        ->leftJoin(
                                            DB::raw('(SELECT tlots.lotid, lbbranchlotarea.areaname, tlots.areaid, tlots.lotstart, tlots.lotend
                                                  FROM tlots
                                                  LEFT JOIN lbbranchlotarea ON tlots.areaid = lbbranchlotarea.areaid) as tab1'),
                                            'tlotbuybody.lotid',
                                            '=',
                                            'tab1.lotid'
                                        )
                                        ->where('tlotbuybody.buyerscode', $buyers_code)
                                        ->where('tlotbuybody.lotid', $lotid)
                                        ->get();



                                    foreach ($resultsAtneed as $lot) {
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
                                            'markup' => $markup,
                                            'vat' => $vat,
                                            'sales' => $sales,
                                            'transtype' => $trans,
                                        ]);
                                    }
                                }
                            }
                        }

                        //--CASH
                        if ($cash > 0) {
                            $resultsCash = tCashSales::select(
                                'tcashsales.lotid',
                                'tcashsales.lotprice',
                                'tcashsales.cashsale',
                                'tcashsales.qty',
                                'tcashsales.docfee',
                                'tab1.lotprice as origprice',
                                'tab1.totalprice as origtotalprice',
                                DB::raw('tcashsales.totallotprice - tcashsales.cashsale as discount'),
                                DB::raw('lotend - lotstart + 1 as nolots')
                            )
                                ->leftJoin(DB::raw("(SELECT lotid, lotprice, totalprice FROM tlotbuybody WHERE buyerscode='$buyers_code') as tab1"), 'tcashsales.lotid', '=', 'tab1.lotid')
                                ->leftJoin('tlots', 'tcashsales.lotid', '=', 'tlots.lotid')
                                ->where('tcashsales.opnumber', $op_number)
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
                                            'sales' => $sales,
                                        ]);
                                } else {
                                    SalesJournalLot::where('headuid', $headuid)
                                        ->where('lotid', $lotid)
                                        ->update([
                                            'nolots' => $remainlots,
                                        ]);

                                    $resultsLot = tLotBuybody::leftJoin(
                                        DB::raw('(SELECT tlots.lotid, lbbranchlotarea.areaname, tlots.areaid, tlots.lotstart, tlots.lotend FROM tlots LEFT JOIN lbbranchlotarea ON tlots.areaid = lbbranchlotarea.areaid) AS tab1'),
                                        'tlotbuybody.lotid',
                                        '=',
                                        'tab1.lotid'
                                    )
                                        ->select(
                                            'tlotbuybody.lotid',
                                            'tlotbuybody.lotprice',
                                            'tab1.areaname',
                                            'tab1.areaid',
                                            DB::raw('(tab1.lotend - tab1.lotstart + 1) as nolots'),
                                            'tab1.lotstart',
                                            'tab1.lotend'
                                        )
                                        ->where('tlotbuybody.buyerscode', '=', $buyers_code)
                                        ->where('tlotbuybody.lotid', '=', $lotid)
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
                                            'markup' => 0,
                                            'vat' => $vat,
                                            'sales' => $sales,
                                            'transtype' => $trans,
                                        ]);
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
                            'date_to' => $details['date2'],
                        ],
                    ]);
            }
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    //--Posting
    public function postSJ(Request $request)
    {
        $helper = new DateHelperCtrl();
        $current_month = $helper->dateRangeHandler((object) ['yr' => $request->year, 'mnth' => $request->month]);
        $today = date('Y-m-d');
        $jvno = '';

        $details = (array) [
            'branch_code' => trim($request->BrCode),
            'date1' => $request->start_period,
            'date2' => $request->end_period,
            'current_year' => $request->year,
            'remarks' => date("F Y", strtotime($request->start_period)),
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
            ->where('date1', $details['date1'], )
            ->where('date2', $details['date2'], )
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
            if ($jv_number) {
                $JV_DV_HEAD = tJvDvHead::select('jvnumber')
                    ->where('brcode', $details['branch_code'])
                    ->where('jvnumber', $jv_number)
                    ->first();
            } else {

                $JV_DV_HEAD = tJvDvHead::select('jvnumber')
                    ->where('brcode', $details['branch_code'])
                    ->first();
            }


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
                    'date_to' => $details['date2'],
                ],
            ], 200);
        }
    }
}
