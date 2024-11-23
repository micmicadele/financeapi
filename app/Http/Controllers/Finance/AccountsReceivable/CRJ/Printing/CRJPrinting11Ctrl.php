<?php

namespace App\Http\Controllers\Finance\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\Fin_Tbl_Areagpr;
use App\Models\Finance\fin_tbl_crjlot_detail;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Finance\tLots;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11Ctrl extends Controller
{

    public function getLotTypes($brcode)
    {
        $database = "tFinance";
        $database1 = "IARS";

        if ($brcode == "001") {
            return response()->json(['message' => 'Error: Head Office?'], 400);
        }
        if ($brcode != "018") $database1 = "IARS_" . $brcode;

        // CRYPTS AND ENTOMBMENTS 09192018
        $lot_types = DB::connection($database1)
            ->table('tLots')
            ->select('AreaId', 'LotType')
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->distinct()
            ->get();

        return $lot_types;
    }

    // CRJ DATA
    public function getCRJDetails($brcode, $start_period, $end_period)
    {
        $detail_interest = 0;
        $detail_principal = 0;
        $detail_credit = 0;
        $detail_debit = 0;

        $grand_credit = 0;
        $grand_debit = 0;

        $lot_types = $this->getLotTypes($brcode);

        $newcoa = $this->getCoa($brcode, $start_period, $end_period);

        $crj_details = CRJHead::where('brcode', $brcode)
            ->whereNotIn('uid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjhead_1.uid')
                    ->from('fin_tbl_crjhead as fin_tbl_crjhead_1')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjhead_1.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjhead_1.brcode', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->whereBetween('ordate', [$start_period, $end_period])
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->limit(100)
            ->get();

        if (count($crj_details) <= 0) {
            return response()->json(['message' => ''], 400);
        }

        // LOOP THROUGH CRJ DATA
        foreach ($crj_details as $row) {
            $uid = $row['uid'];
            $orsource = $row['orsource'];
            $ornumber = $row['ornumber'];
            $ordate = substr($row['ordate'], 0, 10);
            $contnumber = trim($row['contractnumber']);
            $payee = ucwords(strtolower($row['payee']));
            $amount = round(floatval($row['amount']), 2);
            $orstatus = trim($row['orstatus']);

            // RESET
            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            // CHECK IF CONTRACT IS EPI
            $epi = SJHead::where('brcode', $brcode)
                ->where('contno', $contnumber)
                ->where('epi', 1)
                ->first();

            $lot_type = (!empty($epi)) ? "epi" : "";

            // CHECK IF LOT OR ANYTHING ELSE 09192018
            if ($lot_type != "epi") {

                $areas = CRJLotDetail::select('areaid')
                    ->where('headuid', $uid)
                    ->first();

                if (!empty($areas)) {
                    $my_areaid = trim($areas->areaid);

                    foreach ($lot_types as $val) {
                        $comp_areaid = trim($val->AreaId);
                        $comp_type = strtolower(trim($val->LotType));

                        if ($comp_areaid == $my_areaid) {
                            $lot_type = $comp_type;
                            break;
                        }
                    }
                }
            }

            $result = CRJHead::where('brcode', $brcode)
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('uid', $uid)
                ->get();

            if (count($result) > 0) {

                $result_2 = CRJLot::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->where('paytype', '<>', 'reserve')
                    ->get();

                if (count($result_2) > 0) {

                    foreach ($result_2 as $row2) {
                        array_push($coltype, $row2['paytype']);
                        if (floatval($row2['principal']) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row2['principal']), 2);
                        if (floatval($row2['interest']) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row2['interest']), 2);
                        if (floatval($row2['vat']) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row2['vat']), 2);

                        $detail_principal += round(floatval($row2['principal']), 2);
                        $detail_interest += round(floatval($row2['interest']), 2);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $result_3 = CRJSundries::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('headuid', $uid)
                    ->get();

                if (count($result_3) > 0) {
                    foreach ($result_3 as $row3) {
                        $dis_acde = trim($row3['acctcode']);
                        $dis_debit = round(floatval($row3['debit']), 2);
                        $dis_credit = round(floatval($row3['credit']), 2);
                        $grand_debit += $dis_debit;
                        $grand_credit += $dis_credit;
                        $detail_debit += $dis_debit;
                        $detail_credit += $dis_credit;

                        array_push($acctcode, $row3['acctcode']);

                        if (floatval($row3['debit']) == 0) $p1 = "";
                        else $p1 = number_format(floatval($row3['debit']), 2);
                        if (floatval($row3['credit']) == 0) $p2 = "";
                        else $p2 = number_format(floatval($row3['credit']), 2);
                        if (floatval($row3['vat']) == 0) $p3 = "";
                        else $p3 = number_format(floatval($row3['vat']), 2);

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

                        for ($i = 0; $i < count($newcoa); $i++) {
                            $comp_acde = trim($newcoa[$i]['acctcode']);
                            if ($comp_acde == $dis_acde) {
                                $newdr = round(floatval(str_replace(",", "", $newcoa[$i]['debit'])), 2) + $dis_debit;
                                $newcr = round(floatval(str_replace(",", "", $newcoa[$i]['credit'])), 2) + $dis_credit;
                                break;
                            }
                        }
                    }
                }
            }

            // 09192018
            $data = [
                'brcode' => $brcode,
                'orsource' => $orsource,
                'ordate' => $ordate,
                'ornum' => $ornumber,
                'contnum' => $contnumber,
                'payee' => trim($payee),
                'amount' => (float) $amount,
                'paytype' => $coltype,
                'principal' => $principal,
                'interest' => $interest,
                'acctcode' => $acctcode,
                'debit' => $debit,
                'credit' => $credit,
                'uid' => $uid,
                'orstatus' => $orstatus,
                'intvat' => $intvat,
                'sunvat' => $sunvat,
                'ltype' => $lot_type
            ];

            array_push($crj_data, $data);
        }

        return $crj_data;
    }

    // ACCOUNT CODES
    public function getCoa($brcode, $start_period, $end_period)
    {
        $coa = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('acctcode', '!=', '100 200-01')
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = "";
            $lbcoa = LBCoa::select('acctname')->where('acctcode', $acctcode)->first();
            $acctname = is_null($lbcoa->acctname) ? "" :
                trim(str_replace("Ñ", "N", $lbcoa->acctname));
            $acctname = str_replace("'", "`", $acctname);
            $acctname = str_replace("/", "|", $acctname);

            $newcoa[] = array("acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0);
        }

        $newcoa[] = array("acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0);
        // $newcoa[] = array("acctcode"=>"100 200-05", "acctname"=>"CONTRACTS RECEIVABLE ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0);
        $newcoa[] = array("acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0);
        // $newcoa[] = array("acctcode"=>"400 200-04", "acctname"=>"INTEREST INCOME - ENTOMBMENT", "debit"=>0, "credit"=>0);  // 09192018
        $newcoa[] = array("acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0);

        return $newcoa;
    }

    public function getBranch($brcode)
    {
        // BRANCH
        $branch_details = LBBranch::select('brloc', 'braddress')->where('brcode', $brcode)->first();

        $branch_name = str_replace("Ñ", "N", $branch_details->brloc);
        $branch_address = str_replace("Ñ", "N", $branch_details->braddress);

        return [$branch_name, $branch_address];
    }

    // OR SOURCES
    public function printLotDetails($brcode, $start_period, $end_period)
    {
        $crj_data = $this->getCRJDetails($brcode, $start_period, $end_period);

        $or_sources = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$start_period, $end_period])
            ->orderBy('orsource')
            ->distinct()
            ->get();

        foreach ($or_sources as $val) {
            $or_code = trim($val->orsource);
            $or_name = "";

            $get_source_name = ORSource::select('sourcename')
                ->where('sourcecode', $or_code)
                ->first();

            if (!empty($get_source_name)) {
                $or_name = is_null($get_source_name->sourcename) ? ""
                    : strtoupper(trim($get_source_name->sourcename));
            }

            // DETAILS
            $detail_principal = $detail_interest = $detail_debit = $detail_credit = 0;
            $grand_debit = $grand_credit = $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;
            $summary_orsource = array();

            // ORIGINAL LOTS STARTS
            foreach ($crj_data as $row) {

                if (trim($row['orsource']) == $or_code) {
                    $dis_acde = $row['acctcode'];
                    $dis_evat = 0;

                    if (trim($row['orstatus']) == "CANCELLED") $contnumprint = $row['orstatus'];
                    else $contnumprint = $row['contnum'];
                }

                foreach ($row['intvat'] as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['sunvat'] as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                }

                if ($dis_evat == 0) $myevat = 0;
                else $myevat = number_format($dis_evat, 2);

                $data = [
                    'ordate' => $row['ordate'],
                    'ornum' => $row['ornum'],
                    'contnum' => $contnumprint,
                    'payee' => $row['payee'],
                    'paytype' => $row['paytype'],
                    'principal' => $row['principal'],
                    'interest' => $row['interest'],
                    'acctcode' => $row['acctcode'],
                    'debit' => $row['debit'],
                    'credit' => $row['credit'],
                    'evat' => $myevat,
                ];

                array_push($orsource_data, $data);

                foreach ($row['principal'] as $x1) {
                    $total_principal += round(floatval(str_replace(",", "", $x1)), 2);
                    $detail_principal += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['interest'] as $x1) {
                    $total_interest += round(floatval(str_replace(",", "", $x1)), 2);
                    $detail_interest += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['debit'] as $x1) {
                    $detail_debit += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_debit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['credit'] as $x1) {
                    $detail_credit += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
            }

            $summary_orsource = [
                'sum_or_principal' => round($detail_principal, 2),
                'sum_or_interest' => round($detail_interest, 2),
                'sum_or_debit' => round($detail_debit, 2),
                'sum_or_credit' => round($detail_credit, 2),
                'sum_or_evat' => round($grand_evat, 2)
            ];

            $grand_credit += $total_principal + $total_interest;
        }
    }

    public function CRJPrinting11($wc_empid, $wc_brcode, $brcode, $date1, $date2)
    {
        set_time_limit(0);

        $brcode = trim($brcode);
        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $branch_name = "";
        $branch_address = "";
        $crj_data = array();
        $newcoa = array();
        $jv1_details = array();
        $jv3_details = array();
        $grand_debit = 0;
        $grand_credit = 0;
        $total_vat_disc = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc2 = 0;
        $total_vat_plan = 0;



        $jvno = date("Y-m", strtotime($date1));
        $year = date("Y", strtotime($date2));

        $total_gpr_lot = 0;
        $total_gpr_plan = 0;
        $total_output = 0;
        $total_discount = 0;
        $total_gpr_crypt = 0;
        $total_gpr_entombment = 0; // 09192018
        $total_discount_crypt = 0;
        $total_discount_entombment = 0; // 09192018
        $total_evat_crypt = 0;
        $total_evat_entombment = 0; // 09192018
        $total_evat_plan = 0; // 09192018

        $remarks = trim($wc_empid) . " [" . date("mdYHi") . "]";


        $orsource_data = array();

        // OR SOURCES
        $or_sources = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->distinct()
            ->get();

        foreach ($or_sources as $val) {
            $or_code = trim($val->orsource);
            $or_name = "";

            $get_source_name = ORSource::select('sourcename')
                ->where('sourcecode', $or_code)
                ->first();

            if (!empty($get_source_name)) {
                $or_name = is_null($get_source_name->sourcename) ? ""
                    : strtoupper(trim($get_source_name->sourcename));
            }

            // DETAILS
            $detail_principal = $detail_interest = $detail_debit = $detail_credit = 0;
            $grand_debit = $grand_credit = $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;
            $summary_orsource = array();

            // ORIGINAL LOTS STARTS
            foreach ($crj_data as $row) {

                if (trim($row['orsource']) == $or_code) {
                    $dis_acde = $row['acctcode'];
                    $dis_evat = 0;

                    if (trim($row['orstatus']) == "CANCELLED") $contnumprint = $row['orstatus'];
                    else $contnumprint = $row['contnum'];
                }

                foreach ($row['intvat'] as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['sunvat'] as $x1) {
                    $dis_evat += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_evat += round(floatval(str_replace(",", "", $x1)), 2);
                }

                if ($dis_evat == 0) $myevat = 0;
                else $myevat = number_format($dis_evat, 2);

                $data = [
                    'ordate' => $row['ordate'],
                    'ornum' => $row['ornum'],
                    'contnum' => $contnumprint,
                    'payee' => $row['payee'],
                    'paytype' => $row['paytype'],
                    'principal' => $row['principal'],
                    'interest' => $row['interest'],
                    'acctcode' => $row['acctcode'],
                    'debit' => $row['debit'],
                    'credit' => $row['credit'],
                    'evat' => $myevat,
                ];

                array_push($orsource_data, $data);

                foreach ($row['principal'] as $x1) {
                    $total_principal += round(floatval(str_replace(",", "", $x1)), 2);
                    $detail_principal += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['interest'] as $x1) {
                    $total_interest += round(floatval(str_replace(",", "", $x1)), 2);
                    $detail_interest += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['debit'] as $x1) {
                    $detail_debit += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_debit += round(floatval(str_replace(",", "", $x1)), 2);
                }
                foreach ($row['credit'] as $x1) {
                    $detail_credit += round(floatval(str_replace(",", "", $x1)), 2);
                    $grand_credit += round(floatval(str_replace(",", "", $x1)), 2);
                }
            }

            $summary_orsource = [
                'sum_or_principal' => round($detail_principal, 2),
                'sum_or_interest' => round($detail_interest, 2),
                'sum_or_debit' => round($detail_debit, 2),
                'sum_or_credit' => round($detail_credit, 2),
                'sum_or_evat' => round($grand_evat, 2)
            ];

            $grand_credit += $total_principal + $total_interest;

            // BOOK ENTRIES --------------------------------------------------------
            foreach ($newcoa as &$discoa) {
                $discoa["debit"] = 0;
                $discoa["credit"] = 0;
            }

            $sumtotal_crypt = 0;
            $sumtotal_epi_crypt = 0;
            $sumtotal_entomb = 0;
            $sumtotal_icrypt = 0;
            $sumtotal_epi_icrypt = 0;
            $sumtotal_ientomb = 0;
            $sumtotalprin = 0;
            $sumtotalinte = 0;
            $sumtotalvat = 0;
            $sumtotaldr = 0;
            $sumtotalcr = 0;

            foreach ($crj_data as $row) {

                if (trim($row["orsource"]) == $or_code) {
                    $dis_ltype = trim($row["ltype"]); // 09192018

                    foreach ($row['principal'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_crypt += round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "epi") $sumtotal_epi_crypt += round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "entombment") $sumtotalprin += round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($row['interest'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt += round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt += round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "entombment") $sumtotalinte += round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalcr += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    foreach ($row['intvat'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= round(floatval(str_replace(",", "", $x1)), 2);
                        if ($dis_ltype == "entombment") $sumtotalinte -= round(floatval(str_replace(",", "", $x1)), 2);
                        $sumtotalvat += round(floatval(str_replace(",", "", $x1)), 2);
                    }
                    for ($h = 0; $h < count($row['acctcode']); $h++) {
                        $suma_acde = trim($row['acctcode'][$h]);
                        $suma_dr =  round(floatval(str_replace(",", "", $row['debit'][$h])), 2);
                        $suma_cr =  round(floatval(str_replace(",", "", $row['credit'][$h])), 2);
                        $suma_vat = round(floatval(str_replace(",", "", $row['sunvat'][$h])), 2);
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);

                            if ($comp_acde == $suma_acde) {
                                $newdr = round(floatval(str_replace(",", "", $nc["debit"])), 2) + $suma_dr;
                                $newcr = round(floatval(str_replace(",", "", $nc["credit"])), 2) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }
            }

            foreach ($newcoa as &$nc) {
                $comp_acde = trim($nc["acctcode"]);
                if ($comp_acde == "200 500-01") $nc["credit"] = $sumtotalvat;
                if ($comp_acde == "100 200-01") $nc["credit"] = $sumtotalprin + $sumtotal_entomb;
                if ($comp_acde == "100 200-04") $nc["credit"] = $sumtotal_crypt; // 09192018
                if ($comp_acde == "100 200-07") $nc["credit"] = $sumtotal_epi_crypt;
                // if ($comp_acde=="100 200-05") $nc["credit"] = $sumtotal_entomb;
                if ($comp_acde == "400 200-01") $nc["credit"] = $sumtotalinte + $sumtotal_ientomb;
                if ($comp_acde == "400 200-02") $nc["credit"] = $sumtotal_icrypt + $sumtotal_epi_icrypt;
                // if ($comp_acde=="400 200-04") $nc["credit"] = $sumtotal_ientomb;
            }

            $acde = array();

            foreach ($newcoa as $key => $row) {
                $acde[$key] = $row["acctcode"];
            }

            array_multisort($acde, SORT_ASC, $newcoa);

            $accounts_data = $summary_accounts = array();

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = round(floatval($row["debit"]), 2);
                $credit = round(floatval($row["credit"]), 2);

                if ($debit == 0) $pdr = "";
                else $pdr = round($debit, 2);
                if ($credit == 0) $pcr = "";
                else $pcr = round($credit, 2);

                if ($pdr != "" || $pcr != "") {
                    $data = [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => (float) $pdr,
                        'pcr' => (float) $pcr,
                    ];

                    array_push($accounts_data, $data);
                }
            }

            $summary_accounts = [
                'debit' => number_format($sumtotaldr, 2),
                'credit' => number_format($sumtotalcr, 2)
            ];

            // GROSS PROFIT COMPUTATION - LOT ------------------------
            $lot_details = $plan_details = $plus_details = $discount_details = array();

            if ($mybr != "xxx") {

                $lot_details = $this->lotGrossProfitComputation($brcode, $year, $date1, $date2, $or_code, $lot_types, $jv1_details);
                $total_gpr_crypt += $lot_details['total_gpr_crypt'];
                $total_output += $lot_details['total_output'];
                $total_gpr_lot += $lot_details['total_gpr_lot'];
                $total_evat_crypt += $lot_details['total_evat_crypt'];

                $plan_details = $this->planGrossProfitComputation($brcode, $lot_details['contyear'], $year, $date1, $date2, $or_code, $jv1_details);
                $total_evat_plan += $plan_details['total_evat_plan'];
                $total_gpr_plan += $plan_details['total_gpr_plan'];

                $plus_details = $this->plusGrossProfitComputation($brcode, $lot_details['contyear'], $year, $date1, $date2, $or_code, $jv1_details);
                $total_gpr_plan += $plus_details['total_gpr_plan'];
                $total_evat_plan += $plus_details['total_evat_plan'];

                $discount_details = $this->discountGrossProfitComputation($brcode, $year, $date1, $date2, $or_code, $lot_types);
                $total_discount += $discount_details['total_discount'];
                $total_vat_disc1 += $discount_details['total_vat_disc1'];
                $total_vat_disc += $discount_details['total_vat_disc'];
                $total_discount_crypt += $discount_details['total_discount_crypt'];

                // SUB TOTAL
                // $plan2_subdata = [
                //     'col11' => $col11,
                //     'col21' => $col21,
                //     'col31' => $col31,
                //     'col41' => $col41,
                //     'col51' => $col51,
                //     'col61' => $col61,
                //     'col71' => $col71,
                //     'col81' => $col81,
                //     'col91' => $col91,
                //     'col101' => $col101,
                // ];

                // array_push($plan2_subtotal, $plan2_subdata);

                // GRAND TOTAL
                // $plan2_granddata = [
                //     'gcol11' => $gcol11,
                //     'gcol21' => $gcol21,
                //     'gcol31' => $gcol31,
                //     'gcol41' => $gcol41,
                //     'gcol51' => $gcol51,
                //     'gcol61' => $gcol61,
                //     'gcol71' => $gcol71,
                //     'gcol81' => $gcol81,
                //     'gcol91' => $gcol91,
                //     'gcol101' => $gcol101,
                // ];

                // array_push($plan2_grandtotal, $plan2_granddata);

                // if ($planbody1 != "" || $planbody2 != "") {
                //     $sgtotal_data = [
                //         'ggcol11' => $ggcol11,
                //         'ggcol21' => $ggcol21,
                //         'ggcol31' => $ggcol31,
                //         'ggcol41' => $ggcol41,
                //         'ggcol51' => $ggcol51,
                //         'ggcol61' => $ggcol61,
                //         'ggcol71' => $ggcol71,
                //         'ggcol81' => $ggcol81,
                //         'ggcol91' => $ggcol91,
                //         'ggcol101' => $ggcol101,
                //     ];

                //     array_push($super_grandtotal, $sgtotal_data);
                // }


                // TODO: IF MYBRANCH != XXX
                // OVERALL
                // if ($confirmation != "no") {
                //     // SUB TOTAL
                //     $data = [
                //         'col11' => $col11,
                //         'col21' => $col21,
                //         'col31' => $col31,
                //         'col41' => $col41,
                //         'col51' => $col51,
                //     ];

                //     array_push($overall, $data);

                //     // GRAND TOTAL
                //     $data = [
                //         'gcol11' => $gcol11,
                //         'gcol21' => $gcol21,
                //         'gcol31' => $gcol31,
                //         'gcol41' => $gcol41,
                //         'gcol51' => $gcol51,
                //     ];

                //     array_push($overall, $data);
                // }
            }


            $merge_plan = array_merge(
                $plan_details['plan_gpr_data'],
                $plus_details['plus_gpr_data'],
            );

            return ['lot' => $lot_details['lot_gpr_data'], 'plan' => $merge_plan, 'discount' => $discount_details['discount_gpr_data']];
        }

        $ugp_accounts = $summary_details = array();

        // FOR TESTING - JV DATA LAYOUT AND CREATION
        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0 || $total_gpr_entombment > 0 || $total_output > 0 || $total_discount > 0) {

            $grp_details = (object) [
                'crypt' => $total_gpr_crypt,
                'entombment' => $total_gpr_entombment,
                'plan' => $total_gpr_plan,
                'output' => $total_output,
            ];

            $ugp_details = (object) [
                'ugp_crypt' => 0,
                'ugp_entomb' => 0,
                'ugp_lot' => 0,
                'ugp_plan' => 0,
            ];

            if ($total_gpr_lot > 0) {
                $gpr_lot = $total_gpr_lot + $total_gpr_entombment;

                $ugp_lot_data = [
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $gpr_lot,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_lot_data);
            }

            if ($total_gpr_crypt > 0) {
                $rgp_crypt = $total_gpr_crypt;

                $ugp_crypt_data = [
                    'acctcode' => '200 400-04',
                    'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                    'debit' => $rgp_crypt,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_crypt_data);
            }

            if ($total_gpr_plan > 0) {
                $rgp_plan = $total_gpr_plan;

                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => $rgp_plan,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }


            if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0) {

                if ($total_gpr_lot > 0) {
                    $gpr_lot = $total_gpr_lot + $total_gpr_entombment;

                    $ugp_lot_data = [
                        'acctcode' => '400 100-09',
                        'acctname' => 'REALIZED GROSS PROFIT - LOT',
                        'debit' => 0,
                        'credit' => $gpr_lot,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_gpr_crypt > 0) {
                    $rgp_crypt = $total_gpr_crypt;

                    $ugp_crypt_data = [
                        'acctcode' => '400 100-10',
                        'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                        'debit' => 0,
                        'credit' => $rgp_crypt,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_gpr_plan > 0) {
                    $rgp_plan = $total_gpr_plan;

                    $ugp_plan_data = [
                        'acctcode' => '400 100-11',
                        'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                        'debit' => 0,
                        'credit' => $rgp_plan,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }

                // TODO:
                $gpr_total_debit = number_format($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan, 2);
                $gpr_total_credit = number_format($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan, 2);
            }


            // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
            if ($total_output > 0 || $total_discount > 0 || $total_discount_crypt > 0 || $total_evat_crypt > 0) {
                $total_ugp_crypt = $total_discount_crypt + $total_vat_disc1 + $total_evat_crypt;
                $total_ugp_entomb = $total_discount_entombment + $total_vat_disc2 + $total_evat_entombment;
                $total_ugp_lot = $total_discount + $total_vat_disc + $total_output + $total_ugp_entomb;
                $total_ugp_plan = $total_evat_plan;

                $ugp_details = (object) [
                    'ugp_crypt' => $total_ugp_crypt,
                    'ugp_entomb' => $total_ugp_entomb,
                    'ugp_lot' => $total_ugp_lot,
                    'ugp_plan' => $total_ugp_plan,
                ];

                if ($total_ugp_lot > 0) {
                    $ugp_lot = $total_ugp_lot;

                    $ugp_lot_data = [
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $ugp_lot,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_ugp_crypt > 0) {
                    $ugp_crypt = $total_ugp_crypt;

                    $ugp_crypt_data = [
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $ugp_crypt,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_ugp_plan > 0) {
                    $ugp_plan = $total_ugp_plan;

                    $ugp_plan_data = [
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' => $ugp_plan,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }
            }

            $summ_discount = $total_discount + $total_discount_crypt + $total_discount_entombment;
            $summ_output = $total_output + $total_evat_crypt + $total_evat_entombment + $total_evat_plan;

            $summary_details = (object) ['discount' => $summ_discount, 'output' => $summ_output];

            $vat_details = (object) ['disc' => $total_vat_disc, 'disc1' => $total_vat_disc1];

            // CREATION OF JOURNAL VOUCHER
            // $this->createJournalVoucher($brcode, $date1, $date2, $jvno, $remarks, $grp_details, $ugp_details, $vat_details, $summary_details);
        }

        // FOR TESTING - BREAKDOWN LAYOUT DATA
        if (count($jv1_details) > 0) {
            $jourcnal_voucher = $summary_jv = array();
            $txonlot = $txonplan = 0;

            foreach ($jv1_details as $row) {
                $xcontyear = $row["contyear"];
                $xonlot = $row["onlot"];
                $xonplan = $row["onplan"];
                $txonlot += $xonlot;
                $txonplan += $xonplan;

                if ($xonlot <= 0) $xonlot = 0;
                if ($xonplan <= 0) $xonplan = 0;

                $data = [
                    'xcontyear' => $xcontyear,
                    'xonlot' => (float) $xonlot,
                    'xonplan' => (float) $xonplan,
                ];

                array_push($jourcnal_voucher, $data);
            }

            $summary_jv = ['txonlot' => (float) $txonlot, 'txonplan' => (float) $txonplan];
        }

        // return [];
        // return [
        //     'orsource' => ['data' => $orsource_data, 'summary' => $summary_orsource],
        //     'accounts' => ['data' => $accounts_data, 'summary' => $summary_accounts],
        //     'plan' => ['data' => $orsource_data, 'summary' => $summary_orsource],
        //     'ugp' => ['data' => $ugp_accounts, 'summary' => $summary_ugp]
        //     'jv' => ['data' => $jourcnal_voucher, 'summary' => $summary_jv]
        // ];

        $header = (object) [
            'branch_name' => $branch_name,
            'branch_address' => $branch_address,
            'start_period' => $date1,
            'end_period' => $date2,
            'or_name' => $or_name,
            'or_code' => $or_code,
        ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.crj-lot-orsource',
            ['header' => $header, 'body' => ['data' => $orsource_data, 'summary' => $summary_orsource]]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $date2 . ".pdf");
    }

    public function getPrincipal($brcode, $areaid, $contyear, $orsource, $date1, $date2, $paytype)
    {
        // CASH, FP, DOWNPAYMENT, INSTALLMENT
        $crj_total_cash = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
            ->where('brcode', $brcode)
            ->where('orsource', $orsource)
            ->where('areaid', $areaid)
            ->where('paytype', $paytype)
            ->where('contractyear', $contyear)
            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                $query->select('uid')
                    ->from('fin_tbl_crjhead')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->whereBetween('ordate', [$date1, $date2]);
            })
            ->first();

        return is_null($crj_total_cash->total) ? 0 : round(floatval($crj_total_cash->total), 2);
    }

    public function createJournalVoucher($brcode, $date1, $date2, $jvno, $remarks, $gpr_details, $ugp_details, $vat_details, $summary_details)
    {
        $jvno1 = $jvno . "-01";
        $jvno2 = $jvno . "-03";

        CRJjvEntry::where('brcode', '=', $brcode)
            ->where('bookcode', '=', $brcode)
            ->where('expansion', '=', 0)
            ->where('date1', '=', $date1)
            ->where('date2', '=', $date2)
            ->delete();

        if ($gpr_details->lot > 0) {
            $gpr_lot_data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '200 400-01',
                'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                'debit' => $gpr_details->lot + $gpr_details->entombment,
                'credit' => 0,
                'expansion' => 0,
                'remarks' => $remarks,
            ];

            CRJjvEntry::create($gpr_lot_data);
        }

        if ($gpr_details->crypt > 0) {
            $gpr_crypt_data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno1,
                'acctcode' => '200 400-04',
                'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                'debit' => $gpr_details->crypt,
                'credit' => 0,
                'expansion' => 0,
                'remarks' => $remarks,
            ];

            CRJjvEntry::create($gpr_crypt_data);
        }

        if ($gpr_details->plan > 0) {
            $gpr_plan_data = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $brcode,
                'date2' => $brcode,
                'jvno' => $brcode,
                'acctcode' => $brcode,
                'acctname' => $brcode,
                'debit' => $brcode,
                'credit' => $brcode,
                'expansion' => $brcode,
                'remarks' => $brcode,
            ];

            CRJjvEntry::create($gpr_plan_data);
        }

        if ($gpr_details->lot > 0 || $gpr_details->plan > 0 || $gpr_details->crypt > 0) {

            if ($gpr_details->lot > 0) {
                $gpr_lot_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '400 100-09',
                    'acctname' => 'REALIZED GROSS PROFIT - LOT',
                    'debit' => 0,
                    'credit' => $gpr_details->lot + $gpr_details->entombment,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($gpr_lot_data);
            }

            if ($gpr_details->crypt > 0) {
                $gpr_crypt_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '400 100-10',
                    'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                    'debit' => 0,
                    'credit' => $gpr_details->crypt,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($gpr_crypt_data);
            }

            if ($gpr_details->plan > 0) {
                $gpr_plan_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno1,
                    'acctcode' => '400 100-11',
                    'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                    'debit' => 0,
                    'credit' => $gpr_details->plan,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($gpr_plan_data);
            }
        }

        // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
        if ($gpr_details->output > 0 || $gpr_details->discount > 0 || $gpr_details->discount_crypt > 0 || $gpr_details->evat_crypt > 0) {

            if ($ugp_details->ugp_lot > 0) {
                $ugp_lot_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno2,
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $ugp_details->ugp_lot,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($ugp_lot_data);
            }

            if ($ugp_details->ugp_crypt > 0) {
                $ugp_crypt_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno2,
                    'acctcode' => '200 400-04',
                    'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                    'debit' => $ugp_details->ugp_crypt,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($ugp_crypt_data);
            }

            if ($ugp_details->ugp_plan > 0) {
                $ugp_plan_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'date1' => $date1,
                    'date2' => $date2,
                    'jvno' => $jvno2,
                    'acctcode' => '400 100-11',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => $ugp_details->ugp_plan,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                CRJjvEntry::create($ugp_plan_data);
            }
        }

        if ($summary_details->discount > 0) {
            $rebates_discount = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno2,
                'acctcode' => '502 210',
                'acctname' => 'REBATES AND DISCOUNTS',
                'debit' => 0,
                'credit' => $summary_details->discount + $vat_details->disc1 + $vat_details->disc,
                'expansion' => 0,
                'remarks' => $remarks,
            ];

            CRJjvEntry::create($rebates_discount);
        }


        if ($summary_details->output > 0) {
            $evat_output_tax = [
                'brcode' => $brcode,
                'bookcode' => $brcode,
                'date1' => $date1,
                'date2' => $date2,
                'jvno' => $jvno2,
                'acctcode' => '200 500-01',
                'acctname' => 'EVAT - OUTPUT TAX',
                'debit' => 0,
                'credit' => $summary_details->output,
                'expansion' => 0,
                'remarks' => $remarks,
            ];

            CRJjvEntry::create($evat_output_tax);
        }
    }

    public function lotGrossProfitComputation($brcode, $year, $date1, $date2, $or_code, $lot_types, $jv1_details)
    {
        $gpr_lot_data = array();

        $contyear = 0;

        $previous_orsource = "";
        $previous_areaid = "";
        $header = 0;
        $area = "";
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $cashlot = 0;

        $total_gpr_crypt = 0;
        $total_output = 0;
        $total_gpr_lot = 0;
        $total_evat_crypt = 0;

        $crj_lot_detail = fin_tbl_crjlot_detail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjlot_detail.headuid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjlot_detail.headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjlot_detail.areaid', '<>', '0029')
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->distinct()
            ->get();


        foreach ($crj_lot_detail as $row) {
            $orsource = trim($row['orsource']);

            if ($orsource == $or_code) {
                $areaid = trim($row['areaid']);
                $areaname = trim($row['areaname']);
                $contyear = $row['contractyear'];
                $discount = $cash_lot = $cash = $fp = $down_payment = $installment = 0;
                $dev_cost = 3000;
                $dis_ltype = "lot";
                $gpr = 0.5;

                // CASH
                $cash = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $date1, $date2, 'fp');
                // FP
                $fp = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $date1, $date2, 'fp');
                // DOWNPAYMENT
                $down_payment = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $date1, $date2, 'dp');
                // INSTALLMENT
                $installment = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $date1, $date2, 'installment');


                // 09192018
                foreach ($lot_types as $lot) {
                    $comp_areaid = trim($lot->AreaId);
                    $comp_type = strtolower(trim($lot->LotType));

                    if ($comp_areaid == $areaid) {
                        $dis_ltype = $comp_type;
                        break;
                    }
                }

                if ($header > 0) {
                    if ($previous_areaid != $areaid) {
                        $data = [
                            'area' => $area,
                            'col11' => $col11,
                            'col21' => $col21,
                            'col31' => $col31,
                            'col41' => $col41,
                            'col51' => $col51,
                            'col61' => $col61,
                            'col71' => $col71,
                            'col91' => $col91,
                            'colx1' => $colx1,
                            'col81' => $col81,
                            'col101' => $col101,
                        ];

                        array_push($gpr_lot_data, $data);

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($previous_areaid != $areaid) {
                    $previous_areaid = $areaid;
                    if ($previous_orsource != $orsource) $previous_orsource = $orsource;

                    $area = $areaid . ' - ' . $areaname;
                }

                /*
                502 210 - REBATES
                503 370 - INTERMENT
                503 380 - SENIOR
                600 480 - EMPLOYEE
                */

                // GPR AND DEVCOST
                $finance_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('nyear', $contyear)
                    ->first();

                if (!empty($finance_gpr)) {
                    $gpr = round(floatval($finance_gpr->gpr), 4);
                    $dev_cost = round(floatval($finance_gpr->devcost), 2);
                }

                if ($year >= 2017) {
                    if ($contyear == $year) {
                        $myprevyear = $contyear - 1;

                        $finance_gpr2 = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $myprevyear)
                            ->first();

                        if (!empty($finance_gpr2)) {
                            $gpr = round(floatval($finance_gpr2->gpr), 4);
                            $dev_cost = round(floatval($finance_gpr2->devcost), 2);
                        }
                    }
                }

                $crj_lot = CRJLotDetail::where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->get();

                foreach ($crj_lot as $rslote) {
                    $dis_lotid = explode(0, $rslote['lotid']);

                    if (count($dis_lotid) > 3) {
                        $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                        $perlot50 = round(floatval($rslote['lotprice']) * 0.775, 2);
                        $perdisc = round(floatval($rslote['principal']) / $pernolots, 2);
                        $perprin = round(floatval($rslote['principal']), 2);

                        // EXCESS
                        if ($perdisc < $perlot50) {
                            $perlot1 = round(floatval($rslote['lotprice']), 2) - 15000;

                            for ($i = 1; $i <= $pernolots; $i++) {
                                $est1 = $perlot1 * $i;
                                $est2 = round(floatval($rslote['lotprice']), 2) * $i;

                                if ($perprin >= $est1 && $perprin <= $est2) {
                                    $cashlot += $i;
                                    break;
                                }
                            }
                        } else {
                            $cashlot += $pernolots;
                        }
                    } else {
                        $cashlot++;
                    }
                }

                $crj_total_lot = CRJLotDetail::select(
                    DB::raw('SUM(addlot) AS addlot'),
                    DB::raw('SUM(dedlot) AS dedlot'),
                    DB::raw('SUM(newpcf) AS newpcf')
                )
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->where('contractyear', $contyear)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->first();

                $cashlot1 = is_null($crj_total_lot->addlot) ? 0 : intval($crj_total_lot->addlot);
                $cashlot2 = is_null($crj_total_lot->dedlot) ? 0 : intval($crj_total_lot->dedlot);
                $cashlot3 = is_null($crj_total_lot->newpcf) ? 0 : intval($crj_total_lot->newpcf);

                // GATHER PCF AMOUT FROM SJ
                /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$date1' AND '$date2')";
                $rssj = $dbcon->execute($sql);
                $cash_pcf = is_null($rssj->fields['tpcf'])?0:round(floatval($rssj->fields['tpcf']),2);
                $rssj = null;
                 **/

                /**uncomment, 03-23-2022**/
                $cash_pcf = round($cash * 0.1, 2);
                /**uncomment, 03-23-2022**/
                if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                $cash_vat = $cash - round($cash / 1.12, 2);
                $cash_dev = $dev_cost * ($cashlot + $cashlot1 - $cashlot2);
                $cash_net_of_pcf_vat = $cash - ($cash_pcf + $cash_vat);
                $cash_gross_profit = $cash_net_of_pcf_vat - $cash_dev;

                // DISCOUNT
                $discount_year1 = 0;
                $discount_year2 = 0;
                $discount = 0;

                $crj_sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->where('brcode', $brcode)
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsource)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->get();

                if (count($crj_sundries) > 0) {

                    foreach ($crj_sundries as $rownya) {
                        $disgrp_orsource = $rownya['orsource'];
                        $disgrp_ornum = $rownya['ornumber'];
                        $discount_year1 = is_null($rownya['debit']) ? 0 : round(floatval($rownya['debit']), 2);
                        $discount_year2 = is_null($rownya['credit']) ? 0 : round(floatval($rownya['credit']), 2);

                        $contract = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsource)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear) == $contyear) {
                            $discount += $discount_year1 - $discount_year2;
                        }
                    }
                }

                $installment_pcf = round(($down_payment + $fp + $installment - $discount) * 0.1, 2);
                $installment_vat = ($down_payment + $fp + $installment - $discount) - round(($down_payment + $fp + $installment - $discount) / 1.12, 2);
                $installment_gross_profit = round((($down_payment + $fp + $installment - $discount) - ($installment_pcf + $installment_vat)) * $gpr, 2);

                $col1 = $cash == 0 ? 0 : number_format($cash, 2);
                $col2 = ($cash_pcf + $cash_vat) <= 0 ? 0 : number_format($cash_pcf + $cash_vat, 2);
                $col3 = $cash_dev == 0 ? 0 : number_format($cash_dev, 2);
                $col4 = $cash_gross_profit == 0 ? 0 : number_format($cash_gross_profit, 2);
                $col5 = $down_payment == 0 ? 0 : number_format($down_payment, 2);
                $col6 = $fp == 0 ? 0 : number_format($fp, 2);
                $col7 = $installment == 0 ? 0 : number_format($installment, 2);
                $col8 = ($installment_pcf + $installment_vat) == 0 ? 0 : number_format($installment_pcf + $installment_vat, 2);
                $col9a = ($down_payment + $fp + $installment) == 0 ? 0 : number_format($down_payment + $fp + $installment, 2);
                $coldisc = $discount == 0 ? 0 : number_format($discount, 2);
                $col9 = $gpr == 0 ? 0 : number_format($gpr, 4);
                $col10 = $installment_gross_profit == 0 ? 0 : number_format($installment_gross_profit, 2);

                $col11 += $cash;
                $col21 += ($cash_pcf + $cash_vat);
                $col31 += $cash_dev;
                $col41 += $cash_gross_profit;
                $col51 += $down_payment;
                $col61 += $fp;
                $col71 += $installment;
                $col81 += ($installment_pcf + $installment_vat);
                $col101 += $installment_gross_profit;
                $col91 += $down_payment + $fp + $installment;
                $colx1 += $discount;

                $gcol11 += $cash;
                $gcol21 += ($cash_pcf + $cash_vat);
                $gcol31 += $cash_dev;
                $gcol41 += $cash_gross_profit;
                $gcol51 += $down_payment;
                $gcol61 += $fp;
                $gcol71 += $installment;
                $gcol81 += ($installment_pcf + $installment_vat);
                $gcol101 += $installment_gross_profit;
                $gcol91 += $down_payment + $fp + $installment;
                $gcolx1 += $discount;

                if ($dis_ltype == "lot") $total_gpr_lot += $cash_gross_profit + $installment_gross_profit; // 09192018
                if ($dis_ltype == "crypt") $total_gpr_crypt += $cash_gross_profit + $installment_gross_profit;
                if ($dis_ltype == "entombment") $total_gpr_lot += $cash_gross_profit + $installment_gross_profit;
                // OUTPUT TAX
                if ($dis_ltype == "lot") $total_output += $cash_vat + $installment_vat; // 09192018
                if ($dis_ltype == "crypt") $total_evat_crypt += $cash_vat + $installment_vat; // 09192018
                if ($dis_ltype == "entombment") $total_output += $cash_vat + $installment_vat; // 09192018

                if ($contyear >= 1976) {

                    if (count($jv1_details) == 0) {
                        $jv_data = [
                            'contyear' => $contyear,
                            'onlot' => $cash_gross_profit + $installment_gross_profit,
                            'onplan' => 0
                        ];

                        array_push($jv1_details,);
                    } else {
                        $jv_exist = "no";

                        foreach ($jv1_details as &$chk) {

                            if (trim($chk['contyear']) == $contyear) {
                                $chk['onlot'] += ($cash_gross_profit + $installment_gross_profit);
                                $jv_exist = "yes";
                            }
                        }

                        if ($jv_exist == "no") {
                            $jv_data = [
                                'contyear' => $contyear,
                                'onlot' => $cash_gross_profit + $installment_gross_profit,
                                'onplan' => 0
                            ];

                            array_push($jv1_details, $jv_data);
                        }
                    }

                    $data = [
                        'area' => $area,
                        'contyear' => $contyear,
                        'col1' => (float) $col1,
                        'col2' => (float) $col2,
                        'col3' => (float) $col3,
                        'col4' => (float) $col4,
                        'col5' => (float) $col5,
                        'col6' => (float) $col6,
                        'col7' => (float) $col7,
                        'col9a' => (float) $col9a,
                        'coldisc' => (float) $coldisc,
                        'col8' => (float) $col8,
                        'col9' => (float) $col9,
                        'col10' => (float) $col10,
                    ];

                    array_push($gpr_lot_data, $data);
                }

                $header++;
            }
        }

        return [
            'contyear' => (int) $contyear,
            'lot_gpr_data' => $gpr_lot_data,
            'jv1_details' => $jv1_details,
            'total_gpr_crypt' => (float) $total_gpr_crypt,
            'total_output' => (float) $total_output,
            'total_gpr_lot' => (float) $total_gpr_lot,
            'total_evat_crypt' => (float) $total_evat_crypt,
        ];
    }

    public function planGrossProfitComputation($brcode, $contyear, $year, $date1, $date2, $or_code, $jv1_details)
    {
        // GROSS PROFIT COMPUTATION - PLAN (TRIVANTAGE)
        $planbody1 = array();
        $disyr = date("Y");

        $total_evat_plan = 0;
        $total_gpr_plan = 0;

        // INITIALIZE
        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_triv = 0.5;
            $devcost_triv = 3000;

            $fin_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                ->where('brcode', $brcode)
                ->where('areaname', 'TRIVANTAGE')
                ->where('nyear', $yr)
                ->first();

            if (!empty($fin_gpr)) {
                $gpr_triv = round(floatval($fin_gpr->gpr), 4);
                $devcost_triv = round(floatval($fin_gpr->devcost), 2);
            }

            if ($year >= 2017) {
                if ($contyear == $year) {
                    $myprevyear = $yr - 1;

                    $gpr2 = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                        ->where('brcode', $brcode)
                        ->where('areaname', 'TRIVANTAGE')
                        ->where('nyear', $myprevyear)
                        ->first();

                    if (!empty($gpr2)) {
                        $gpr_triv = round(floatval($gpr2->gpr), 4);
                        $devcost_triv = round(floatval($gpr2->devcost), 2);
                    }

                    // CASH
                    $cash_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $date1, $date2,  'cash');

                    // DOWNPAYMENT
                    $downpayment_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $date1, $date2,  'dp');

                    // FP
                    $fp_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $date1, $date2,  'fp');

                    // INSTALLMENT
                    $installment_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $date1, $date2,  'installment');


                    if (
                        $cash_total_drcr['debit'] != 0 || $cash_total_drcr['credit'] != 0 ||
                        $downpayment_total_drcr['debit'] != 0 || $downpayment_total_drcr['credit'] != 0 ||
                        $fp_total_drcr['debit'] != 0 || $fp_total_drcr['credit'] != 0 ||
                        $installment_total_drcr['debit'] != 0 || $installment_total_drcr['credit'] != 0
                    ) {
                        $cash_vat = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - round(($cash_total_drcr['credit'] - $cash_total_drcr['debit']) / 1.12, 2);
                        $cash_cost = 60;
                        $cash_profit = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_vat + $cash_cost);
                        // $total_vat_plan += $cash_vat;

                        $col1 = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) == 0 ? 0 : number_format($cash_total_drcr['credit'] - $cash_total_drcr['debit'], 2);
                        $col2 = $cash_vat == 0 ? 0 : number_format($cash_vat, 2);
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col3 = $cash_cost == 0 ? 0 : number_format($cash_cost, 2);
                        else $col3 = 0;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col4 = $cash_profit == 0 ? 0 : number_format($cash_profit, 2);
                        else $col4 = 0;

                        $col5 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) == 0 ? 0 : number_format($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit'], 2);
                        $col6 = ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) == 0 ? 0 : number_format($fp_total_drcr['credit'] - $fp_total_drcr['debit'], 2);
                        $col7 = ($installment_total_drcr['credit'] - $installment_total_drcr['debit']) == 0 ? 0 : number_format($installment_total_drcr['credit'] - $installment_total_drcr['debit'], 2);

                        $col7a1 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                        $col7a = $col7a1 == 0 ? 0 : number_format($col7a1, 2);

                        $installment_vat = (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - round((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) / 1.12, 2);
                        $installment_gpr = $gpr_triv;
                        $installment_profit = round(((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - $installment_vat) * $installment_gpr, 2);

                        // REALIZATION
                        if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $installment_profit;
                        else  $total_gpr_plan += $installment_profit;

                        // OUTPUT TAX
                        // $total_output += $cash_vat + $installment_vat;
                        $total_evat_plan += $cash_vat + $installment_vat; // 09192018

                        $col8 = $installment_vat == 0 ? 0 : number_format($installment_vat, 2);
                        $col9 = $installment_gpr == 0 ? 0 : number_format($installment_gpr, 4);
                        $col10 = $installment_profit == 0 ? 0 : number_format($installment_profit, 2);

                        $col11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                        $col21 += $cash_vat;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col31 += $cash_cost;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col41 += $cash_profit;
                        $col51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                        $col61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                        $col71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                        $col81 += $col7a1;
                        $col91 += $installment_vat;
                        $col101 += $installment_profit;

                        $gcol11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                        $gcol21 += $cash_vat;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $gcol31 += $cash_cost;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $gcol41 += $cash_profit;
                        $gcol51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                        $gcol61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                        $gcol71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                        $gcol81 += $col7a1;
                        $gcol91 += $installment_vat;
                        $gcol101 += $installment_profit;

                        $ggcol11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                        $ggcol21 += $cash_vat;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $ggcol31 += $cash_cost;
                        if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $ggcol41 += $cash_profit;
                        $ggcol51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                        $ggcol61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                        $ggcol71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                        $ggcol81 += $col7a1;
                        $ggcol91 += $installment_vat;
                        $ggcol101 += $installment_profit;
                        // $total_vat_plan += $installment_vat;

                        if ($yr >= 1976) {
                            if (count($jv1_details) == 0) {
                                $jv_data = [
                                    'contyear' => $yr,
                                    'onlot' => 0,
                                    'onplan' => $installment_profit
                                ];
                                array_push($jv1_details,);
                            } else {
                                $jv_exist = "no";

                                foreach ($jv1_details as &$chk) {
                                    if (trim($chk['contyear']) == $yr) {
                                        $chk['onplan'] += $installment_profit;
                                        $jv_exist = "yes";
                                    }
                                }

                                if ($jv_exist == "no") {
                                    $jv_data = [
                                        'contyear' => $yr,
                                        'onlot' => 0,
                                        'onplan' => $installment_profit
                                    ];
                                    array_push($jv1_details, $jv_data);
                                }
                            }

                            $data = [
                                'yr' => $yr,
                                'col1' => $col1,
                                'col2' => $col2,
                                'col3' => $col3,
                                'col4' => $col4,
                                'col5' => $col5,
                                'col6' => $col6,
                                'col7' => $col7,
                                'col7a' => $col7a,
                                'col8' => $col8,
                                'col9' => $col9,
                                'col10' => $col10,
                            ];

                            array_push($planbody1, $data);
                        }

                        // $plan_sub_total = [
                        //     'col11' => $col11,
                        //     'col21' => $col21,
                        //     'col31' => $col31,
                        //     'col41' => $col41,
                        //     'col51' => $col51,
                        //     'col61' => $col61,
                        //     'col71' => $col71,
                        //     'col81' => $col81,
                        //     'col91' => $col91,
                        //     'col101' => $col101,
                        // ];

                        // array_push($planbody2, $plan_sub_total);

                        // $plan_grand_total = [
                        //     'gcol11' => $gcol11,
                        //     'gcol21' => $gcol21,
                        //     'gcol31' => $gcol31,
                        //     'gcol41' => $gcol41,
                        //     'gcol51' => $gcol51,
                        //     'gcol61' => $gcol61,
                        //     'gcol71' => $gcol71,
                        //     'gcol81' => $gcol81,
                        //     'gcol91' => $gcol91,
                        //     'gcol101' => $gcol101,
                        // ];

                        // array_push($planbody2, $plan_grand_total);

                        // // TODO: PUT THIS ON THE BLADE
                        // if ($planbody2 != "") {
                        //     //     if ($planbody1 == "") $content .= $plan_table . $planheader2 . $planbody2 . $planfooter2;
                        //     //     else $content .= $planheader2 . $planbody2 . $planfooter2;
                        // }

                        // if ($planbody1 != "") {
                        // }
                    }
                }
            }
        }

        return [
            'plan_gpr_data' => $planbody1,
            'total_evat_plan' => (float) $total_evat_plan,
            'total_gpr_plan' => (float) $total_gpr_plan,
        ];
    }

    public function plusGrossProfitComputation($brcode, $contyear, $year, $date1, $date2, $or_code, $jv1_details)
    {
        // PLUS (TRIVANTAGE PLUS)
        $planbody2 = "";
        $planfooter2 = "";
        $disyr = date("Y");
        $plan_2 = array();

        $total_gpr_plan = 0;
        $total_evat_plan = 0;

        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_plus = 0.5;
            $devcost_plus = 3000;

            $area_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                ->where('areaname', 'TRIVANTAGE PLUS')
                ->where('brcode', $brcode)
                ->where('nyear', $yr)
                ->first();

            if (!empty($area_gpr)) {
                $gpr_plus = round(floatval($area_gpr->gpr), 4);
                $devcost_plus = round(floatval($area_gpr->devcost), 2);
            }

            if ($year >= 2017) {
                if ($contyear == $year) {
                    $myprevyear = $yr - 1;

                    $previous_area_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                        ->where('areaname', 'TRIVANTAGE PLUS')
                        ->where('nyear', $myprevyear)
                        ->first();

                    if (!empty($previous_area_gpr)) {
                        $gpr_plus = round(floatval($previous_area_gpr->gpr), 4);
                        $devcost_plus = round(floatval($previous_area_gpr->devcost), 2);
                    }
                }
            }

            // CASH
            $cash_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $date1, $date2, $or_code, 'cash');

            // DOWNPAYMENT
            $downpayment_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $date1, $date2, $or_code, 'dp');

            // FP
            $fp_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $date1, $date2, $or_code, 'fp');

            // INSTALLMENT
            $installment_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $date1, $date2, $or_code, 'installment');

            if (
                $cash_total_drcr['debit'] != 0 || $cash_total_drcr['credit'] != 0 ||
                $downpayment_total_drcr['debit'] != 0 || $downpayment_total_drcr['credit'] != 0 ||
                $fp_total_drcr['debit'] != 0 || $fp_total_drcr['credit'] != 0 ||
                $installment_total_drcr['debit'] != 0 || $installment_total_drcr['credit'] != 0
            ) {
                $cash_vat = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - round(($cash_total_drcr['credit'] - $cash_total_drcr['debit']) / 1.12, 2);
                $cash_cost = 60;
                $cash_profit = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_vat + $cash_cost);
                // $total_vat_plan += $cash_vat;

                $col1 = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) == 0 ? "-" : number_format($cash_total_drcr['credit'] - $cash_total_drcr['debit'], 2);
                $col2 = $cash_vat == 0 ? "-" : number_format($cash_vat, 2);
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col3 = $cash_cost == 0 ? "-" : number_format($cash_cost, 2);
                else $col3 = "-";
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col4 = $cash_profit == 0 ? "-" : number_format($cash_profit, 2);
                else $col4 = "-";

                $col5 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) == 0 ? "-" : number_format($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit'], 2);
                $col6 = ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) == 0 ? "-" : number_format($fp_total_drcr['credit'] - $fp_total_drcr['debit'], 2);
                $col7 = ($installment_total_drcr['credit'] - $installment_total_drcr['debit']) == 0 ? "-" : number_format($installment_total_drcr['credit'] - $installment_total_drcr['debit'], 2);

                $col7a1 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $col7a = $col7a1 == 0 ? "-" : number_format($col7a1, 2);

                $inst_vat = (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - round((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) / 1.12, 2);
                $inst_gpr = $gpr_plus;
                $inst_profit = round(((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - $inst_vat) * $inst_gpr, 2);

                //-- Realization
                if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $inst_profit;
                else  $total_gpr_plan += $inst_profit;
                //-- Output Tax
                // $totaloutput += $cash_vat + $inst_vat;
                $total_evat_plan += $cash_vat + $inst_vat;

                $col8 = $inst_vat == 0 ? "-" : number_format($inst_vat, 2);
                $col9 = $inst_gpr == 0 ? "-" : number_format($inst_gpr, 4);
                $col10 = $inst_profit == 0 ? "-" : number_format($inst_profit, 2);

                $col11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                $col21 += $cash_vat;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col31 += $cash_cost;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col41 += $cash_profit;
                $col51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                $col61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                $col71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $col81 += $col7a1;
                $col91 += $inst_vat;
                $col101 += $inst_profit;

                $gcol11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                $gcol21 += $cash_vat;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $gcol31 += $cash_cost;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $gcol41 += $cash_profit;
                $gcol51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                $gcol61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                $gcol71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $gcol81 += $col7a1;
                $gcol91 += $inst_vat;
                $gcol101 += $inst_profit;

                $ggcol11 += ($cash_total_drcr['credit'] - $cash_total_drcr['debit']);
                $ggcol21 += $cash_vat;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $ggcol31 += $cash_cost;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $ggcol41 += $cash_profit;
                $ggcol51 += ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']);
                $ggcol61 += ($fp_total_drcr['credit'] - $fp_total_drcr['debit']);
                $ggcol71 += ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $ggcol81 += $col7a1;
                $ggcol91 += $inst_vat;
                $ggcol101 += $inst_profit;
                // $total_vat_plan += $inst_vat;

                if ($yr >= 1976) {

                    if (count($jv1_details) == 0) {
                        $jv_data = [
                            'contyear' => $yr,
                            'onlot' => 0,
                            'onplan' => $inst_profit
                        ];
                        array_push($jv1_details, $jv_data);
                    } else {
                        $jv_exist = "no";

                        foreach ($jv1_details as &$chk) {
                            if (trim($chk['contyear']) == $yr) {
                                $chk['onplan'] += $inst_profit;
                                $jv_exist = "yes";
                            }
                        }

                        if ($jv_exist == "no") {
                            $jv_data = [
                                'contyear' => $yr,
                                'onlot' => 0,
                                'onplan' => $inst_profit
                            ];
                            array_push($jv1_details, $jv_data);
                        }
                    }

                    $data = [
                        'yr' => $yr,
                        'col1' => $col1,
                        'col2' => $col2,
                        'col3' => $col3,
                        'col4' => $col4,
                        'col5' => $col5,
                        'col6' => $col6,
                        'col7' => $col7,
                        'col7a' => $col7a,
                        'col8' => $col8,
                        'col9' => $col9,
                        'col10' => $col10,
                    ];

                    array_push($plan_2, $data);
                }
            }
        }

        return [
            'plus_gpr_data' => $plan_2,
            'total_gpr_plan' => (float) $total_gpr_plan,
            'total_evat_plan' => (float) $total_evat_plan,
        ];
    }

    public function discountGrossProfitComputation($brcode, $year, $date1, $date2, $or_code, $lot_types)
    {
        $total_discount = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc = 0;
        $total_discount_crypt = 0;

        $discount_sub_total = array();
        $discount_gpr_data = array();

        // DISCOUNTS
        $crj_discount_data = CRJLotDetail::select('fin_tbl_crjlot_detail.orsource', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjlot_detail.areaname', 'fin_tbl_crjlot_detail.contractyear')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjlot_detail.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('headuid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', '=', $brcode)
                    ->where(function ($subQuery) use ($brcode) {
                        $subQuery->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', '=', 1);
                    });
            })
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        $prevorsrc = "";
        $prevareaid = "";
        $header = 0;
        $confirmation = "no";
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $col11 = $col21 = $col31 = $col41 = $col51 = 0;

        foreach ($crj_discount_data as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $or_code) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
                $gpr = 0.5;
                $dev_cost = 3000;
                $cashlot = $cash = $fp = $down_payment = $installment = 0;
                $dis_ltype = "lot";

                // 09192018
                foreach ($lot_types as $lot) {
                    $comp_areaid = trim($lot->AreaId);
                    $comp_type = strtolower(trim($lot->LotType));

                    if ($comp_areaid == $areaid) {
                        $dis_ltype = $comp_type;
                        break;
                    }
                }

                if ($header > 0) {
                    if ($prevareaid != $areaid) {
                        $data = [
                            'col11' => $col11,
                            'col21' => $col21,
                            'col31' => $col31,
                            'col41' => $col41,
                            'col51' => $col51,
                        ];

                        array_push($discount_sub_total, $data);

                        $col11 = $col21 = $col31 = $col41 = $col51 = 0;
                    }
                }

                if ($prevareaid != $areaid) {
                    $prevareaid = $areaid;
                    if ($prevorsrc != $orsrc) $prevorsrc = $orsrc;
                    $area = $areaid . ' - ' . $areaname;
                }

                /*
                502 210 - rebates
                503 370 - interment
                503 380 - senior
                600 480 - employee
                */

                // GPR AND DEVCOST
                $finance_gpr = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                    ->where('brcode', '=', $brcode)
                    ->where('areaid', '=', $areaid)
                    ->where('nyear', '=', $contyear)
                    ->first();

                if (!empty($finance_gpr)) {
                    $gpr = round(floatval($finance_gpr->gpr), 4);
                    $dev_cost = round(floatval($finance_gpr->devcost), 2);
                }

                if ($year >= 2017) {
                    if ($contyear == $year) {
                        $myprevyear = $contyear - 1;

                        $finance_gpr2 = Fin_Tbl_Areagpr::select('gpr', 'devcost')
                            ->where('brcode', $brcode)
                            ->where('areaid', $areaid)
                            ->where('nyear', $myprevyear)
                            ->first();

                        if (!empty($finance_gpr2)) {
                            $gpr = round(floatval($finance_gpr2->gpr), 4);
                            $dev_cost = round(floatval($finance_gpr2->devcost), 2);
                        }
                    }
                }

                $discount_year1 = 0;
                $discount_year2 = 0;
                $discount_year = 0;

                $crj_sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->where('brcode', '=', $brcode)
                    ->where('acctcode', '=', '502 210')
                    ->where('orsource', '=', $orsrc)
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $date1, $date2) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', '=', $brcode)
                            ->where('orsource', '=', $orsrc)
                            ->whereBetween('ordate', [$date1, $date2]);
                    })
                    ->get();

                if (count($crj_sundries) > 0) {

                    foreach ($crj_sundries as $row) {

                        $disgrp_orsrc = $row["orsource"];
                        $disgrp_ornum = $row["ornumber"];
                        $discount_year1 = is_null($row["debit"]) ? 0 : round(floatval($row["debit"]), 2);
                        $discount_year2 = is_null($row["credit"]) ? 0 : round(floatval($row["credit"]), 2);

                        $contract = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', '=', $disgrp_orsrc)
                            ->where('ornumber', '=', $disgrp_ornum)
                            ->first();

                        if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear) == $contyear) {
                            $discount_year += $discount_year1 - $discount_year2;
                        }
                    }
                }

                if ($discount_year != 0) {
                    $confirmation = "yes";
                    $discount_pcf = round($discount_year * 0.1, 2);
                    $discount_vat = $discount_year - round($discount_year / 1.12, 2);
                    $discount_net_of_pcf_vat = $discount_year - ($discount_pcf + $discount_vat);
                    $disc_gpr = round($discount_net_of_pcf_vat * $gpr, 2);
                    $net_discount = $discount_year - $disc_gpr - $discount_vat;

                    if ($dis_ltype == "lot") $total_vat_disc += $discount_vat;
                    if ($dis_ltype == "crypt") $total_vat_disc1 += $discount_vat;
                    if ($dis_ltype == "entombment") $total_vat_disc += $discount_vat;

                    if ($dis_ltype == "lot") $total_discount += $disc_gpr;
                    if ($dis_ltype == "crypt") $total_discount_crypt += $disc_gpr;
                    if ($dis_ltype == "entombment") $total_discount += $disc_gpr;

                    $col1 = $discount_year == 0 ? "-" : number_format($discount_year, 2);
                    $col2 = ($discount_pcf + $discount_vat) == 0 ? "-" : number_format($discount_pcf + $discount_vat, 2);
                    $col3 = $discount_net_of_pcf_vat == 0 ? "-" : number_format($discount_net_of_pcf_vat, 2);
                    $col4 = $gpr == 0 ? "-" : number_format($gpr, 4);
                    $col5 = $disc_gpr == 0 ? "-" : number_format($disc_gpr, 2);
                    $col6 = $net_discount == 0 ? "-" : number_format($net_discount, 2);

                    $col11 += $discount_year;
                    $col21 += ($discount_pcf + $discount_vat);
                    $col31 += $discount_net_of_pcf_vat;
                    $col41 += $disc_gpr;
                    $col51 += $net_discount;

                    $gcol11 += $discount_year;
                    $gcol21 += ($discount_pcf + $discount_vat);
                    $gcol31 += $discount_net_of_pcf_vat;
                    $gcol41 += $disc_gpr;
                    $gcol51 += $net_discount;

                    $data = [
                        'contyear' => $contyear,
                        'col1' => $col1,
                        'col2' => $col2,
                        'col3' => $col3,
                        'col4' => $col4,
                        'col5' => $col5,
                        'col6' => $col6,
                    ];

                    array_push($discount_gpr_data, $data);

                    $header++;
                }
            }
        }

        return [
            'discount_gpr_data' => $discount_gpr_data,
            'total_discount' => $total_discount,
            'total_vat_disc1' => $total_vat_disc1,
            'total_vat_disc' => $total_vat_disc,
            'total_discount_crypt' => $total_discount_crypt,
        ];
    }

    public function getTotalDrCr($brcode, $or_code, $year, $date1, $date2, $paytype)
    {
        $totaldr = $totalcr = 0;

        // CASH, INSTALLMENT, FP, DOWNPAYMENT
        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                $query->select('headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    });
            })
            ->where('fin_tbl_crjsundries.orsource', $or_code)
            ->where('fin_tbl_crjsundries.contractyear', $year)
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        foreach ($crj_sundries as $my1) {
            $totaldr += round(floatval($my1['debit']), 2);
            $totalcr += round(floatval($my1['credit']), 2);
        }

        return ['debit' => $totaldr, 'credit' => $totalcr];
    }

    public function getTrivantagePlusDrCr($brcode, $year, $date1, $date2, $or_code, $paytype)
    {
        $totaldr = $totalcr = 0;

        // CASH, INSTALLMENT, FP, DOWNPAYMENT
        $crj_sundries = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjlot_detail.headuid')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->whereNotIn('fin_tbl_crjsundries.headuid', function ($query) use ($brcode) {
                $query->select('fin_tbl_crjlot_detail.headuid')
                    ->from('fin_tbl_crjlot_detail')
                    ->leftJoin('fin_tbl_areagpr', 'fin_tbl_crjlot_detail.areaid', '=', 'fin_tbl_areagpr.areaid')
                    ->where('fin_tbl_crjlot_detail.brcode', $brcode)
                    ->where(function ($query) use ($brcode) {
                        $query->where('fin_tbl_areagpr.bookcode', '<>', $brcode)
                            ->orWhere('fin_tbl_areagpr.expansion', 1);
                    })
                    ->distinct();
            })
            ->where('fin_tbl_crjsundries.orsource', $or_code)
            ->where('fin_tbl_crjsundries.contractyear', $year)
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage gold')
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        foreach ($crj_sundries as $row) {
            $totaldr += round(floatval($row["debit"]), 2);
            $totalcr += round(floatval($row["credit"]), 2);
        }

        return ['debit' => $totaldr, 'credit' => $totalcr];
    }

    public function printOfficialReceiptLots()
    {
        // $header = (object) [
        //     'branch_name' => $branch_name,
        //     'branch_address' => $branch_address,
        //     'start_period' => $date1,
        //     'end_period' => $date2,
        //     'or_name' => $or_name,
        //     'or_code' => $or_code,
        //     'tbl_header' => 'orsource',
        // ];

        // $pdf = Pdf::loadView(
        //     'Finance.PrintingForms.AccountsReceivable.CRJ.Lots.crj-lot-orsource',
        //     ['header' => $header, 'body' => ['data' => $orsource_data, 'summary' => $summary_orsource]]
        // )->setPaper('folio', 'landscape');

        // return $pdf->stream('CRJ-LOTS_' . $date2 . ".pdf");
    }
}
