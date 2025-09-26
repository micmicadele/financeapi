<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJjvEntry;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJLotDetail;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class CRJPrinting11Ctrl extends Controller
{

    public function CRJPrinting11($company_code, $brcode, $start_period, $end_period, $UserId)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');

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

        $database = "tFinance";
        $database1 = "IARS";

        if ($brcode == "001") {
            return response()->json(['message' => 'Error: Head Office?'], 400);
        }

        if ($brcode != "018") $database1 = "IARS_" . $brcode;

        // CRYPTS AND ENTOMBMENTS 09192018
        $lot_types = DB::connection($database1)
            ->whereIn('LotType', ['entombment', 'crypt'])
            ->select('AreaId', 'LotType')
            ->table('tLots')
            ->distinct()
            ->get();

        $jvno = date("Y-m", strtotime($start_period));
        $year = date("Y", strtotime($end_period));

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

        $remarks = trim($UserId) . " [" . date("mdYHi") . "]";

        // CRJ DATA
        $crj_details = CRJHead::select(
            'uid',
            'orsource',
            'ornumber',
            'ordate',
            'contractnumber',
            'payee',
            'amount',
            'orstatus'
        )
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
            ->where('brcode', $brcode)
            ->orderBy('fin_tbl_crjhead.orsource')
            ->orderBy('fin_tbl_crjhead.ornumber')
            ->get();

        if (count($crj_details) <= 0) {
            return response()->json(['message' => 'Cash Receipt Journal is not found.'], 404);
        }

        // ACCOUNT CODES
        $coa = CRJSundries::select('fin_tbl_crjsundries.acctcode', 'lbCoA.acctname')
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->leftJoin('lbCoA', 'lbCoA.acctcode', '=', 'fin_tbl_crjsundries.acctcode')
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '!=', '100 200-01')
            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct()
            ->get();

        if (!$coa) {
            return response()->json(['message' => 'Error: No account codes found.'], 400);
        }

        foreach ($coa as $row) {
            $acctcode = $row['acctcode'];
            $acctname = $row['acctname'];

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

        // LOOP THROUGH CRJ DATA
        foreach ($crj_details as $row) {
            $uid = $row['uid'];
            $orsource = $row['orsource'];
            $ornumber = $row['ornumber'];
            $ordate = substr($row['ordate'], 0, 10);
            $contnumber = trim($row['contractnumber']);
            $payee = ucwords(strtolower($row['payee']));
            $amount = floatval($row['amount']);
            $orstatus = trim($row['orstatus']);

            // RESET
            $coltype = $principal = $interest = $intvat = $acctcode = $debit = $credit = $sunvat = array();

            // CHECK IF CONTRACT IS EPI
            $epi = SJHead::select('epi')
                ->where('contno', $contnumber)
                ->where('brcode', $brcode)
                ->where('epi', 1)
                ->first();

            if (empty($epi)) {
                // dapat ma-check parin ng CRJ kung epi or hindi by checking tLots table - krbx 09.25.2025
                $epi = DB::table("$database1.dbo.tLots")
                    ->where('ContractNumber', trim($contnumber))
                    ->where('BrCode', $brcode)
                    ->where('epiTag', 1)
                    ->select('epiTag')
                    ->first();
            }

            $lot_type = (!empty($epi)) ? "epi" : "";

            // CHECK IF LOT OR ANYTHING ELSE 09192018
            if ($lot_type != "epi") {

                $lot_detail = CRJLotDetail::select('areaid')
                    ->where('headuid', $uid)
                    ->first();

                if (!empty($lot_detail)) {
                    $my_areaid = trim($lot_detail->AreaId);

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

            $check_crj_head = CRJHead::select('uid')
                ->where('orsource', $orsource)
                ->where('ornumber', $ornumber)
                ->where('brcode', $brcode)
                ->where('uid', $uid)
                ->first();

            if (!empty($check_crj_head)) {

                $crl_lot = CRJLot::select('paytype', 'principal', 'interest', 'vat')
                    ->where('paytype', '<>', 'reserve')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crl_lot) > 0) {

                    foreach ($crl_lot as $row2) {
                        array_push($coltype, $row2['paytype']);
                        if (floatval($row2['principal']) == 0) $p1 = "";
                        else $p1 = floatval($row2['principal']);
                        if (floatval($row2['interest']) == 0) $p2 = "";
                        else $p2 = floatval($row2['interest']);
                        if (floatval($row2['vat']) == 0) $p3 = "";
                        else $p3 = floatval($row2['vat']);

                        $detail_principal += floatval($row2['principal']);
                        $detail_interest += floatval($row2['interest']);

                        array_push($principal, $p1);
                        array_push($interest, $p2);
                        array_push($intvat, $p3);
                    }
                }

                $crj_sundries = CRJSundries::select('acctcode', 'debit', 'credit', 'vat')
                    ->where('orsource', $orsource)
                    ->where('ornumber', $ornumber)
                    ->where('brcode', $brcode)
                    ->where('headuid', $uid)
                    ->get();

                if (count($crj_sundries) > 0) {
                    foreach ($crj_sundries as $row3) {
                        $dis_acde = trim($row3['acctcode']);
                        $dis_debit = floatval($row3['debit']);
                        $dis_credit = floatval($row3['credit']);
                        $grand_debit += $dis_debit;
                        $grand_credit += $dis_credit;
                        $detail_debit += $dis_debit;
                        $detail_credit += $dis_credit;

                        array_push($acctcode, $row3['acctcode']);

                        if (floatval($row3['debit']) == 0) $p1 = "";
                        else $p1 = floatval($row3['debit']);
                        if (floatval($row3['credit']) == 0) $p2 = "";
                        else $p2 = floatval($row3['credit']);
                        if (floatval($row3['vat']) == 0) $p3 = "";
                        else $p3 = floatval($row3['vat']);

                        array_push($debit, $p1);
                        array_push($credit, $p2);
                        array_push($sunvat, $p3);

                        for ($i = 0; $i < count($newcoa); $i++) {
                            $comp_acde = trim($newcoa[$i]['acctcode']);
                            if ($comp_acde == $dis_acde) {
                                $newdr = floatval(str_replace(",", "", $newcoa[$i]['debit'])) + $dis_debit;
                                $newcr = floatval(str_replace(",", "", $newcoa[$i]['credit'])) + $dis_credit;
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

        // BRANCH
        $branch_details = $this->getBranch($brcode);

        $or_source_data = array();
        $orsource_data = array();

        // OR SOURCES
        $or_sources = CRJHead::select('orsource')
            ->whereBetween('ordate', [$start_period, $end_period])
            ->where('brcode', $brcode)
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

            // if (!isset($orsource_data[$or_code . '^' . $or_name]))
            //     $orsource_data[$or_code . '^' . $or_name]['orsource'] =
            //         $orsource_data[$or_code . '^' . $or_name]['accounts'] =
            //         $orsource_data[$or_code . '^' . $or_name]['gpc'] = array();

            // DETAILS
            $detail_principal = $detail_interest = $detail_debit = $detail_credit = 0;
            $grand_debit = $grand_credit = $grand_evat = 0;
            $total_principal = 0;
            $total_interest = 0;
            $summary_orsource = array();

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


            // ORIGINAL LOTS STARTS
            foreach ($crj_data as $row) {

                if (trim($row['orsource']) == $or_code) {
                    $dis_acde = $row['acctcode'];
                    $dis_evat = 0;

                    if (trim($row['orstatus']) == "CANCELLED") $contnumprint = $row['orstatus'];
                    else $contnumprint = $row['contnum'];

                    // TODO: FROM BOTTOM TO HERE, SAME LOOP NAMAN - krbs
                    $dis_ltype = trim($row["ltype"]); // 09192018

                    foreach ($row['principal'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalprin += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_crypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalprin += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row['interest'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte += floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt += floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte += floatval(str_replace(",", "", $x1));
                        $sumtotalcr += floatval(str_replace(",", "", $x1));
                    }
                    foreach ($row['intvat'] as $x1) {
                        if ($dis_ltype == "lot") $sumtotalinte -= floatval(str_replace(",", "", $x1)); //09192018
                        if ($dis_ltype == "crypt") $sumtotal_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= floatval(str_replace(",", "", $x1));
                        if ($dis_ltype == "entombment") $sumtotalinte -= floatval(str_replace(",", "", $x1));
                        $sumtotalvat += floatval(str_replace(",", "", $x1));
                    }
                    for ($h = 0; $h < count($row['acctcode']); $h++) {
                        $suma_acde = trim($row['acctcode'][$h]);
                        $suma_dr =  floatval(str_replace(",", "", $row['debit'][$h]));
                        $suma_cr =  floatval(str_replace(",", "", $row['credit'][$h]));
                        $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
                        $sumtotalcr += $suma_cr;
                        $sumtotaldr += $suma_dr;

                        $suma_cr -= $suma_vat;
                        $sumtotalvat += $suma_vat;

                        foreach ($newcoa as &$nc) {
                            $comp_acde = trim($nc["acctcode"]);

                            if ($comp_acde == $suma_acde) {
                                $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
                                $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
                                $nc["debit"] = $newdr;
                                $nc["credit"] = $newcr;
                                break;
                            }
                        }
                    }
                }

                foreach ($row['intvat'] as $x1) {
                    $dis_evat += floatval($x1);
                    $grand_evat += floatval($x1);
                }
                foreach ($row['sunvat'] as $x1) {
                    $dis_evat += floatval($x1);
                    $grand_evat += floatval($x1);
                }

                if ($dis_evat == 0) $myevat = 0;
                else $myevat = $dis_evat;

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

                array_push($or_source_data, $data);

                foreach ($row['principal'] as $x1) {
                    $total_principal += floatval(str_replace(",", "", $x1));
                    $detail_principal += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['interest'] as $x1) {
                    $total_interest += floatval(str_replace(",", "", $x1));
                    $detail_interest += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['debit'] as $x1) {
                    $detail_debit += floatval(str_replace(",", "", $x1));
                    $grand_debit += floatval(str_replace(",", "", $x1));
                }
                foreach ($row['credit'] as $x1) {
                    $detail_credit += floatval(str_replace(",", "", $x1));
                    $grand_credit += floatval(str_replace(",", "", $x1));
                }
            }

            $summary_orsource = [
                'principal' => $detail_principal,
                'interest' => $detail_interest,
                'debit' => $detail_debit,
                'credit' => $detail_credit,
                'evat' => $grand_evat
            ];

            $orsourcee = array_merge(['summary' => $summary_orsource], ['data' => $or_source_data]);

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

            // foreach ($crj_data as $row) {

            //     if (trim($row["orsource"]) == $or_code) {
            //         $dis_ltype = trim($row["ltype"]); // 09192018

            //         foreach ($row['principal'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalprin += floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_crypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_crypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalprin += floatval(str_replace(",", "", $x1));
            //             $sumtotalcr += floatval(str_replace(",", "", $x1));
            //         }
            //         foreach ($row['interest'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalinte += floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_icrypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_icrypt += floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalinte += floatval(str_replace(",", "", $x1));
            //             $sumtotalcr += floatval(str_replace(",", "", $x1));
            //         }
            //         foreach ($row['intvat'] as $x1) {
            //             if ($dis_ltype == "lot") $sumtotalinte -= floatval(str_replace(",", "", $x1)); //09192018
            //             if ($dis_ltype == "crypt") $sumtotal_icrypt -= floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "epi") $sumtotal_epi_icrypt -= floatval(str_replace(",", "", $x1));
            //             if ($dis_ltype == "entombment") $sumtotalinte -= floatval(str_replace(",", "", $x1));
            //             $sumtotalvat += floatval(str_replace(",", "", $x1));
            //         }
            //         for ($h = 0; $h < count($row['acctcode']); $h++) {
            //             $suma_acde = trim($row['acctcode'][$h]);
            //             $suma_dr =  floatval(str_replace(",", "", $row['debit'][$h]));
            //             $suma_cr =  floatval(str_replace(",", "", $row['credit'][$h]));
            //             $suma_vat = floatval(str_replace(",", "", $row['sunvat'][$h]));
            //             $sumtotalcr += $suma_cr;
            //             $sumtotaldr += $suma_dr;

            //             $suma_cr -= $suma_vat;
            //             $sumtotalvat += $suma_vat;

            //             foreach ($newcoa as &$nc) {
            //                 $comp_acde = trim($nc["acctcode"]);

            //                 if ($comp_acde == $suma_acde) {
            //                     $newdr = floatval(str_replace(",", "", $nc["debit"])) + $suma_dr;
            //                     $newcr = floatval(str_replace(",", "", $nc["credit"])) + $suma_cr;
            //                     $nc["debit"] = $newdr;
            //                     $nc["credit"] = $newcr;
            //                     break;
            //                 }
            //             }
            //         }
            //     }
            // }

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

            $accounts = $accounts_data = $summary_accounts = array();

            if (!isset($accounts_data)) $accounts_data[$or_name] = array();

            foreach ($newcoa as $row) {
                $acctcode = $row["acctcode"];
                $acctname = $row["acctname"];
                $debit = floatval($row["debit"]);
                $credit = floatval($row["credit"]);

                if ($debit == 0) $pdr = 0;
                else $pdr = $debit;
                if ($credit == 0) $pcr = 0;
                else $pcr = $credit;

                if ($pdr != 0 || $pcr != 0) {
                    array_push($accounts_data, [
                        'acctcode' => $acctcode,
                        'acctname' => $acctname,
                        'pdr' => $pdr,
                        'pcr' => $pcr,
                    ]);
                }
            }

            if (count($accounts_data) > 0) {
                $summary_accounts = [
                    'debit' => (float) $sumtotaldr,
                    'credit' => (float) $sumtotalcr
                ];

                $accounts = array_merge(['data' => $accounts_data], ['summary' => $summary_accounts]);
            }

            // STARTS
            $gpc = array();
            $lot_details = $plan_details = $plus_details = $discount_details = array();
            $lots = $plan = $plus = array();

            if ($company_code != "xxx") {

                // GROSS PROFIT COMPUTATION - LOT
                $lot_details = $this->lotGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types, $jv1_details);
                $total_gpr_crypt += $lot_details['total_gpr_crypt'];
                $total_output += $lot_details['total_output'];
                $total_gpr_lot += $lot_details['total_gpr_lot'];
                $total_evat_crypt += $lot_details['total_evat_crypt'];

                // GROSS PROFIT COMPUTATION - PLAN
                $plan_details = $this->planGrossProfitComputation($brcode, $lot_details['contyear'], $year, $start_period, $end_period, $or_code, $jv1_details);
                $total_evat_plan += $plan_details['total_evat_plan'];
                $total_gpr_plan += $plan_details['total_gpr_plan'];

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $plus_details = $this->plusGrossProfitComputation($brcode, $lot_details['contyear'], $year, $start_period, $end_period, $or_code, $jv1_details);
                $total_gpr_plan += $plus_details['total_gpr_plan'];
                $total_evat_plan += $plus_details['total_evat_plan'];

                if ($plan_details['plan_grandtotal'] != [] || $plus_details['plus_grandtotal'] != []) {
                    $grand_total = [
                        'gcol11' => $plan_details['plan_grandtotal']['gcol11'] + $plus_details['plus_grandtotal']['gcol11'],
                        'gcol21' => $plan_details['plan_grandtotal']['gcol21'] + $plus_details['plus_grandtotal']['gcol21'],
                        'gcol31' => $plan_details['plan_grandtotal']['gcol31'] + $plus_details['plus_grandtotal']['gcol31'],
                        'gcol41' => $plan_details['plan_grandtotal']['gcol41'] + $plus_details['plus_grandtotal']['gcol41'],
                        'gcol51' => $plan_details['plan_grandtotal']['gcol51'] + $plus_details['plus_grandtotal']['gcol51'],
                        'gcol61' => $plan_details['plan_grandtotal']['gcol61'] + $plus_details['plus_grandtotal']['gcol61'],
                        'gcol71' => $plan_details['plan_grandtotal']['gcol71'] + $plus_details['plus_grandtotal']['gcol71'],
                        'gcol81' => $plan_details['plan_grandtotal']['gcol81'] + $plus_details['plus_grandtotal']['gcol81'],
                        'gcol91' => $plan_details['plan_grandtotal']['gcol91'] + $plus_details['plus_grandtotal']['gcol91'],
                        'gcol101' => $plan_details['plan_grandtotal']['gcol101'] + $plus_details['plus_grandtotal']['gcol101'],
                    ];
                }

                // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
                $discount_details = $this->discountGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types);
                $total_discount += $discount_details['total_discount'];
                $total_vat_disc1 += $discount_details['total_vat_disc1'];
                $total_vat_disc += $discount_details['total_vat_disc'];
                $total_discount_crypt += $discount_details['total_discount_crypt'];

                $jv1_details = array_merge($lot_details['jv1_details'], $plan_details['jv1_details'], $plus_details['jv1_details']);

                $gpc = [
                    'lots' => $lot_details['lot_gpr_data'] ?? [],
                    'plan' => $plan_details['plan_gpr_data'] ?? [],
                    'plus' => $plus_details['plus_gpr_data'] ?? [],
                ];
            }

            $orsource_data[$or_code . '^' . $or_name]['orsource'] = $orsourcee;
            $orsource_data[$or_code . '^' . $or_name]['accounts'] = $accounts;
            $orsource_data[$or_code . '^' . $or_name]['gpc'] = $gpc;
        }

        $ugp_accounts =  array();
        $jv1_info = $jv2_info = array();
        $jv_info[$jvno . '-1'] = $jv_info[$jvno . '-3'] = array();

        // JV DATA LAYOUT AND CREATION
        if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0 || $total_gpr_entombment > 0 || $total_output > 0 || $total_discount > 0) {

            $grp_details = (object) [
                'lot' => $total_gpr_lot,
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
                $gpr_lot = floatval($total_gpr_lot + $total_gpr_entombment);

                $ugp_lot_data = [
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $gpr_lot,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_lot_data);
            }

            if ($total_gpr_crypt > 0) {
                $ugp_crypt_data = [
                    'acctcode' => '200 400-04',
                    'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                    'debit' => (float) $total_gpr_crypt,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_crypt_data);
            }

            if ($total_gpr_plan > 0) {
                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => (float) $total_gpr_plan,
                    'credit' => 0,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }


            if ($total_gpr_lot > 0 || $total_gpr_plan > 0 || $total_gpr_crypt > 0) {

                if ($total_gpr_lot > 0) {
                    $gpr_lot = floatval($total_gpr_lot + $total_gpr_entombment);

                    $ugp_lot_data = [
                        'acctcode' => '400 100-09',
                        'acctname' => 'REALIZED GROSS PROFIT - LOT',
                        'debit' => 0,
                        'credit' => $gpr_lot,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_gpr_crypt > 0) {
                    $ugp_crypt_data = [
                        'acctcode' => '400 100-10',
                        'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                        'debit' => 0,
                        'credit' => (float) $total_gpr_crypt,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_gpr_plan > 0) {
                    $ugp_plan_data = [
                        'acctcode' => '400 100-11',
                        'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                        'debit' => 0,
                        'credit' => (float) $total_gpr_plan,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }

                $gpr_total_debit = floatval($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan);
                $gpr_total_credit = floatval($total_gpr_lot + $total_gpr_crypt + $total_gpr_entombment + $total_gpr_plan);

                $jv1_summary = ['debit' => $gpr_total_debit, 'credit' =>  $gpr_total_credit];
            }

            $jv1_info = ['data' => $ugp_accounts, 'summary' => $jv1_summary];

            // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
            if ($total_output > 0 || $total_discount > 0 || $total_discount_crypt > 0 || $total_evat_crypt > 0) {
                $ugp_accounts = array();

                $total_ugp_crypt = floatval($total_discount_crypt + $total_vat_disc1 + $total_evat_crypt);
                $total_ugp_entomb = floatval($total_discount_entombment + $total_vat_disc2 + $total_evat_entombment);
                $total_ugp_lot = floatval($total_discount + $total_vat_disc + $total_output + $total_ugp_entomb);
                $total_ugp_plan = floatval($total_evat_plan);

                $ugp_details = (object) [
                    'ugp_crypt' => $total_ugp_crypt,
                    'ugp_entomb' => $total_ugp_entomb,
                    'ugp_lot' => $total_ugp_lot,
                    'ugp_plan' => $total_ugp_plan,
                ];

                if ($total_ugp_lot > 0) {
                    $ugp_lot_data = [
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $total_ugp_lot,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_lot_data);
                }

                if ($total_ugp_crypt > 0) {
                    $ugp_crypt_data = [
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $total_ugp_crypt,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_crypt_data);
                }

                if ($total_ugp_plan > 0) {
                    $ugp_plan_data = [
                        'acctcode' => '200 400-02',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' => $total_ugp_plan,
                        'credit' => 0,
                    ];

                    array_push($ugp_accounts, $ugp_plan_data);
                }
            }

            if ($total_discount > 0) {
                $total_rebates_discount = floatval($total_discount + $total_vat_disc + $total_vat_disc1);

                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'REBATES AND DISCOUNTS',
                    'debit' => 0,
                    'credit' => $total_rebates_discount,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }

            if ($total_output > 0) {
                $ugp_plan_data = [
                    'acctcode' => '200 400-02',
                    'acctname' => 'EVAT - OUTPUT TAX',
                    'debit' => 0,
                    'credit' => $total_output,
                ];

                array_push($ugp_accounts, $ugp_plan_data);
            }

            $jv2_total_debit = floatval($total_discount + $total_vat_disc1 + $total_vat_disc + $total_output);
            $jv2_total_credit = floatval($total_discount + $total_vat_disc + $total_vat_disc1 + $total_output);

            $jv2_summary = ['debit' => $jv2_total_debit, 'credit' => $jv2_total_credit];

            $jv2_info = ['data' => $ugp_accounts, 'summary' => $jv2_summary];

            $summ_discount = floatval($total_discount + $total_discount_crypt + $total_discount_entombment);
            $summ_output = floatval($total_output + $total_evat_crypt + $total_evat_entombment + $total_evat_plan);

            $summary_details = (object) ['discount' => $summ_discount, 'output' => $summ_output];

            $vat_details = (object) ['disc' => $total_vat_disc, 'disc1' => $total_vat_disc1];

            // CREATION OF JOURNAL VOUCHER
            $this->createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $grp_details, $ugp_details, $vat_details, $summary_details);
        }

        $jv_info[$jvno . '-1'] = $jv1_info;
        $jv_info[$jvno . '-3'] = $jv2_info;

        // FOR TESTING - BREAKDOWN LAYOUT DATA
        if (count($jv1_details) > 0) {
            $journal_voucher = array();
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

                array_push($journal_voucher, $data);
            }

            $summary_jv = ['txonlot' => (float) $txonlot, 'txonplan' => (float) $txonplan];
        }

        $header = [
            'draft' => '',
            'title' => 'CASH RECEIPT JOURNAL',
            'print_name' => "CASH RECEIPT JOURNAL - LOTS",
            'branch_details' => $branch_details['branch_name'],
            'period_covered' => 'COVERED PERIOD ' . date('F Y', strtotime($start_period)),
            'covered_period' => 'Covered Period ' . date('F Y', strtotime($start_period)),
        ];


        ksort($jv_info);

        // return $orsource_data;
        // return $jv_info;

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.CRJ.Lot2.crj-lot',
            ['header' => $header, 'body' => $orsource_data, 'jv_info' => $jv_info,]
        )->setPaper('folio', 'landscape');

        return $pdf->stream('CRJ-LOTS_' . $end_period . ".pdf");
    }

    public function getPrincipal($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, $paytype)
    {
        // CASH, FP, DOWNPAYMENT, INSTALLMENT
        $crj_total_cash = CRJLotDetail::select(DB::raw('SUM(principal) as total'))
            ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                $query->select('uid')
                    ->from('fin_tbl_crjhead')
                    ->where('brcode', $brcode)
                    ->where('orsource', $orsource)
                    ->whereBetween('ordate', [$start_period, $end_period]);
            })
            ->where('contractyear', $contyear)
            ->where('orsource', $orsource)
            ->where('paytype', $paytype)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->first();

        return is_null($crj_total_cash->total) ? 0 : floatval($crj_total_cash->total);
    }

    public function createJournalVoucher($brcode, $start_period, $end_period, $jvno, $remarks, $gpr_details, $ugp_details, $vat_details, $summary_details)
    {
        $jvno1 = $jvno . "-01";
        $jvno2 = $jvno . "-03";
        $entries = array();

        try {
            DB::beginTransaction();

            CRJjvEntry::where('brcode', '=', $brcode)
                ->where('bookcode', '=', $brcode)
                ->where('expansion', '=', 0)
                ->where('start_period', '=', $start_period)
                ->where('end_period', '=', $end_period)
                ->delete();

            if ($gpr_details->lot > 0) {
                $gpr_lot_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                    'jvno' => $jvno1,
                    'acctcode' => '200 400-01',
                    'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                    'debit' => $gpr_details->lot + $gpr_details->entombment,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                array_push($entries, $gpr_lot_data);
                CRJjvEntry::create($gpr_lot_data);
            }

            if ($gpr_details->crypt > 0) {
                $gpr_crypt_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                    'jvno' => $jvno1,
                    'acctcode' => '200 400-04',
                    'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                    'debit' => $gpr_details->crypt,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                array_push($entries, $gpr_crypt_data);
                CRJjvEntry::create($gpr_crypt_data);
            }

            if ($gpr_details->plan > 0) {
                $gpr_plan_data = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                    'jvno' => $jvno1,
                    'acctcode' => '200 400-02',
                    'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                    'debit' => $gpr_details->plan,
                    'credit' => 0,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                array_push($entries, $gpr_plan_data);
                CRJjvEntry::create($gpr_plan_data);
            }

            if ($gpr_details->lot > 0 || $gpr_details->plan > 0 || $gpr_details->crypt > 0) {

                if ($gpr_details->lot > 0) {
                    $gpr_lot_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno1,
                        'acctcode' => '400 100-09',
                        'acctname' => 'REALIZED GROSS PROFIT - LOT',
                        'debit' => 0,
                        'credit' => $gpr_details->lot + $gpr_details->entombment,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $gpr_lot_data);
                    CRJjvEntry::create($gpr_lot_data);
                }

                if ($gpr_details->crypt > 0) {
                    $gpr_crypt_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno1,
                        'acctcode' => '400 100-10',
                        'acctname' => 'REALIZED GROSS PROFIT - CRYPT',
                        'debit' => 0,
                        'credit' => $gpr_details->crypt,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $gpr_crypt_data);
                    CRJjvEntry::create($gpr_crypt_data);
                }

                if ($gpr_details->plan > 0) {
                    $gpr_plan_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno1,
                        'acctcode' => '400 100-11',
                        'acctname' => 'REALIZED GROSS PROFIT - PLAN',
                        'debit' => 0,
                        'credit' => $gpr_details->plan,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $gpr_plan_data);
                    CRJjvEntry::create($gpr_plan_data);
                }
            }

            // JV #3 = ADJUSTMENTS ON REBATES AND DISCOUNTS
            if ($gpr_details->output > 0 || $gpr_details->discount > 0 || $gpr_details->discount_crypt > 0 || $gpr_details->evat_crypt > 0) {

                if ($ugp_details->ugp_lot > 0) {
                    $ugp_lot_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno2,
                        'acctcode' => '200 400-01',
                        'acctname' => 'UNREALIZED GROSS PROFIT LOT',
                        'debit' => $ugp_details->ugp_lot,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $ugp_lot_data);
                    CRJjvEntry::create($ugp_lot_data);
                }

                if ($ugp_details->ugp_crypt > 0) {
                    $ugp_crypt_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno2,
                        'acctcode' => '200 400-04',
                        'acctname' => 'UNREALIZED GROSS PROFIT CRYPT',
                        'debit' => $ugp_details->ugp_crypt,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $ugp_crypt_data);
                    CRJjvEntry::create($ugp_crypt_data);
                }

                if ($ugp_details->ugp_plan > 0) {
                    $ugp_plan_data = [
                        'brcode' => $brcode,
                        'bookcode' => $brcode,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'jvno' => $jvno2,
                        'acctcode' => '400 100-11',
                        'acctname' => 'UNREALIZED GROSS PROFIT PLAN',
                        'debit' => $ugp_details->ugp_plan,
                        'credit' => 0,
                        'expansion' => 0,
                        'remarks' => $remarks,
                    ];

                    array_push($entries, $ugp_plan_data);
                    CRJjvEntry::create($ugp_plan_data);
                }
            }

            if ($summary_details->discount > 0) {
                $rebates_discount = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                    'jvno' => $jvno2,
                    'acctcode' => '502 210',
                    'acctname' => 'REBATES AND DISCOUNTS',
                    'debit' => 0,
                    'credit' => $summary_details->discount + $vat_details->disc1 + $vat_details->disc,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                array_push($entries, $rebates_discount);
                CRJjvEntry::create($rebates_discount);
            }


            if ($summary_details->output > 0) {
                $evat_output_tax = [
                    'brcode' => $brcode,
                    'bookcode' => $brcode,
                    'start_period' => $start_period,
                    'end_period' => $end_period,
                    'jvno' => $jvno2,
                    'acctcode' => '200 500-01',
                    'acctname' => 'EVAT - OUTPUT TAX',
                    'debit' => 0,
                    'credit' => $summary_details->output,
                    'expansion' => 0,
                    'remarks' => $remarks,
                ];

                array_push($entries, $evat_output_tax);
                CRJjvEntry::create($evat_output_tax);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }
    }

    // GROSS PROFIT COMPUTATION - LOT
    public function lotGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types, $jv1_details)
    {
        $gpr_lot_data = array();
        $header = 0;
        $contyear = 0;

        $previous_orsource = "";
        $previous_areaid = "";
        $area = "";
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = $gcolx1 = 0;
        $cashlot = 0;

        $total_gpr_crypt = 0;
        $total_output = 0;
        $total_gpr_lot = 0;
        $total_evat_crypt = 0;

        $sub_total = array();

        $crj_lot_detail = CRJLotDetail::select(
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjlot_detail.areaid', '<>', '0029')
            ->where('fin_tbl_crjhead.brcode', $brcode)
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
                $dis_ltype = "lot";

                // CASH
                $cash = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'fp');
                // FINANCIAL POSITION
                $fp = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'fp');
                // DOWNPAYMENT
                $down_payment = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'dp');
                // INSTALLMENT
                $installment = $this->getPrincipal($brcode, $areaid, $contyear, $orsource, $start_period, $end_period, 'installment');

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

                        $gpr_lot_data[$area]['summary'] = $data;

                        $area = "";
                        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = $colx1 = 0;
                    }
                }

                if ($previous_areaid != $areaid) {
                    $previous_areaid = $areaid;
                    if ($previous_orsource != $orsource) $previous_orsource = $orsource;
                    $area = $areaid . ' - ' . $areaname;
                }

                if (!isset($gpr_lot_data[$area]))
                    $gpr_lot_data[$area]['data'] = $gpr_lot_data[$area]['summary'] = array();

                /*
                502 210 - REBATES
                503 370 - INTERMENT
                503 380 - SENIOR
                600 480 - EMPLOYEE
                */

                // GPR AND DEVCOST
                $grp_devcost = $this->getGPRAndDevCostByAreaId($brcode, $areaid, $contyear, $year);

                $crj_lot = CRJLotDetail::select('lotid', 'lotprice', 'principal')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->get();

                foreach ($crj_lot as $rslote) {
                    $dis_lotid = explode(0, $rslote['lotid']);

                    if (count($dis_lotid) > 3) {
                        $pernolots = intval($dis_lotid[3]) - intval($dis_lotid[2]) + 1;
                        $perlot50 = floatval($rslote['lotprice']) * 0.775;
                        $perdisc = floatval($rslote['principal']) / $pernolots;
                        $perprin = floatval($rslote['principal']);

                        // EXCESS
                        if ($perdisc < $perlot50) {
                            $perlot1 = floatval($rslote['lotprice']) - 15000;

                            for ($i = 1; $i <= $pernolots; $i++) {
                                $est1 = $perlot1 * $i;
                                $est2 = floatval($rslote['lotprice']) * $i;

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
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('contractyear', $contyear)
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->where('paytype', 'cash')
                    ->first();

                $cashlot1 = is_null($crj_total_lot->addlot) ? 0 : intval($crj_total_lot->addlot);
                $cashlot2 = is_null($crj_total_lot->dedlot) ? 0 : intval($crj_total_lot->dedlot);
                $cashlot3 = is_null($crj_total_lot->newpcf) ? 0 : intval($crj_total_lot->newpcf);

                // GATHER PCF AMOUT FROM SJ
                /**03-23-2022, nagddisplay sa previos year ng pcf amount at gpr ng negative na amount na para dapat sa current year na new sale lang
                $sql = "SELECT SUM(pcf) As tpcf FROM fin_tbl_sjlot WHERE areaid='$areaid' AND saletype=1 AND headuid IN (SELECT uid FROM fin_tbl_sjhead WHERE brcode='$brcode' AND contdate BETWEEN '$start_period' AND '$end_period')";
                $rssj = $dbcon->execute($sql);
                $cash_pcf = is_null($rssj->fields['tpcf'])?0:floatval($rssj->fields['tpcf']),2);
                $rssj = null;
                 **/

                /**uncomment, 03-23-2022**/
                $cash_pcf = $cash * 0.1;
                /**uncomment, 03-23-2022**/
                if ($cashlot3 != 0) $cash_pcf = $cashlot3;
                $cash_vat = $cash - $cash / 1.12;
                $cash_dev = $grp_devcost['devcost'] * ($cashlot + $cashlot1 - $cashlot2);
                $cash_net_of_pcf_vat = $cash - ($cash_pcf + $cash_vat);
                $cash_gross_profit = $cash_net_of_pcf_vat - $cash_dev;

                // DISCOUNT
                $discount_year1 = 0;
                $discount_year2 = 0;
                $discount = 0;

                $crj_sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsource, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', $brcode)
                            ->where('orsource', $orsource)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '502 210')
                    ->where('orsource', $orsource)
                    ->where('brcode', $brcode)
                    ->get();

                if (count($crj_sundries) > 0) {

                    foreach ($crj_sundries as $rownya) {
                        $disgrp_orsource = $rownya['orsource'];
                        $disgrp_ornum = $rownya['ornumber'];
                        $discount_year1 = is_null($rownya['debit']) ? 0 : floatval($rownya['debit']);
                        $discount_year2 = is_null($rownya['credit']) ? 0 : floatval($rownya['credit']);

                        $contract = CRJLotDetail::select('areaid', 'contractyear')
                            ->where('orsource', $disgrp_orsource)
                            ->where('ornumber', $disgrp_ornum)
                            ->first();

                        if (trim($contract->areaid) == trim($areaid) && intval($contract->contractyear) == $contyear) {
                            $discount += $discount_year1 - $discount_year2;
                        }
                    }
                }

                $installment_pcf = ($down_payment + $fp + $installment - $discount) * 0.1;
                $installment_vat = ($down_payment + $fp + $installment - $discount) - ($down_payment + $fp + $installment - $discount) / 1.12;
                $installment_gross_profit = (($down_payment + $fp + $installment - $discount) - ($installment_pcf + $installment_vat)) * $grp_devcost['gpr'];

                $col1 = $cash == 0 ? 0 : $cash;
                $col2 = ($cash_pcf + $cash_vat) <= 0 ? 0 : $cash_pcf + $cash_vat;
                $col3 = $cash_dev == 0 ? 0 : $cash_dev;
                $col4 = $cash_gross_profit == 0 ? 0 : $cash_gross_profit;
                $col5 = $down_payment == 0 ? 0 : $down_payment;
                $col6 = $fp == 0 ? 0 : $fp;
                $col7 = $installment == 0 ? 0 : $installment;
                $col8 = ($installment_pcf + $installment_vat) == 0 ? 0 : $installment_pcf + $installment_vat;
                $col9a = ($down_payment + $fp + $installment) == 0 ? 0 : $down_payment + $fp + $installment;
                $coldisc = $discount == 0 ? 0 : $discount;
                $col9 = $grp_devcost['gpr'] == 0 ? 0 : $grp_devcost['gpr'];
                $col10 = $installment_gross_profit == 0 ? 0 : $installment_gross_profit;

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
                        array_push($jv1_details, $jv_data);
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

                    array_push($gpr_lot_data[$area]['data'], $data);
                }

                $header++;

                if ($header < count($crj_lot_detail)) {
                    $data = [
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

                    $gpr_lot_data[$area]['summary'] = $data;
                }
            }
        }

        if (isset($gpr_lot_data[$area]['data'])) {
            $grand_total = [
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
                'gcol61' => $gcol61,
                'gcol71' => $gcol71,
                'gcol91' => $gcol91,
                'gcolx1' => $gcolx1,
                'gcol81' => $gcol81,
            ];

            $gpr_lot_data['summary'] =  $grand_total;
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

    // GROSS PROFIT COMPUTATION - PLAN (TRIVANTAGE)
    public function planGrossProfitComputation($brcode, $contyear, $year, $start_period, $end_period, $or_code, $jv1_details)
    {
        $plan_gpr_data =  array();
        $disyr = date("Y");

        $total_evat_plan = 0;
        $total_gpr_plan = 0;

        // INITIALIZE
        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {

            // GET GPR DEVCOST OF TRIVANTAGE
            $gpr_devcost = $this->getGPRAndDevCostByAreaName($brcode, $yr, $year, $contyear, 'TRIVANTAGE');

            // CASH
            $cash_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $start_period, $end_period,  'cash');
            // DOWNPAYMENT
            $downpayment_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $start_period, $end_period,  'dp');
            // FINANCIAL POSITION
            $fp_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $start_period, $end_period,  'fp');
            // INSTALLMENT
            $installment_total_drcr = $this->getTotalDrCr($brcode, $or_code, $year, $start_period, $end_period,  'installment');

            if (
                $cash_total_drcr['debit'] != 0 || $cash_total_drcr['credit'] != 0 ||
                $downpayment_total_drcr['debit'] != 0 || $downpayment_total_drcr['credit'] != 0 ||
                $fp_total_drcr['debit'] != 0 || $fp_total_drcr['credit'] != 0 ||
                $installment_total_drcr['debit'] != 0 || $installment_total_drcr['credit'] != 0
            ) {
                $cash_vat = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) / 1.12;
                $cash_cost = 60;
                $cash_profit = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_vat + $cash_cost);
                // $total_vat_plan += $cash_vat;

                $col1 = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) == 0 ? 0 : $cash_total_drcr['credit'] - $cash_total_drcr['debit'];
                $col2 = $cash_vat == 0 ? 0 : $cash_vat;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col3 = $cash_cost == 0 ? 0 : $cash_cost;
                else $col3 = 0;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col4 = $cash_profit == 0 ? 0 : $cash_profit;
                else $col4 = 0;

                $col5 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) == 0 ? 0 : $downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit'];
                $col6 = ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) == 0 ? 0 : $fp_total_drcr['credit'] - $fp_total_drcr['debit'];
                $col7 = ($installment_total_drcr['credit'] - $installment_total_drcr['debit']) == 0 ? 0 : $installment_total_drcr['credit'] - $installment_total_drcr['debit'];

                $col7a1 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $col7a = $col7a1 == 0 ? 0 : $col7a1;

                $installment_vat = (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) / 1.12;
                $installment_gpr = $gpr_devcost['gpr'];
                $installment_profit = ((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - $installment_vat) * $installment_gpr;

                // REALIZATION
                if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $installment_profit;
                else  $total_gpr_plan += $installment_profit;

                // OUTPUT TAX
                // $total_output += $cash_vat + $installment_vat;
                $total_evat_plan += $cash_vat + $installment_vat; // 09192018

                $col8 = $installment_vat == 0 ? 0 : $installment_vat;
                $col9 = $installment_gpr == 0 ? 0 : $installment_gpr;
                $col10 = $installment_profit == 0 ? 0 : $installment_profit;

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
                        array_push($jv1_details, $jv_data);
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

                    array_push($plan_gpr_data, $data);
                }
            }
        }

        $sub_total = [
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

        $grand_total = [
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

        return [
            'plan_gpr_data' => $plan_gpr_data,
            'plan_subtotal' => $sub_total,
            'plan_grandtotal' => $grand_total,
            'total_evat_plan' => (float) $total_evat_plan,
            'total_gpr_plan' => (float) $total_gpr_plan,
            'jv1_details' => $jv1_details,
        ];
    }

    // GROSS PROFIT COMPUTATION - PLUS (TRIVANTAGE PLUS)
    public function plusGrossProfitComputation($brcode, $contyear, $year, $start_period, $end_period, $or_code, $jv1_details)
    {
        $disyr = date("Y");
        $plus_gpr_data = array();

        $total_gpr_plan = 0;
        $total_evat_plan = 0;

        $ggcol11 = $ggcol21 = $ggcol31 = $ggcol41 = $ggcol51 = $ggcol61 = $ggcol71 = $ggcol81 = $ggcol91 = $ggcol101 = 0;
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $gcol61 = $gcol71 = $gcol81 = $gcol91 = $gcol101 = 0;
        $col11 = $col21 = $col31 = $col41 = $col51 = $col61 = $col71 = $col81 = $col91 = $col101 = 0;

        for ($yr = 1990; $yr <= $disyr; $yr++) {
            $gpr_devcost['gpr'] = 0.5;
            $gpr_devcost['devcost'] = 3000;

            $gpr_devcost = $this->getGPRAndDevCostByAreaName($brcode, $yr, $year, $contyear, 'TRIVANTAGE PLUS');

            // CASH
            $cash_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $start_period, $end_period, $or_code, 'cash');
            // DOWNPAYMENT
            $downpayment_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $start_period, $end_period, $or_code, 'dp');
            // FINANCIAL POSITION
            $fp_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $start_period, $end_period, $or_code, 'fp');
            // INSTALLMENT
            $installment_total_drcr = $this->getTrivantagePlusDrCr($brcode, $year, $start_period, $end_period, $or_code, 'installment');

            if (
                $cash_total_drcr['debit'] != 0 || $cash_total_drcr['credit'] != 0 ||
                $downpayment_total_drcr['debit'] != 0 || $downpayment_total_drcr['credit'] != 0 ||
                $fp_total_drcr['debit'] != 0 || $fp_total_drcr['credit'] != 0 ||
                $installment_total_drcr['debit'] != 0 || $installment_total_drcr['credit'] != 0
            ) {
                $cash_vat = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) / 1.12;
                $cash_cost = 60;
                $cash_profit = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) - ($cash_vat + $cash_cost);
                // $total_vat_plan += $cash_vat;

                $col1 = ($cash_total_drcr['credit'] - $cash_total_drcr['debit']) == 0 ? "-" : $cash_total_drcr['credit'] - $cash_total_drcr['debit'];
                $col2 = $cash_vat == 0 ? "-" : $cash_vat;
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col3 = $cash_cost == 0 ? "-" : $cash_cost;
                else $col3 = "-";
                if (($cash_total_drcr['credit'] - $cash_total_drcr['debit']) > 0) $col4 = $cash_profit == 0 ? "-" : $cash_profit;
                else $col4 = "-";

                $col5 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) == 0 ? "-" : $downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit'];
                $col6 = ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) == 0 ? "-" : $fp_total_drcr['credit'] - $fp_total_drcr['debit'];
                $col7 = ($installment_total_drcr['credit'] - $installment_total_drcr['debit']) == 0 ? "-" : $installment_total_drcr['credit'] - $installment_total_drcr['debit'];

                $col7a1 = ($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit']);
                $col7a = $col7a1 == 0 ? "-" : $col7a1;

                $inst_vat = (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - (($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) / 1.12;
                $inst_gpr = $gpr_devcost['gpr'];
                $inst_profit = ((($downpayment_total_drcr['credit'] - $downpayment_total_drcr['debit']) + ($fp_total_drcr['credit'] - $fp_total_drcr['debit']) + ($installment_total_drcr['credit'] - $installment_total_drcr['debit'])) - $inst_vat) * $inst_gpr;

                //-- REALIZATION
                if ($cash_profit >= 0) $total_gpr_plan += $cash_profit + $inst_profit;
                else  $total_gpr_plan += $inst_profit;
                //-- OUTPUT TAX
                // $totaloutput += $cash_vat + $inst_vat;
                $total_evat_plan += $cash_vat + $inst_vat;

                $col8 = $inst_vat == 0 ? "-" : $inst_vat;
                $col9 = $inst_gpr == 0 ? "-" : $inst_gpr;
                $col10 = $inst_profit == 0 ? "-" : $inst_profit;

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

                    array_push($plus_gpr_data, $data);
                }
            }
        }

        $sub_total = [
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

        $grand_total = [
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

        return [
            'plus_gpr_data' => $plus_gpr_data,
            'plus_subtotal' => $sub_total,
            'plus_grandtotal' => $grand_total,
            'total_gpr_plan' => (float) $total_gpr_plan,
            'total_evat_plan' => (float) $total_evat_plan,
            'jv1_details' => $jv1_details,
        ];
    }

    // DISCOUNT
    public function discountGrossProfitComputation($brcode, $year, $start_period, $end_period, $or_code, $lot_types)
    {
        $discount_gpr_data = array();
        $discount_sub_total = array();

        $total_discount = 0;
        $total_vat_disc1 = 0;
        $total_vat_disc = 0;
        $total_discount_crypt = 0;

        // DISCOUNTS
        $crj_discount_data = CRJLotDetail::select(
            'fin_tbl_crjlot_detail.orsource',
            'fin_tbl_crjlot_detail.areaid',
            'fin_tbl_crjlot_detail.areaname',
            'fin_tbl_crjlot_detail.contractyear'
        )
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->orderBy('fin_tbl_crjlot_detail.orsource')
            ->orderBy('fin_tbl_crjlot_detail.areaname')
            ->orderBy('fin_tbl_crjlot_detail.contractyear')
            ->get();

        $prevorsrc = "";
        $prevareaid = "";
        $confirmation = "no";
        $gcol11 = $gcol21 = $gcol31 = $gcol41 = $gcol51 = $col11 = $col21 = $col31 = $col41 = $col51 = 0;

        foreach ($crj_discount_data as $row) {
            $orsrc = trim($row["orsource"]);

            if ($orsrc == $or_code) {
                $areaid = trim($row["areaid"]);
                $areaname = trim($row["areaname"]);
                $contyear = $row["contractyear"];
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
                $gpr_devcost = $this->getGPRAndDevCostByAreaId($brcode, $areaid, $contyear, $year);

                $discount_year1 = 0;
                $discount_year2 = 0;
                $discount_year = 0;

                $crj_sundries = CRJSundries::select('orsource', 'ornumber', 'debit', 'credit')
                    ->whereIn('headuid', function ($query) use ($brcode, $orsrc, $start_period, $end_period) {
                        $query->select('uid')
                            ->from('fin_tbl_crjhead')
                            ->where('brcode', '=', $brcode)
                            ->where('orsource', '=', $orsrc)
                            ->whereBetween('ordate', [$start_period, $end_period]);
                    })
                    ->where('acctcode', '=', '502 210')
                    ->where('orsource', '=', $orsrc)
                    ->where('brcode', '=', $brcode)
                    ->get();

                if (count($crj_sundries) > 0) {

                    foreach ($crj_sundries as $row) {

                        $disgrp_orsrc = $row["orsource"];
                        $disgrp_ornum = $row["ornumber"];
                        $discount_year1 = is_null($row["debit"]) ? 0 : floatval($row["debit"]);
                        $discount_year2 = is_null($row["credit"]) ? 0 : floatval($row["credit"]);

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
                    $discount_pcf = $discount_year * 0.1;
                    $discount_vat = $discount_year - $discount_year / 1.12;
                    $discount_net_of_pcf_vat = $discount_year - ($discount_pcf + $discount_vat);
                    $disc_gpr = $discount_net_of_pcf_vat * $gpr_devcost['gpr'];
                    $net_discount = $discount_year - $disc_gpr - $discount_vat;

                    if ($dis_ltype == "lot") $total_vat_disc += $discount_vat;
                    if ($dis_ltype == "crypt") $total_vat_disc1 += $discount_vat;
                    if ($dis_ltype == "entombment") $total_vat_disc += $discount_vat;

                    if ($dis_ltype == "lot") $total_discount += $disc_gpr;
                    if ($dis_ltype == "crypt") $total_discount_crypt += $disc_gpr;
                    if ($dis_ltype == "entombment") $total_discount += $disc_gpr;

                    $col1 = $discount_year == 0 ? "-" : $discount_year;
                    $col2 = ($discount_pcf + $discount_vat) == 0 ? "-" : $discount_pcf + $discount_vat;
                    $col3 = $discount_net_of_pcf_vat == 0 ? "-" : $discount_net_of_pcf_vat;
                    $col4 = $gpr_devcost['gpr'] == 0 ? "-" : $gpr_devcost['gpr'];
                    $col5 = $disc_gpr == 0 ? "-" : $disc_gpr;
                    $col6 = $net_discount == 0 ? "-" : $net_discount;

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
                }
            }
        }

        $sub_total = $grand_total = array();

        if ($confirmation != "no") {
            $sub_total = [
                'col11' => $col11,
                'col21' => $col21,
                'col31' => $col31,
                'col41' => $col41,
                'col51' => $col51,
            ];

            $grand_total = [
                'gcol11' => $gcol11,
                'gcol21' => $gcol21,
                'gcol31' => $gcol31,
                'gcol41' => $gcol41,
                'gcol51' => $gcol51,
            ];
        }

        return [
            'discount_gpr_data' => $discount_gpr_data,
            'discount_subtotal' => $sub_total,
            'discount_grandtotal' => $grand_total,
            'total_discount' => $total_discount,
            'total_vat_disc1' => $total_vat_disc1,
            'total_vat_disc' => $total_vat_disc,
            'total_discount_crypt' => $total_discount_crypt,
        ];
    }

    public function getTotalDrCr($brcode, $or_code, $year, $start_period, $end_period, $paytype)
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.remarks', 'trivantage')
            ->where('fin_tbl_crjsundries.contractyear', $year)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $or_code)
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->distinct()
            ->get();

        foreach ($crj_sundries as $my1) {
            $totaldr += floatval($my1['debit']);
            $totalcr += floatval($my1['credit']);
        }

        return ['debit' => $totaldr, 'credit' => $totalcr];
    }

    public function getTrivantagePlusDrCr($brcode, $year, $start_period, $end_period, $or_code, $paytype)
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
            ->whereBetween('fin_tbl_crjhead.ordate', [$start_period, $end_period])
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage gold')
            ->where('fin_tbl_crjsundries.remarks', '<>', 'trivantage')
            ->where('fin_tbl_crjsundries.acctcode', '100 200-02')
            ->where('fin_tbl_crjsundries.contractyear', $year)
            ->where('fin_tbl_crjlot_detail.paytype', $paytype)
            ->where('fin_tbl_crjsundries.orsource', $or_code)
            ->where('fin_tbl_crjsundries.remarks', '<>', '')
            ->where('fin_tbl_crjsundries.brcode', $brcode)
            ->whereNotNull('fin_tbl_crjsundries.remarks')
            ->distinct()
            ->get();

        foreach ($crj_sundries as $row) {
            $totaldr += floatval($row["debit"]);
            $totalcr += floatval($row["credit"]);
        }

        return ['debit' => $totaldr, 'credit' => $totalcr];
    }

    public function getGPRAndDevCostByAreaId($brcode, $areaid, $contyear, $year)
    {
        $gpr = 0.5;
        $devcost = 3000;

        $finance_gpr = areaGPR::select('gpr', 'devcost')
            ->where('nyear', $contyear)
            ->where('brcode', $brcode)
            ->where('areaid', $areaid)
            ->first();

        if (!empty($finance_gpr)) {
            $gpr = floatval($finance_gpr->gpr);
            $devcost = floatval($finance_gpr->devcost);
        }

        if ($year >= 2017) {
            if ($contyear == $year) {
                $myprevyear = $contyear - 1;

                $finance_gpr2 = areaGPR::select('gpr', 'devcost')
                    ->where('nyear', $myprevyear)
                    ->where('brcode', $brcode)
                    ->where('areaid', $areaid)
                    ->first();

                if (!empty($finance_gpr2)) {
                    $gpr = floatval($finance_gpr2->gpr);
                    $devcost = floatval($finance_gpr2->devcost);
                }
            }
        }

        return ['gpr' => $gpr, 'devcost' => $devcost];
    }

    public function getGPRAndDevCostByAreaName($brcode, $yr, $year, $contyear, $areaname)
    {
        $gpr = 0.5;
        $devcost = 3000;

        $area_gpr = areaGPR::select('gpr', 'devcost')
            ->where('areaname', $areaname)
            ->where('brcode', $brcode)
            ->where('nyear', $yr)
            ->first();

        if (!empty($area_gpr)) {
            $gpr = floatval($area_gpr->gpr);
            $devcost = floatval($area_gpr->devcost);
        }

        if ($year >= 2017) {
            if ($contyear == $year) {
                $myprevyear = $yr - 1;

                $area_gpr2 = areaGPR::select('gpr', 'devcost')
                    ->where('areaname', $areaname)
                    ->where('nyear', $myprevyear)
                    ->where('brcode', $brcode)
                    ->first();

                if (!empty($area_gpr2)) {
                    $gpr = floatval($area_gpr2->gpr);
                    $devcost = floatval($area_gpr2->devcost);
                }
            }
        }

        return ['gpr' => $gpr, 'devcost' => $devcost];
    }


    public function getBranch($brcode)
    {
        $branch_detail = LBBranch::select('brloc', 'braddress')
            ->where('brcode', $brcode)
            ->first();

        $branch_name = trim($branch_detail->brloc);
        $branch_address = trim($branch_detail->braddress);

        $branch_name = str_replace("Ñ", "N", $branch_name);
        $branch_address = str_replace("Ñ", "N", $branch_address);

        return ['branch_name' => $branch_name, 'branch_address' => $branch_address];
    }
}
