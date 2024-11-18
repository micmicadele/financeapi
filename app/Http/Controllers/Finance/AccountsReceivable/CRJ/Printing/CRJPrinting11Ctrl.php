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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CRJPrinting11Ctrl extends Controller
{
    public function CRJPrinting11($wc_empid, $wc_brcode, $brcode, $date1, $date2)
    {
        $brcode = trim($brcode);
        $myid = trim($wc_empid);
        $mybr = trim($wc_brcode);
        $branch_name = "";
        $branch_addr = "";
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

        // CRJ DATA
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
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->limit(100)
            ->get();

        if (count($crj_details) <= 0) return;

        // ACCOUNT CODES
        $coa = CRJSundries::select('acctcode')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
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

        $detail_principal = 0;
        $detail_interest = 0;
        $detail_debit = 0;
        $detail_credit = 0;

        $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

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
            $crj_data[] = array(
                "brcode" => $brcode,
                "orsource" => $orsource,
                "ordate" => $ordate,
                "ornum" => $ornumber,
                "contnum" => $contnumber,
                "payee" => trim($payee),
                "amount" => (float) $amount,
                "paytype" => $coltype,
                "principal" => $principal,
                "interest" => $interest,
                "acctcode" => $acctcode,
                "debit" => $debit,
                "credit" => $credit,
                "uid" => $uid,
                "orstatus" => $orstatus,
                "intvat" => $intvat,
                "sunvat" => $sunvat,
                "ltype" => $lot_type
            );
        }

        // BRANCH DETAILS
        $branch_details = LBBranch::select('brloc', 'braddress')->where('brcode', $brcode)->first();

        $orsource_data = array();
        $brname = str_replace("Ñ", "N", $branch_details->brloc);
        $braddr = str_replace("Ñ", "N", $branch_details->braddress);

        // OR SOURCES
        $or_sources = CRJHead::select('orsource')
            ->where('brcode', $brcode)
            ->whereBetween('ordate', [$date1, $date2])
            ->orderBy('orsource')
            ->distinct()
            ->get();

        foreach ($or_sources as $val) {
            $source_name = "";
            $source_code = trim($val->orsource);

            $get_source_name = ORSource::select('sourcename')
                ->where('sourcecode', $source_code)
                ->first();

            if (!empty($get_source_name)) {
                $source_name = is_null($get_source_name->sourcename) ? ""
                    : strtoupper(trim($get_source_name->sourcename));
            }

            // DETAILS
            $detail_principal = 0;
            $detail_interest = 0;
            $detail_debit = 0;
            $detail_credit = 0;
            $grand_debit = 0;
            $grand_credit = 0;
            $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;

            $grand_credit += $total_principal + $total_interest;

            foreach ($crj_data as $row) {

                if (trim($row['orsource']) == $source_code) {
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

                $grand_credit += $total_principal + $total_interest;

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
            }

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

                if (trim($data["orsrc"]) == $source_code) {
                    $dis_ltype = trim($row["ltype"]); //09192018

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
                if ($comp_acde == "100 200-04") $nc["credit"] = $sumtotal_crypt; //09192018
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

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = round(floatval($row["debit"]), 2);
                $credit = round(floatval($row["credit"]), 2);

                if ($debit == 0) $pdr = "";
                else $pdr = number_format($debit, 2);
                if ($credit == 0) $pcr = "";
                else $pcr = number_format($credit, 2);

                if ($pdr != "" || $pcr != "") {
                    $data = [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ];

                    array_push($accounts_data, $data);
                }
            }

            // GROSS PROFIT COMPUTATION - LOT
            if ($mybr != "xxx") {

                $gpc_lot_data = array();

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

                $previous_orsource = "";
                $previous_areaid = "";
                $header = 0;
                $area = "";
                $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
                $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;

                // return $lot_types;
                foreach ($crj_lot_detail as $row) {
                    $orsource = trim($row['orsource']);

                    if ($orsource == $source_code) {
                        $areaid = trim($row['areaid']);
                        $areaname = trim($row['areaname']);
                        $contyear = $row['contractyear'];
                        $discount = $cash_lot = $cash = $fp = $downpayment = $installment = 0;
                        $dev_cost = 3000;
                        $dis_ltype = "lot";
                        $gpr = 0.5;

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

                                array_push($gpc_lot_data, $data);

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
                                    ->get();

                                if (count($finance_gpr2) < 0) {
                                    $gpr = round(floatval($finance_gpr2->gpr), 4);
                                    $dev_cost = round(floatval($finance_gpr2->devcost), 2);
                                }
                            }
                        }

                        // CASH
                        $crj_total_cash = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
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

                        $cash = is_null($crj_total_cash->total) ? 0 :
                            round(floatval($crj_total_cash->total), 2);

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

                        $cashlot = 0;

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

                                if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear['']) == $contyear) {
                                    $discount += $discount_year1 - $discount_year2;
                                }
                            }
                        }

                        // FP
                        $fp_total = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'fp')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsource)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $fp = is_null($fp_total->total) ? 0 :
                            round(floatval($fp_total->total), 2);

                        // DOWNPAYMENT
                        $crj_total_downpayment = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'dp')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsource)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $down_payment = is_null($crj_total_downpayment->total) ? 0 :
                            round(floatval($crj_total_downpayment->total), 2);

                        // INSTALLMENT
                        $crj_total_installment = CRJLotDetail::select(DB::raw('SUM(principal) AS total'))
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->where('areaid', $areaid)
                            ->where('paytype', 'installment')
                            ->where('contractyear', $contyear)
                            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $date1, $date2) {
                                $query->select('uid')
                                    ->from('fin_tbl_crjhead')
                                    ->where('brcode', $brcode)
                                    ->where('orsource', $orsource)
                                    ->whereBetween('ordate', [$date1, $date2]);
                            })
                            ->first();

                        $installment = is_null($crj_total_installment->total) ? 0 :
                            round(floatval($crj_total_installment->total), 2);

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
                                $data = [
                                    'contyear' => $contyear,
                                    'onlot' => $cash_gross_profit + $installment_gross_profit,
                                    'onplan' => 0
                                ];

                                array_push($jv1_details, $data);
                            } else {
                                $jv_exist = "no";

                                foreach ($jv1_details as &$chk) {

                                    if (trim($chk['contyear']) == $contyear) {
                                        $jv1gpr = $chk['onlot'] + ($cash_gross_profit + $installment_gross_profit);
                                        $chk['onlot'] = $jv1gpr;
                                        $jv_exist = "yes";
                                    }
                                }

                                if ($jv_exist == "no") {
                                    $data = [
                                        'contyear' => $contyear,
                                        'onlot' => $cash_gross_profit + $installment_gross_profit,
                                        'onplan' => 0
                                    ];

                                    array_push($jv1_details, $data);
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

                            array_push($gpc_lot_data, $data);
                        }

                        $header++;
                    }
                }
            }

            // GROSS PROFIT COMPUTATION - PLAN
            $planbody1 = array();
            $disyr = date("Y");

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
                    ->get();

                if (count($fin_gpr) > 0) {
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
                            ->get();;

                        if (count($gpr2) > 0) {
                            $gpr_triv = round(floatval($gpr2->gpr), 4);
                            $devcost_triv = round(floatval($gpr2->devcost), 2);
                        }

                        // CASH
                        $crj_sundries_cash = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjsundries.orsource', $source_code)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'cash')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr1 = 0;
                        $totalcr1 = 0;

                        foreach ($crj_sundries_cash as $my1) {
                            $totaldr1 += round(floatval($my1['debit']), 2);
                            $totalcr1 += round(floatval($my1['credit']), 2);
                        }

                        // DOWNPAYMENT
                        $dp_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjsundries.orsource', $source_code)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'dp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr2 = 0;
                        $totalcr2 = 0;
                        foreach ($dp_total as $my1) {
                            $totaldr2 += round(floatval($my1['debit']), 2);
                            $totalcr2 += round(floatval($my1['credit']), 2);
                        }

                        // FP
                        $fp_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjsundries.orsource', $source_code)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'fp')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr3 = 0;
                        $totalcr3 = 0;
                        foreach ($fp_total as $my1) {
                            $totaldr3 += round(floatval($my1['debit']), 2);
                            $totalcr3 += round(floatval($my1['credit']), 2);
                        }

                        // MI
                        $mi_total = CRJSundries::select('fin_tbl_crjsundries.uid', 'debit', 'credit')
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
                            ->where('fin_tbl_crjsundries.orsource', $source_code)
                            ->where('fin_tbl_crjsundries.contractyear', $yr)
                            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
                            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
                            ->where('fin_tbl_crjlot_detail.paytype', 'installment')
                            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                            ->where('fin_tbl_crjsundries.brcode', $brcode)
                            ->distinct()
                            ->get();

                        $totaldr4 = 0;
                        $totalcr4 = 0;
                        foreach ($mi_total as $my1) {
                            $totaldr4 += round(floatval($my1['debit']), 2);
                            $totalcr4 += round(floatval($my1['credit']), 2);
                        }

                        if ($totaldr1 != 0 || $totalcr1 != 0 || $totaldr2 != 0 || $totalcr2 != 0 || $totaldr3 != 0 || $totalcr3 != 0 || $totaldr4 != 0 || $totalcr4 != 0) {
                            $cash_vat = ($totalcr1 - $totaldr1) - round(($totalcr1 - $totaldr1) / 1.12, 2);
                            $cash_cost = 60;
                            $cash_profit = ($totalcr1 - $totaldr1) - ($cash_vat + $cash_cost);
                            // $total_vat_plan += $cash_vat;

                            $col1 = ($totalcr1 - $totaldr1) == 0 ? 0 : number_format($totalcr1 - $totaldr1, 2);
                            $col2 = $cash_vat == 0 ? 0 : number_format($cash_vat, 2);
                            if (($totalcr1 - $totaldr1) > 0) $col3 = $cash_cost == 0 ? 0 : number_format($cash_cost, 2);
                            else $col3 = 0;
                            if (($totalcr1 - $totaldr1) > 0) $col4 = $cash_profit == 0 ? 0 : number_format($cash_profit, 2);
                            else $col4 = 0;

                            $col5 = ($totalcr2 - $totaldr2) == 0 ? 0 : number_format($totalcr2 - $totaldr2, 2);
                            $col6 = ($totalcr3 - $totaldr3) == 0 ? 0 : number_format($totalcr3 - $totaldr3, 2);
                            $col7 = ($totalcr4 - $totaldr4) == 0 ? 0 : number_format($totalcr4 - $totaldr4, 2);

                            $col7a1 = ($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4);
                            $col7a = $col7a1 == 0 ? 0 : number_format($col7a1, 2);

                            $installment_vat = (($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - round((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) / 1.12, 2);
                            $installment_gpr = $gpr_triv;
                            $installment_profit = round(((($totalcr2 - $totaldr2) + ($totalcr3 - $totaldr3) + ($totalcr4 - $totaldr4)) - $installment_vat) * $installment_gpr, 2);

                            // REALIZATION
                            if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $installment_profit;
                            else  $total_gpr_plan += $installment_profit;

                            // OUTPUT TAX
                            // $total_output += $cash_vat + $installment_vat;
                            $total_evat_plan += $cash_vat + $installment_vat; // 09192018

                            $col8 = $installment_vat == 0 ? 0 : number_format($installment_vat, 2);
                            $col9 = $installment_gpr == 0 ? 0 : number_format($installment_gpr, 4);
                            $col10 = $installment_profit == 0 ? 0 : number_format($installment_profit, 2);

                            $col11 += ($totalcr1 - $totaldr1);
                            $col21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $col31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $col41 += $cash_profit;
                            $col51 += ($totalcr2 - $totaldr2);
                            $col61 += ($totalcr3 - $totaldr3);
                            $col71 += ($totalcr4 - $totaldr4);
                            $col81 += $col7a1;
                            $col91 += $installment_vat;
                            $col101 += $installment_profit;

                            $gcol11 += ($totalcr1 - $totaldr1);
                            $gcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $gcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $gcol41 += $cash_profit;
                            $gcol51 += ($totalcr2 - $totaldr2);
                            $gcol61 += ($totalcr3 - $totaldr3);
                            $gcol71 += ($totalcr4 - $totaldr4);
                            $gcol81 += $col7a1;
                            $gcol91 += $installment_vat;
                            $gcol101 += $installment_profit;

                            $ggcol11 += ($totalcr1 - $totaldr1);
                            $ggcol21 += $cash_vat;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol31 += $cash_cost;
                            if (($totalcr1 - $totaldr1) > 0) $ggcol41 += $cash_profit;
                            $ggcol51 += ($totalcr2 - $totaldr2);
                            $ggcol61 += ($totalcr3 - $totaldr3);
                            $ggcol71 += ($totalcr4 - $totaldr4);
                            $ggcol81 += $col7a1;
                            $ggcol91 += $installment_vat;
                            $ggcol101 += $installment_profit;
                            // $total_vat_plan += $installment_vat;

                            if ($yr >= 1976) {
                                if (count($jv1_details) == 0) {
                                    $data = [
                                        'contyear' => $yr,
                                        'onlot' => 0,
                                        'onplan' => $installment_profit
                                    ];

                                    array_push($jv1_details, $data);
                                } else {
                                    $jv_exist = "no";
                                    foreach ($jv1_details as &$chk) {
                                        if (trim($chk['contyear']) == $yr) {
                                            $jv1gpr = $chk['onplan'] + $installment_profit;
                                            $chk['onplan'] = $jv1gpr;
                                            $jv_exist = "yes";
                                        }
                                    }
                                    if ($jv_exist == "no") {
                                        $data = [
                                            'contyear' => $yr,
                                            'onlot' => 0,
                                            'onplan' => $installment_profit
                                        ];

                                        array_push($jv1_details, $data);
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

                            $plan_sub_total = [
                                'col11' => $col11,
                                'col21' => $col21,
                                'col31' => $col31,
                                'col41' => $col41,
                                'col51' => $col51,
                                'col61' => $col61,
                                'col71' => $col71,
                                'col81' => $col81,
                                'col91' => $col91,
                                'col101' => $col101,
                            ];

                            array_push($planbody2, $plan_sub_total);

                            $plan_grand_total = [
                                'gcol11' => $gcol11,
                                'gcol21' => $gcol21,
                                'gcol31' => $gcol31,
                                'gcol41' => $gcol41,
                                'gcol51' => $gcol51,
                                'gcol61' => $gcol61,
                                'gcol71' => $gcol71,
                                'gcol81' => $gcol81,
                                'gcol91' => $gcol91,
                                'gcol101' => $gcol101,
                            ];

                            array_push($planbody2, $plan_grand_total);

                            // TODO: PUT THIS ON THE BLADE
                            // if ($planbody2 != "") {
                            //     if ($planbody1 == "") $content .= $plan_table . $planheader2 . $planbody2 . $planfooter2;
                            //     else $content .= $planheader2 . $planbody2 . $planfooter2;
                            // }

                            if ($planbody1 != "" || $planbody2 != "") {
                                $data = [
                                    'ggcol11' => $ggcol11,
                                    'ggcol21' => $ggcol21,
                                    'ggcol31' => $ggcol31,
                                    'ggcol41' => $ggcol41,
                                    'ggcol51' => $ggcol51,
                                    'ggcol61' => $ggcol61,
                                    'ggcol71' => $ggcol71,
                                    'ggcol81' => $ggcol81,
                                    'ggcol91' => $ggcol91,
                                    'ggcol101' => $ggcol101,
                                ];

                                array_push($plan_total, $data);
                            }

                            // DISCOUNTS
                            $crj_discount_data = CRJLotDetail::select('orsource', 'areaid', 'areaname', 'contractyear')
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

                                if ($orsrc == $source_code) {
                                    $areaid = trim($row["areaid"]);
                                    $areaname = trim($row["areaname"]);
                                    $contyear = $row["contractyear"];
                                    $gpr = 0.5;
                                    $dev_cost = 3000;
                                    $cashlot = $cash = $fp = $down_payment = $installment = 0;
                                    $dis_ltype = "lot";

                                    // 09192018
                                    foreach ($lot_types as $lot) {
                                        $comp_areaid = trim($lot["areaid"]);
                                        $comp_type = strtolower(trim($lot["lottype"]));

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
                                        ->get();

                                    if (count($finance_gpr) > 0) {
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
                                                ->get();

                                            if (count($finance_gpr2) < 0) {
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
                                            $discyear1 = is_null($row["debit"]) ? 0 : round(floatval($row["debit"]), 2);
                                            $discyear2 = is_null($row["credit"]) ? 0 : round(floatval($row["credit"]), 2);

                                            $contract = CRJLotDetail::select('areaid', 'contractyear')
                                                ->where('orsource', '=', $disgrp_orsrc)
                                                ->where('ornumber', '=', $disgrp_ornum)
                                                ->get();

                                            if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear) == $contyear) {
                                                $discount_year += $discyear1 - $discyear2;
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

                                        array_push($data, $data);

                                        $header++;
                                    }
                                }
                            }

                            if ($confirmation != "no") {
                                // SUB TOTAL
                                $data = [
                                    'col11' => $col11,
                                    'col21' => $col21,
                                    'col31' => $col31,
                                    'col41' => $col41,
                                    'col51' => $col51,
                                ];

                                array_push($discount_sub_total, $data);

                                // GRAND TOTAL
                                $data = [
                                    'gcol11' => $gcol11,
                                    'gcol21' => $gcol21,
                                    'gcol31' => $gcol31,
                                    'gcol41' => $gcol41,
                                    'gcol51' => $gcol51,
                                ];

                                array_push($discount_grand_total, $data);
                            }
                        }
                    }

                    if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0 || $total_gpr_entombment > 0 || $total_output > 0 || $total_discount > 0) {
                        $jvno1 = $jvno . "-01";
                        $jvno2 = $jvno . "-03";

                        // TODO:
                        // CRJjvEntry::where('brcode', '=', $brcode)
                        //     ->where('bookcode', '=', $brcode)
                        //     ->where('expansion', '=', 0)
                        //     ->where('date1', '=', $date1)
                        //     ->where('date2', '=', $date2)
                        //     ->delete();

                        if ($total_gpr_lot > 0) {
                            $gpr_lot_data = [
                                'brcode' => $brcode,
                                'bookcode' => $brcode,
                                'date1' => $date1,
                                'date2' => $date2,
                                'jvno' => $jvno1,
                                'acctcode' => '200 400-01',
                                'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                                'debit' => $total_gpr_lot + $total_gpr_entombment,
                                'credit' => 0,
                                'expansion' => 0,
                                'remarks' => $remarks,
                            ];

                            // TODO:
                            // CRJjvEntry::create($gpr_lot_data);
                        }

                        if ($total_gpr_crypt > 0) {
                            $gpr_crypt_data = [
                                'brcode' => $brcode,
                                'bookcode' => $brcode,
                                'date1' => $date1,
                                'date2' => $date2,
                                'jvno' => $jvno1,
                                'acctcode' => '200 400-04',
                                'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                                'debit' => $total_gpr_crypt,
                                'credit' => 0,
                                'expansion' => 0,
                                'remarks' => $remarks,
                            ];

                            // TODO:
                            // CRJjvEntry::create($gpr_crypt_data);
                        }

                        if ($total_gpr_plan > 0) {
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

                            // TODO:
                            // CRJjvEntry::create($gpr_plan_data);
                        }

                        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0) {

                            if ($total_gpr_lot > 0) {
                                $gpr_lot_data = [
                                    'brcode' => $brcode,
                                    'bookcode' => $brcode,
                                    'date1' => $date1,
                                    'date2' => $date2,
                                    'jvno' => $jvno1,
                                    'acctcode' => '400 100-09',
                                    'acctname' => 'REALIZED GROSS PROFIT - LOT',
                                    'debit' => 0,
                                    'credit' => $total_gpr_lot + $total_gpr_entombment,
                                    'expansion' => 0,
                                    'remarks' => $remarks,
                                ];

                                // TODO:
                                // CRJjvEntry::create($gpr_lot_data);
                            }

                            if ($total_gpr_crypt > 0) {
                                $gpr_crypt_data = [
                                    'brcode' => $brcode,
                                    'bookcode' => $brcode,
                                    'date1' => $date1,
                                    'date2' => $date2,
                                    'jvno' => $jvno1,
                                    'acctcode' => '400 100-10',
                                    'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                                    'debit' => 0,
                                    'credit' => $total_gpr_crypt,
                                    'expansion' => 0,
                                    'remarks' => $remarks,
                                ];

                                // TODO:
                                // CRJjvEntry::create($gpr_crypt_data);
                            }

                            if ($total_gpr_plan > 0) {
                                $gpr_plan_data = [
                                    'brcode' => $brcode,
                                    'bookcode' => $brcode,
                                    'date1' => $date1,
                                    'date2' => $date2,
                                    'jvno' => $jvno1,
                                    'acctcode' => '400 100-11',
                                    'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                                    'debit' => 0,
                                    'credit' => $total_gpr_plan,
                                    'expansion' => 0,
                                    'remarks' => $remarks,
                                ];

                                // TODO:
                                // CRJjvEntry::create($gpr_plan_data);
                            }

                            $total1 = number_format($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan, 2);
                            $total2 = number_format($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan, 2);
                        }

                        // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
                    }
                }
            }

            // PLUS
        }
    }

    public function grossProfitComputation()
    {

        return 1;
    }
}
