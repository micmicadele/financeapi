<?php
namespace App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\tLots;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;

final class SJPrintingChildCtrl extends Controller
{

    public function SJPrints($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //declare arrays
        $final_array = array();

        //details
        $details = $helper->fetchDateDetails($date_from, $date_to);
        //report header
        $header = (array) 
            [
                'branch_details' => $libraries->getBranchDetails($branch_code),
                'period_covered' => 'Covered Period: ' . (($details->date1 == $details->date2) ? $details->date1 : ($details->date1 . " - " . $details->date2)),
            ];

        $remarks = trim($UserID) . " [" . date("mdYHi") . "]";

        if ($details->date1 == $details->beg_month && $details->date2 == $details->end_month) {
            $header['period_covered'] = 'For the month of ' . $details->month;
        }

        $no_data = $helper->checkSJHead($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }
    }
    public function SJPrint($date_from, $date_to, $brcode)
    {
        set_time_limit(0);

        $date1 = date("m/d/Y", strtotime($date_from));
        $date2 = date("m/d/Y", strtotime($date_to));
        $begmonth = date("m/d/Y", strtotime(date("m", strtotime($date_from)) . "/1/" . date("Y", strtotime($date_from))));
        $endmonth = date("m/t/Y", strtotime($date_to));
        $monthof = date("F Y", strtotime($date_from));
        $period = $date_from == $date_to ? $date_from : $date_from . " - " . $date_to;
        $dis_jvno = date("Y-m", strtotime($date_from)) . "-02";
        $db = "tFinance";
        $db1 = "IARS";
        $thisperiod = '';

        if ($brcode == '001') {
            exit();
        }
        if ($brcode != '018') {
            $db1 = "IARS_" . $brcode;
        }

        $rsltype = DB::table('tLots')
            ->distinct()
            ->select('AreaId', 'LotType')
            ->where('LotType', 'crypt')
            ->get();

        if ($date1 == $begmonth && $date2 == $endmonth) {
            $thisperiod = "For the month of " . $monthof;
        } else {
            $thisperiod = "Covered Period: " . $period;
        }
        $arrentry = [];
        $arrjvent = [];
        $arrnolots = [];
        $arrtrivplan = [];

        $sjHeadUids = SalesJournalHead::
            where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid');

        $areaGp1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->pluck('areaid');

        $areaGp2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->pluck('areaid');

        $rs = SalesJournalLot::whereIn('headuid', $sjHeadUids)
            ->whereNotIn('areaid', $areaGp1)
            ->whereNotIn('areaid', $areaGp2)
            ->first();

        if (!$rs) {
            exit();
        }
        $rsbr = LBBranch::where('brcode', $brcode)
            ->select('BrLoc', 'BrAddress')
            ->first();
        $brloc = '';
        $address = '';


        $brloc = strtoupper(trim($rsbr->BrLoc));
        $address = strtoupper(trim($rsbr->BrAddress));
        $rsbr = null;
        $content = "";
        $listtype = "COMPLETE LIST";
        $inst1 = "";
        $cash1 = "";

        //-- Installment
        //-- Lot
        $withdata = "no";
        $rschk = $this->getRecordCount($brcode, $date1, $date2);

        if ($rschk) {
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
            $rsarea = $this->getLotType($brcode, $date1, $date2);

            foreach ($rsarea as $area) {
                $areaid = trim($area->areaid);
                $areaname = str_replace("Ñ", "N", trim(utf8_encode($area->areaname)));
                $inst_area_lot = 0;
                $inst_area_contrec = 0;
                $inst_area_docfee = 0;
                $inst_area_pcf = 0;
                $inst_area_sales = 0;
                $devcost = 3000;
                $payfor1 = "lot";

                foreach ($rsltype as $reco) {
                    $chk_areaid = trim($reco->AreaId);
                    if ($chk_areaid === $areaid) {
                        $payfor1 = 'crypt';
                    }
                }

                //-- Dev cost
                $rsdc = areaGPR::select('devcost')
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $nyear)
                    ->get();

                if ($rsdc) {
                    foreach ($rsdc as $row) {
                        $devcost = round(floatval($row->devcost), 2);
                    }

                }
                $rsdc = null;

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

                $headuid = SalesJournalLot::where('areaid', $areaid)
                    ->where('saletype', '<>', 1)
                    ->distinct()
                    ->pluck('headuid')
                    ->toArray();

                $rslot = SalesJournalHead::where('brcode', $brcode)
                    ->whereBetween('contdate', [$date1, $date2])
                    ->where('epi', 0)
                    ->whereIn('uid', $headuid)
                    ->orderBy('contno')
                    ->get();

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

                        if ($buyer == "CANCELLED") {
                            continue;
                        }

                        //TODO: Transtype
                        $apprinc = 0;
                        $fromupg = "no";
                        $rsupg = SalesJournalLot::where('headuid', $headuid)
                            ->where('areaid', $areaid)
                            ->select('transtype', 'appraisal')
                            ->get();

                        if ($rsupg->isNotEmpty()) {
                            foreach ($rsupg as $row) {
                                $transtype = strtoupper(trim($row->transtype));
                                $appraisal = round(floatval($row->appraisal), 2);
                                if ($transtype === "UPGRADE" || $transtype === "UPGRADED") {
                                    $fromupg = "yes";
                                    $apprinc = round(floatval($row->appraisal), 2);
                                    $rem = "$transtype<br>Prev CN: $prevcn<br>Prev CP: $prevcp<br>Prev Lots: $prevlots<br>App. Inc.: $appraisal";
                                }

                                if ($transtype === "TRANSFER" || $transtype === "DOWNGRADE" || $transtype === "REINSTATE" || $transtype === "RESTRUCTURE") {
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

                                $rsdetail = null;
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
                    }
                }
            }

        }
        return $rslot;


    }
    public function getRecordCount($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->first();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }
    public function getLotType($brcode, $date1, $date2)
    {
        $sj_head = SalesJournalHead::where('brcode', $brcode)
            ->whereBetween('contdate', [$date1, $date2])
            ->where('epi', 0)
            ->pluck('uid')
            ->toArray();
        $area_gpr_1 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $brcode)
            ->where('expansion', 1)
            ->distinct()
            ->pluck('areaid')
            ->toArray();
        $area_gpr_2 = areaGPR::where('brcode', $brcode)
            ->where('bookcode', '<>', $brcode)
            ->distinct()
            ->pluck('areaid')
            ->toArray();

        if (!empty($sj_head)) {
            $lot = SalesJournalLot::whereIn('headuid', $sj_head)
                ->where('saletype', 2)
                ->whereNotIn('areaid', $area_gpr_1)
                ->whereNotIn('areaid', $area_gpr_2)
                ->distinct()
                ->orderBy('areaname')
                ->get();

            if (empty($lot)) {
                return [];
            }
        }
        return $lot;
    }

}

