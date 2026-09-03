<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\TrialBalance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\CRJHead;
use App\Models\Finance\CRJLot;
use App\Models\Finance\CRJSundries;
use App\Models\Finance\DVHead;
use App\Models\Finance\Fin_tbl_crjhead;
use App\Models\Finance\fin_tbl_crjlot_detail;
use App\Models\Finance\Fin_tbl_sjhead;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SJHead;
use App\Models\Finance\tfin_advances;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Libraries\Finance\TFINGLTrans;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Treasury\DVCheckData;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

use function PHPUnit\Framework\isNull;

class TrialBalanceCtrl extends Controller
{

    public function mergeAllArray(...$arrays)
    {
        $merged = [];

        foreach ($arrays as $array) {
            foreach ($array as $item) {
                if (!isset($merged[$item["acctcode"]])) {
                    // If acctcode doesn't exist, add to array
                    $merged[$item["acctcode"]] = $item;
                } else {
                    // If acctcode exists, merge properties to existing
                    $merged[$item["acctcode"]] = array_merge($merged[$item["acctcode"]], $item);
                }
            }
        }

        $merge_array = array_values($merged);

        usort($merge_array, function ($a, $b) {
            return $a["acctcode"] <=> $b["acctcode"];
        });

        $exclude = ['acctcode', 'acctname'];
        $mapped_array = collect($merge_array)->map(function ($item) use ($exclude) {
            foreach ($item as $key => $value) {
                if (!in_array($key, $exclude, true) && is_numeric($value)) {
                    $item[$key] = round((float) $value, 2);
                }
            }

            return $item;
        });

        return $this->checkArray($mapped_array);
    }

    // -- Will check if the extracted data has total of zero amount, then disregard
    private function checkArray(object $arr)
    {
        $newarr = array();
        $exclude = ['acctcode', 'acctname'];

        foreach ($arr as $obj) {
            $count = 0;
            foreach ($obj as $key => $value) {
                if (!in_array($key, $exclude, true) && is_numeric($value)) {
                    $count += $value;
                }
            }

            if ($count != 0) array_push($newarr, $obj);
        }
        return $newarr;
    }

    public function compareArrays($arr, $credit, $debit)
    {
        return array_values(array_reduce($arr, function ($carry, $item) use ($debit, $credit) {
            if (isset($carry[$item['acctcode']])) {
                $carry[$item['acctcode']][$debit] += round($item[$debit], 2);
                $carry[$item['acctcode']][$credit] += round($item[$credit], 2);
            } else {
                $carry[$item['acctcode']] = $item;
            }
            return $carry;
        }, []));
    }

    public function sortArray($array, $key)
    {
        usort($array, function ($a, $b) use ($key) {
            return $a[$key] <=>  $b[$key];
        });
    }

    private function defaultData()
    {
        return [
            "acctcode" => "",
            "acctname" => "",
            "coa_debit" => 0,
            "coa_credit" => 0
        ];
    }

    public function updateAreaId($brcode, $date1, $date2)
    {
        //-- Update areaid if empty
        $crj = CRJHead::selectRaw('DISTINCT(fin_tbl_crjhead.contractnumber) as contno, RTRIM(fin_tbl_crjhead.brcode) as brcode, RTRIM(fin_tbl_crjlot_detail.areaid) as areaid, RTRIM(fin_tbl_crjhead.ornumber) as ornumber')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.contractnumber', '=', 'fin_tbl_crjlot_detail.contractnumber')

            ->where('fin_tbl_crjhead.brcode', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->where('fin_tbl_crjhead.contractnumber',  "!=", "")
            ->where('fin_tbl_crjlot_detail.areaid',  "!=", "")
            ->where(function ($query) {
                $query->whereNull('fin_tbl_crjhead.areaid')
                    ->orWhere('fin_tbl_crjhead.areaid', '');
            })
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->get();

        if (count($crj) > 0) {
            foreach ($crj as $obj) {
                CRJHead::where([
                    ["brcode", "=", $obj->brcode],
                    ["contractnumber", "=", $obj->contno],
                    ["ornumber", "=", $obj->ornumber],
                ])->update([
                    "areaid" => $obj->areaid
                ]);
            }
        }
    }

    public function isPosted($brcode, $datefrom, $lastdate)
    {
        //-- Previous month's transaction must be posted
        $last_ledger = TFINGeneralLedger::where("brcode", $brcode)->whereDate("cutoffdate", $lastdate)->first();
        if ($last_ledger) {
            return true;
        } else {
            $curr_ledger = TFINGeneralLedger::where("brcode", $brcode)->whereDate("cutoffdate", "<", $datefrom)->first();
            if ($curr_ledger) {
                return true;
            } else {
                return false;
            }
        }
    }

    public function createJvBody($brcode, $jvno, $acctcode, $acctname, $debit, $credit, $jv_body, $for)
    {
        $array = [];
        tJvDvBody::create([
            "brcode" => $brcode,
            "jvnumber" => $jvno,
            "acctcode" => $acctcode,
            "acctname" => $acctname,
            "debit" => $debit,
            "credit" => $credit,
        ]);

        if (count($jv_body) > 0) {
            $chck = true;
            foreach ($jv_body as $body) {
                if (trim($body["prefix"]) == $acctcode) {
                    if ($for == 1) {
                        $body['debit'] = round($body["debit"], 2) + $debit;
                    } else {
                        $body['credit'] = round($body["credit"], 2) + $credit;
                    }
                    $chck = false;
                    break;
                }
            }
            if ($chck) {
                $array[] = array("prefix" => $acctcode, "debit" => $debit, "credit" => $credit);
            }
        }

        return $array;
    }

    public function addNewCoa($newcoa, $acctcode, $acctname)
    {
        $helper = new UtilitiesCtrl;
        $found = $helper->hasValue($newcoa, "acctcode", $acctcode);

        if (!$found) {
            return ["acctcode" => $acctcode, "acctname" => $acctname, "crj_debit" => 0, "crj_credit" => 0];
        }
        return [];
    }

    public function getIncluded1($newcoa)
    {
        $found1 = $this->addNewCoa($newcoa, "100 200-01", "CONTRACTS RECEIVABLE LOT");
        $found2 = $this->addNewCoa($newcoa, "400 200-01", "INTEREST INCOME - LOT");
        $found3 = $this->addNewCoa($newcoa, "200 500-01", "EVAT - OUTPUT TAX");
        $found4 = $this->addNewCoa($newcoa, "100 200-07", "CONTRACTS RECEIVABLE EPI CRYPT");
        $found5 = $this->addNewCoa($newcoa, "400 200-02", "INTEREST INCOME - CRYPT");

        return [$found1, $found2, $found3, $found4, $found5];
    }

    public function getIncluded2($newcoa)
    {
        $found1 = $this->addNewCoa($newcoa, "100 100-02-01", "CSBI SA/CA# 001-11-000010-9");
        $found2 = $this->addNewCoa($newcoa, "100 100-02-24", "CSBI SA#001-20-000070-1");
        $found3 = $this->addNewCoa($newcoa, "100 200-01", "CONTRACTS RECEIVABLE LOT");
        $found4 = $this->addNewCoa($newcoa, "100 200-04", "CONTRACTS RECEIVABLE CRYPT");
        $found5 = $this->addNewCoa($newcoa, "100 200-07", "CONTRACTS RECEIVABLE EPI CRYPT");
        $found6 = $this->addNewCoa($newcoa, "100 500-10", "PREPAID INSURANCE - JUAN`S LIFE");
        $found7 = $this->addNewCoa($newcoa, "100 100-02-37", "CSBI SA#401-20-000043-9");
        $found8 = $this->addNewCoa($newcoa, "200 500-01", "EVAT - OUTPUT TAX");
        $found9 = $this->addNewCoa($newcoa, "400 200-01", "INTEREST INCOME - LOT");
        $found10 = $this->addNewCoa($newcoa, "400 200-02", "INTEREST INCOME - CRYPT");
        $found11 = $this->addNewCoa($newcoa, "400 300-01", "INTERMENT INCOME - ADULT");
        $found12 = $this->addNewCoa($newcoa, "400 400-03", "MISCELLANEOUS INCOME - DOCUMENTATION FEE");
        $found13 = $this->addNewCoa($newcoa, "400 400-08", "MISCELLANEOUS INCOME - INTERMENT");
        $found14 = $this->addNewCoa($newcoa, "400 400-14", "MISCELLANEOUS INCOME - INCOME FROM ULTRIMA");

        return [$found1, $found2, $found3, $found4, $found5, $found6, $found7, $found8, $found9, $found10, $found11, $found12, $found13, $found14];
    }

    public function computeTotal($array, $body, $jvno, $brcode)
    {
        $totalpl_dr = $totalpl_cr = $total_dr = $total_cr = 0;
        foreach ($array as $arr) {
            $debit = round($arr['debit'], 2);
            $credit = round($arr['credit'], 2);
            $prefix = intval(explode(" ", $arr['acctcode'])[0]);

            $totalpl_dr += $debit;
            $totalpl_cr += $credit;
            $total_dr += $debit;
            $total_cr += $credit;

            if (count($body) > 0) {
                $chck = true;
                foreach ($body as $list) {
                    if ($list["prefix"] == $prefix) {
                        $chck = false;
                        break;
                    }
                }

                if ($chck) {
                    $jv_body[] = array(...$arr);
                }
            } else {
                $jv_body[] = array(...$arr);
            }

            tJvDvBodyDetail::create([
                "brcode" => $brcode,
                "jvnumber" => $jvno,
                "acctcode" => $arr['acctcode'],
                "acctname" => $arr['acctname'],
                "taxplayer" => '',
                "tin" => '',
                "gross" => 0,
                "debit" => $debit,
                "credit" => $credit,
            ]);
        }

        return ["totalpl_dr" => $totalpl_dr, "totalpl_cr" => $totalpl_cr, "total_dr" => $total_dr, "total_cr" => $total_cr, "jv_body" => $jv_body];
    }

    public function getInEx($brcode, $date1, $date2)
    {
        $exclude = areaGPR::where('bookcode', '<>', $brcode)->distinct()->pluck('areaid')->toArray();
        $insubquery = areaGPR::where('bookcode', '=', $brcode)->distinct()->pluck('areaid')->toArray();

        $include = CRJSundries::select("fin_tbl_crjsundries.acctcode", "lbCoA.acctname")
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->join("lbCoA", "lbCoA.acctcode", "=", "fin_tbl_crjsundries.acctcode")
            ->whereIn('fin_tbl_crjhead.areaid', $insubquery)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->distinct("fin_tbl_crjsundries.acctcode")
            ->orderBy("acctcode")
            ->get();

        return ["exclude" => $exclude, "inlcude" => $include];
    }

    public function checkAreaId($areaid, $exclude, $uid, $include)
    {
        $deny = false;

        // For exclude
        if (count($exclude) == 1) {
            if ($areaid == '') {
                $chk = fin_tbl_crjlot_detail::where('headuid', '=', $uid)
                    ->whereIN("areaid", $exclude)
                    ->count();
                if ($chk > 0) {
                    foreach ($exclude as $ex) {
                        $areaid1 = strtoupper(trim($ex));
                        if ($areaid == $areaid1) {
                            $deny = true;
                            break;
                        }
                    }
                }
            }
            foreach ($exclude as $ex) {
                $areaid1 = strtoupper(trim($ex));
                if ($areaid == $areaid1) {
                    $deny = true;
                    break;
                }
            }
        }

        // For sjhead
        if (count($include) == 2) {
            foreach ($include as $rsin) {
                $areaid1 = trim($rsin["areaid"]);
                if ($areaid == $areaid1) {
                    $deny = true;
                    break;
                }
            }
        }


        if ($deny) {
            return 1;
        }

        return 0;
    }

    public function getCrjTB2(string $brcode, string $date1, string $date2)
    {
        $crj = [];
        $totaldebit = $totalcredit = 0;

        ["exclude" => $exclude, "inlcude" => $include] = $this->getInEx($brcode, $date1, $date2);

        if (count($include) > 0) {
            foreach ($include as $obj) {
                $acctcode = $obj->acctcode;
                $acctname = is_null($obj->acctname) ? "" : trim(str_replace("Ñ", "N", $obj->acctname));
                $acctname = str_replace("'", "`", $acctname);

                $newcoa = $this->addNewCoa($crj, $acctcode, $acctname);
                if (count($newcoa) > 0) {
                    array_push($crj, ["acctcode" => $acctcode, "acctname" => $acctname, "crj_debit" => 0, "crj_credit" => 0]);
                }
            }
        }

        $coa = CRJSundries::select("fin_tbl_crjsundries.acctcode", "lbCoA.acctname")
            ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
            ->join("lbCoA", "lbCoA.acctcode", "=", "fin_tbl_crjsundries.acctcode")
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjsundries.acctcode')
            ->distinct("fin_tbl_crjsundries.acctcode")
            ->get();

        if (count($coa) > 0) {
            foreach ($coa as $obj) {
                $acctcode = $obj->acctcode;
                $acctname = is_null($obj->acctname) ? "" : trim(str_replace("Ñ", "N", $obj->acctname));
                $acctname = str_replace("'", "`", $acctname);

                $newcoa = $this->addNewCoa($crj, $acctcode, $acctname);
                if (count($newcoa) > 0) {
                    array_push($crj, ["acctcode" => $acctcode, "acctname" => $acctname, "crj_debit" => 0, "crj_credit" => 0]);
                }
            }
        }

        $addcoa = $this->getIncluded2($crj);
        if (count($addcoa) > 0) {
            foreach ($addcoa as $rowcoa) {
                if (count($rowcoa) > 0) {
                    array_push($crj, $rowcoa);
                }
            }
        }

        sort($crj);

        //-- From same branch CRJ
        $rs1 = CRJHead::select('uid', 'areaid', 'contractnumber')
            ->where('brcode', '=', $brcode)
            ->where('orstatus', '<>', 'CANCELLED')
            ->whereBetween('ordate', [$date1, $date2])
            ->get();

        foreach ($rs1 as $row) {
            $uid = $row->uid;
            $areaid = strtoupper(trim($row->areaid));
            $contractnumber = strtoupper(trim($row->contractnumber));

            // -- Check if contract is epi
            $cntype = SJHead::select('epi')
                ->where('brcode', '=', $brcode)
                ->where('contno', '=', $contractnumber)
                ->first();

            $epi = $cntype->epi ?? 0;

            $chck = $this->checkAreaId($areaid, $exclude, $uid, []);
            if ($chck == 1) continue;

            // -- principal, interest & vat (lot)
            $rssum = crjlot::selectRaw('SUM(principal) as crl, SUM(interest-vat) as iil,  SUM(vat) as eot')
                ->where('headuid', '=', $uid)
                ->where('paytype', '<>', 'reserve')
                ->first();

            $check_lot = DB::connection($brcode)->table("tLots")->join("tfinance.dbo.fin_tbl_crjlot_detail", "fin_tbl_crjlot_detail.areaid", "=", "tLots.areaid")
                ->where('tLots.LotType', '=', 'crypt')
                ->first();

            $crl1 = $crl2 = $iil1 = $iil2 = 0;

            if ($check_lot) {
                $crl2 = round(floatval($rssum->crl), 2);
                $iil2 = round(floatval($rssum->iil), 2);
            } else {
                $crl1 = round(floatval($rssum->crl), 2);
                $iil1 = round(floatval($rssum->iil), 2);
            }

            $eot = round(floatval($rssum->eot), 2);

            if ($crl1 != 0 || $crl2 != 0 || $iil1 != 0 || $iil2 != 0 || $eot != 0) {
                array_walk($crj, function (&$rowcoa) use ($epi, $crl1, $crl2, $iil1, $iil2, $eot) {
                    if (trim($rowcoa["acctcode"]) == "100 200-01" && $epi == 0) {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl1;
                    }
                    if (trim($rowcoa["acctcode"]) == "100 200-04" && $epi == 0) {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl2;
                    } else if (trim($rowcoa["acctcode"]) == "100 200-07" && $epi == 1) {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl2;
                    }
                    if (trim($rowcoa["acctcode"]) == "400 200-01") {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil1;
                    }
                    if (trim($rowcoa["acctcode"]) == "400 200-02") {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil2;
                    }
                    if (trim($rowcoa["acctcode"]) == "200 500-01") {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $eot;
                    }
                });
            }
            $totalvat = 0;

            $rs2 = CRJSundries::select('acctcode', 'debit', DB::raw('(credit - vat) as ncredit'), 'vat')
                ->where('headuid', '=', $uid)
                ->get();

            if (count($rs2) > 0) {
                foreach ($rs2 as $rs2row) {
                    $acctcode = trim($rs2row->acctcode);
                    $debit = round(floatval($rs2row->debit), 2);
                    $credit = round(floatval($rs2row->ncredit), 2);
                    $vat = round(floatval($rs2row->vat), 2);
                    $totaldebit += $debit;
                    $totalcredit += $credit + $vat;
                    $totalvat += $vat;
                    foreach ($crj as &$rowcoa) {
                        if (trim($rowcoa["acctcode"]) == $acctcode) {
                            $rowcoa["crj_debit"] = round(floatval($rowcoa["crj_debit"]), 2) + $debit;
                            $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $credit;
                            break;
                        }
                    }
                }
            }
            foreach ($crj as &$rowcoa) {
                if (trim($rowcoa["acctcode"]) == "200 500-01") {
                    $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $totalvat;
                    break;
                }
            }
        }

        // -- Expansion
        $crjhead = CRJHead::selectRaw("uid, ornumber, contractnumber, areaid")
            ->whereNot("orstatus", "CANCELLED")
            ->whereBetween("ordate", [$date1, $date2])
            ->whereIn('areaid', function ($subQuery) use ($brcode) {
                $subQuery->select('areaid')
                    ->from('fin_tbl_areagpr')
                    ->where('bookcode', '=', $brcode)
                    ->whereNot('brcode', $brcode);
            })
            ->get();

        if (count($crjhead) <= 0) return $crj;

        foreach ($crjhead as $row) {
            $uid = $row->uid;
            $areaid = strtoupper(trim($row->areaid));
            $contractnumber = strtoupper(trim($row->contractnumber));

            // -- Check if contract is epi
            $cntype = SJHead::select('epi')
                ->where('brcode', '<>', $brcode)
                ->where('contno', '=', $contractnumber)
                ->orderByDesc("uid")
                ->first();

            $epi = $cntype->epi ?? 0;

            $chck = areaGPR::where("bookcode", $brcode)->where("areaid", $areaid)->first();
            if (!$chck || empty($chck) || $chck == null) continue;

            $rssum = crjlot::selectRaw('SUM(principal) as crl, SUM(interest-vat) as iil,  SUM(vat) as eot')
                ->where('headuid', '=', $uid)
                ->where('paytype', '<>', 'reserve')
                ->first();

            $crl = round(floatval($rssum->crl), 2);
            $iil = round(floatval($rssum->iil), 2);
            $eot = round(floatval($rssum->eot), 2);
            $totalcredit += $crl + $iil + $eot;
            if ($crl != 0 || $iil != 0 || $eot != 0) {
                array_walk($crj, function (&$rowcoa) use ($epi, $crl, $iil, $eot) {
                    if (trim($rowcoa["acctcode"]) == "100 200-01" && $epi == 0) {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                    }
                    if (trim($rowcoa["acctcode"]) == "100 200-07" && $epi == 1) {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                    }
                    if (trim($rowcoa["acctcode"]) == "400 200-01") {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil;
                    }
                    if (trim($rowcoa["acctcode"]) == "200 500-01") {
                        $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $eot;
                    }
                });
            }
            $totalvat = 0;

            $rs2 = CRJSundries::select('acctcode', 'debit', DB::raw('(credit - vat) as ncredit'), 'vat')
                ->where('headuid', '=', $uid)
                ->get();

            if (count($rs2) > 0) {
                foreach ($rs2 as $rs2row) {
                    $acctcode = trim($rs2row->acctcode);
                    $debit = round(floatval($rs2row->debit), 2);
                    $credit = round(floatval($rs2row->ncredit), 2);
                    $vat = round(floatval($rs2row->vat), 2);
                    $totaldebit += $debit;
                    $totalcredit += $credit + $vat;
                    $totalvat += $vat;
                    foreach ($crj as &$rowcoa) {
                        if (trim($rowcoa["acctcode"]) == $acctcode) {
                            $rowcoa["crj_debit"] = round(floatval($rowcoa["crj_debit"]), 2) + $debit;
                            $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $credit;
                            break;
                        }
                    }
                }
            }
            foreach ($crj as &$rowcoa) {
                if (trim($rowcoa["acctcode"]) == "200 500-01") {
                    $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $totalvat;
                    break;
                }
            }
        }

        return $crj;
    }

    public function createJvDv($array, $brcode, $jvno, $total_dr, $total_cr, $bookdate, $year)
    {
        ["preparedby" => $prepby, "checkedby" => $chckby, "approvedby" => $appby] = $this->getPrevSignatory($brcode);
        foreach ($array as $body) {
            $acctcodes = "'" . $body['acctcode'] . " 000','" . $body['acctcode'] . " 100'";
            $chck = LBCoa::select("acctcode", "acctname")->whereIn("acctcode", [$acctcodes])->orderBy("acctcode")->first();
            $acctcode = $chck ? trim($chck->acctcode) : trim($body["prefix"]);
            $acctname = $chck ? str_replace("'", "`", trim($chck->acctname)) : "";
            $debit = round($body["debit"], 2);
            $credit = round($body["credit"], 2);

            if ($debit > $credit) {
                $debit -= $credit;
                $credit = 0;
            } else if ($debit < $credit) {
                $credit -= $debit;
                $debit = 0;
            }

            tJvDvBody::create([
                "brcode" => $brcode,
                "jvnumber" => $jvno,
                "acctcode" => $acctcode,
                "acctname" => $acctname,
                "debit" => $debit,
                "credit" => $credit,
            ]);
        }

        if ($total_dr > $total_cr) {
            $total_dr -= $total_cr;
            $total_cr = 0;
        } else if ($total_cr > $total_dr) {
            $total_cr -= $total_dr;
            $total_dr = 0;
        }

        tJvDvBodyDetail::create([
            "brcode" => $brcode,
            "jvnumber" => $jvno,
            "acctcode" => '400 500',
            "acctname" => 'PROFIT AND LOSS SUMMARY',
            "taxplayer" => '',
            "tin" => '',
            "gross" => 0,
            "debit" => $total_dr,
            "credit" => $total_cr,
        ]);

        tJvDvBody::create([
            "brcode" => $brcode,
            "jvnumber" => $jvno,
            "acctcode" => '400 500',
            "acctname" => 'PROFIT AND LOSS SUMMARY',
            "debit" => $total_dr,
            "credit" => $total_cr,
        ]);

        tJvDvHead::create([
            "brcode" => $brcode,
            "jvnumber" => $jvno,
            "bookdate" => $bookdate,
            "jvdate" => Carbon::now()->format("m/d/Y"),
            "particulars" => "To close all the income earned for the year $year to profit and loss summary",
            "dvnumber" => '',
            "dmnumber" => 0,
            "dvamount" => 0,
            "cancelled" => 0,
            "posted" => 0,
            "bank" => '',
            "acctno" => '',
            "checkno" => '',
            "preparedby" => $prepby,
            "checkedby" => $chckby,
            "approvedby" => $appby,
            "encoded" => $prepby . " [" . date("mdYHi") . "]",
            "edited" => $prepby . " [" . date("mdYHi") . "]",
            "dvbrcode" => '',
            "transtype" => '',
            "canceldv" => ''
        ]);
    }

    public function createGlTrans($end_debit, $end_credit, $for, $debit, $credit, $trans, $brcode, $date1, $date2, $acctcode)
    {
        $beg_debit = $end_debit;
        $beg_credit = $end_credit;
        $end_debit -= $debit;
        $end_credit -= $credit;

        TFINGLTrans::create([
            "brcode" => $brcode,
            "acctcode" => $acctcode,
            "refno" => $for,
            "refdate" => $date1,
            "particulars" => "From $for $date1 to $date2",
            "debit" => $debit,
            "credit" => $credit,
            "balance" => 0,
            "cutoffdate" => $date1,
            "remarks" => '',
            "posted" => $trans,
            "bbdr" => $beg_debit,
            "bbcr" => $beg_credit,
            "ebdr" => $end_debit,
            "ebcr" => $end_credit
        ]);

        return ["end_debit" => $end_debit, "end_credit" => $end_credit];
    }

    public function checkPosted($brcode, $datefrom, $dateto, $year)
    {
        $posted = null;
        $dv = DVHead::where("brcode", $brcode)->where("posted", 0)->where("cancelled", 0)->whereBetween("dvdate", [$datefrom, $dateto])->first();
        if ($dv) {
            return ["message" => "There are unposted disbursement vouchers.", "status" => 400];
        }
        $jv = tJvDvHead::where("brcode", $brcode)->where("posted", 0)->where("cancelled", 0)->whereBetween("bookdate", [$datefrom, $dateto])->first();
        if ($jv) {
            return ["message" => "There are unposted journal vouchers.", "status" => 400];
        }

        if ($year <= 2017) {
            $crj = CRJHead::where("brcode", $brcode)->where("posted", 0)->whereDate("datefrom", $datefrom)->whereDate("dateto", $dateto)->first();
            $sj = SJHead::where("brcode", $brcode)->where("posted", 0)->whereDate("datefrom", $datefrom)->whereDate("dateto", $dateto)->first();
            $posted = TFINGLTrans::where("brcode", $brcode)->whereBetween("cutoffdate", [$datefrom, $dateto])->first();
        } else {
            $crj = Fin_tbl_crjhead::where("brcode", $brcode)->where("posted", 0)->whereBetween("ordate", [$datefrom, $dateto])->first();
            $sj = Fin_tbl_sjhead::where("brcode", $brcode)->where("posted", 0)->whereBetween("contdate", [$datefrom, $dateto])->first();
        }

        if ($crj) {
            return ["message" => "Cash receipts journal is not posted as of yet.", "status" => 400];
        }
        if ($sj) {
            return ["message" => "Sales journal is not posted as of yet.", "status" => 400];
        }

        if ($posted) {
            return ["message" => "Already posted!", "status" => 400];
        } else {
            return ["message" => "continue", "status" => 200];
        }
    }

    public function getPrevSignatory($brcode)
    {
        $jv = tJvDvHead::where("brcode", $brcode)->orderByDesc("jvdate")->first();
        $prepby = "";
        $chckby = "";
        $appby = "";

        if ($jv) {
            $prepby = isNull($jv->preparedby) ? "" : trim($jv->preparedby);
            $chckby = isNull($jv->checkedby) ? "" : trim($jv->checkedby);
            $appby = isNull($jv->approvedby) ? "" : trim($jv->approvedby);
        }

        $prepby = str_replace("/", "|", $prepby);
        $chckby = str_replace("/", "|", $chckby);
        $appby = str_replace("/", "|", $appby);

        return ["preparedby" => $prepby, "checkedby" => $chckby, "approvedby" => $appby];
    }

    public function removePrepostedRecord($brcode, $datefrom, $year)
    {
        //-- removing pre-posted record
        $prepost = TFINGLTrans::select("posted")->where("brcode", $brcode)->whereDate("cutoffdate", $datefrom)->where("posted", 1);

        if (!$prepost->first()) {
            $prepost->delete();
            $prepost_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";

            tJvDvHead::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();
            tJvDvBody::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();
            tJvDvBodyDetail::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();
        }
    }

    public function postTB(Request $request)
    {
        set_time_limit(0);

        try {
            $message = "";
            $brcode = trim($request->brcode);
            $eoy = trim($request->eoy);
            $dates = new DateHelperCtrl();

            ["date_from" => $date1, "date_to" => $date2, "curr_month" => $month, "curr_year" => $year, "bookdate" => $bookdate, "nextmonth" => $nextmonth, "nextmonth1" => $nextmonth1] = $dates->getDates($request->datefrom, $request->dateto);

            DB::beginTransaction();
            if ($request->trans == 1) {
                // check data if posted
                ["message" => $message, "status" => $status] = $this->checkPosted($brcode, $date1, $date2, $year);
                if ($status === 400) {
                    return response()->json(["message" => $message], 400);
                }
            }

            if ($month == 12 && $eoy == "no") {
                $jvno_rev = $year . "-12-201";
                $jvno_exp = $year . "-12-202";
                $jvno_re = $year . "-12-203";
                $jvno_cum = $year . "-12-204";
                $exclude_jv = "'1901-01-01'";
                $prepost_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";

                if ($year == 2017) {
                    $exclude_jv = $brcode == "010" ? "'" . $year . "-12-58', '" . $year . "-12-59', '" . $year . "-12-60'" : "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
                } else {
                    $exclude_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
                }

                ["preparedby" => $prepby, "checkedby" => $chckby, "approvedby" => $appby] = $this->getPrevSignatory($brcode);

                // DELETE FIRST
                tJvDvHead::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();
                tJvDvBody::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();
                tJvDvBodyDetail::where("brcode", $brcode)->whereIn("jvnumber", $prepost_jv)->delete();

                $revenue = $expense = $jv_body = [];

                foreach ($request->data as $list) {
                    // Get Account Name
                    $coa = LBCoa::select("acctname")->where("acctcode", $list['acctcode'])->first();
                    $acctname = $coa ? str_replace("'", "`", trim($coa->acctname)) : '';
                    $acctname = trim(str_replace("Ñ", "N", $acctname));

                    $end_debit  = round(floatval($list["end_debit"]), 2);
                    $end_credit  = round(floatval($list["end_credit"]), 2);
                    $prefix = intval(explode(" ", $list['acctcode'])[0]);

                    if ($end_debit + $end_credit != 0) {
                        if ($prefix >= 400 && $prefix <= 499) { //-- Revenue
                            $revenue[] = array("prefix" => $prefix, "acctcode" => trim($list['acctcode']), "acctname" => trim($acctname), "debit" => $end_debit, "credit" => $end_credit);
                        }
                        if ($prefix >= 500 && $prefix <= 1500) { //-- Expense
                            $expense[] = array("prefix" => $prefix, "acctcode" => trim($list['acctcode']), "acctname" => trim($acctname), "debit" => $end_debit, "credit" => $end_credit);
                        }
                    }
                }

                $this->sortArray($revenue, 'acctcode');
                $this->sortArray($expense, 'acctcode');

                // -- Revenue
                $totalpl_dr = $total_dr = $total_cr = $totalpl_cr = 0;
                ["totalpl_dr" => $totalpl_dr, "totalpl_cr" => $totalpl_cr, "total_dr" => $total_dr, "total_cr" => $total_cr, "jv_body" => $jv_body] = $this->computeTotal($revenue, $jv_body, $jvno_rev, $brcode);
                if ($total_dr + $total_cr != 0) {
                    $this->createJvDv($jv_body, $brcode, $jvno_rev, $total_dr, $total_cr, $bookdate, $year);
                }

                // -- Expense
                $jv_body = [];
                $total_dr = $total_cr = 0;
                ["totalpl_dr" => $add_dr, "totalpl_cr" => $add_cr, "total_dr" => $total_dr, "total_cr" => $total_cr, "jv_body" => $jv_body] = $this->computeTotal($expense, $jv_body, $jvno_exp, $brcode);
                $totalpl_dr += $add_dr;
                $totalpl_cr += $add_cr;
                if ($total_dr + $total_cr != 0) {
                    $this->createJvDv($jv_body, $brcode, $jvno_exp, $total_dr, $total_cr, $bookdate, $year);
                }

                //-- Retained earnings
                if ($totalpl_dr != 0 || $totalpl_cr != 0) {
                    if ($totalpl_cr > $totalpl_dr) {
                        $totalpl_cr -= $totalpl_dr;
                        $totalpl_dr = 0;
                    } else if ($totalpl_dr > $totalpl_cr) {
                        $totalpl_dr -= $totalpl_cr;
                        $totalpl_cr = 0;
                    } else {
                        $totalpl_dr = 0;
                        $totalpl_cr = 0;
                    }

                    tJvDvBody::create([
                        "brcode" => $brcode,
                        "jvnumber" => $jvno_re,
                        "acctcode" => '400 500',
                        "acctname" => 'PROFIT AND LOSS SUMMARY',
                        "debit" => $totalpl_dr,
                        "credit" => $totalpl_cr,
                    ]);

                    tJvDvBody::create([
                        "brcode" => $brcode,
                        "jvnumber" => $jvno_re,
                        "acctcode" => '300 700',
                        "acctname" => 'CUMULATIVE EARNINGS',
                        "debit" => $totalpl_dr,
                        "credit" => $totalpl_cr,
                    ]);

                    tJvDvHead::create([
                        "brcode" => $brcode,
                        "jvnumber" => $jvno_re,
                        "bookdate" => $bookdate,
                        "jvdate" => Carbon::now()->format("m/d/Y"),
                        "particulars" => "To close all the income earned for the year $year to retained earnings.",
                        "dvnumber" => '',
                        "dmnumber" => 0,
                        "dvamount" => 0,
                        "cancelled" => 0,
                        "posted" => 0,
                        "bank" => '',
                        "acctno" => '',
                        "checkno" => '',
                        "preparedby" => $prepby,
                        "checkedby" => $chckby,
                        "approvedby" => $appby,
                        "encoded" => $prepby . " [" . date("mdYHi") . "]",
                        "edited" => $prepby . " [" . date("mdYHi") . "]",
                        "dvbrcode" => '',
                        "transtype" => '',
                        "canceldv" => ''
                    ]);
                }

                //-- Cumulative
                if ($brcode == "002" || $brcode == "004" || $brcode == "018" || $brcode == "019") {
                    if ($totalpl_dr != 0 || $totalpl_cr != 0) {
                        if ($totalpl_cr > $totalpl_dr) {
                            $totalpl_cr -= $totalpl_dr;
                            $totalpl_dr = 0;
                        } else if ($totalpl_dr > $totalpl_cr) {
                            $totalpl_dr -= $totalpl_cr;
                            $totalpl_cr = 0;
                        } else {
                            $totalpl_dr = 0;
                            $totalpl_cr = 0;
                        }

                        if ($brcode == "002") {
                            if ($totalpl_dr > 0) {
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '100 900-01', 'ADVANCES TO EGMPC MAIN', $totalpl_dr, 0, $jv_body, 1);
                                array_merge($jv_body, $add_array);
                            } else if ($totalpl_cr > 0) {
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '200 1000-01', 'ADVANCES TO EGMPC BAESA', 0, $totalpl_cr, $jv_body, 0);
                                ["array" => $add_array1] = $this->createJvBody($brcode, $jvno_cum, '300 700', 'CUMULATIVE EARNINGS', 0, $totalpl_cr, $jv_body, 0);
                                array_merge($jv_body, $add_array, $add_array1);
                            }

                            tJvDvHead::create([
                                "brcode" => $brcode,
                                "jvnumber" => $jvno_cum,
                                "bookdate" => $bookdate,
                                "jvdate" => Carbon::now()->format("m/d/Y"),
                                "particulars" => "To transfer cumulative earnings to baesa for the $year.",
                                "dvnumber" => '',
                                "dmnumber" => 0,
                                "dvamount" => 0,
                                "cancelled" => 0,
                                "posted" => 0,
                                "bank" => '',
                                "acctno" => '',
                                "checkno" => '',
                                "preparedby" => $prepby,
                                "checkedby" => $chckby,
                                "approvedby" => $appby,
                                "encoded" => $prepby . " [" . date("mdYHi") . "]",
                                "edited" => $prepby . " [" . date("mdYHi") . "]",
                                "dvbrcode" => '',
                                "transtype" => '',
                                "canceldv" => ''
                            ]);
                        }

                        if ($brcode == "018" || $brcode == "019") {
                            if ($totalpl_dr > 0) {
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '100 900-04', 'ADVANCES TO EGMPC BATANGAS', $totalpl_dr, 0, $jv_body, 1);
                                array_merge($jv_body, $add_array);
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '300 700', 'CUMULATIVE EARNINGS', $totalpl_dr, 0, $jv_body, 1);
                                array_merge($jv_body, $add_array);
                            } else if ($totalpl_cr > 0) {
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '100 900-04', 'ADVANCES FROM BATANGAS', 0, $totalpl_cr, $jv_body, 1);
                                array_merge($jv_body, $add_array);
                                ["array" => $add_array] = $this->createJvBody($brcode, $jvno_cum, '300 700', 'CUMULATIVE EARNINGS', 0, $totalpl_cr, $jv_body, 1);
                                array_merge($jv_body, $add_array);
                            }

                            tJvDvHead::create([
                                "brcode" => $brcode,
                                "jvnumber" => $jvno_cum,
                                "bookdate" => $bookdate,
                                "jvdate" => Carbon::now()->format("m/d/Y"),
                                "particulars" => "To transfer cumulative earnings to batangas for the $year.",
                                "dvnumber" => '',
                                "dmnumber" => 0,
                                "dvamount" => 0,
                                "cancelled" => 0,
                                "posted" => 0,
                                "bank" => '',
                                "acctno" => '',
                                "checkno" => '',
                                "preparedby" => $prepby,
                                "checkedby" => $chckby,
                                "approvedby" => $appby,
                                "encoded" => $prepby . " [" . date("mdYHi") . "]",
                                "edited" => $prepby . " [" . date("mdYHi") . "]",
                                "dvbrcode" => '',
                                "transtype" => '',
                                "canceldv" => ''
                            ]);
                        }
                    }
                }
                if ($request->trans > 0) {
                    $message .= "INFO: Please post data for this month after generation of closing JVs.\n\nPlease print the following JV Nos. $exclude_jv";
                }
            }

            TFINGLTrans::where("brcode", $brcode)->whereBetween("refdate", [$date1, $date2])->delete();
            TFINGeneralLedger::where("brcode", $brcode)->whereBetween("cutoffdate", [$nextmonth, $nextmonth1])->delete();
            tfin_advances::where("brcode", $brcode)->whereBetween("cutoffdate", [$date1, $date2])->delete();
            FinVpSched::where("brcode", $brcode)->whereBetween("cutoffdate", [$date1, $date2])->delete();

            TFINGeneralLedger::create(LBCoa::selectRaw("'$brcode' AS Expr1, acctcode, '' AS Expr2, 0 AS Expr3, 0 AS Expr4, '$nextmonth' AS Expr5, '' AS Expr6")->get());

            foreach ($request->data as $list) {
                $acctcode = trim($list["acctcode"]);
                $beg_debit = round(floatval($list['coa_debit']), 2);
                $beg_credit = round(floatval($list['coa_credit']), 2);
                $crb_debit = round(floatval($list['dv_debit']), 2);
                $crb_credit = round(floatval($list['dv_credit']), 2);
                $crj_debit = round(floatval($list['crj_debit']), 2);
                $crj_credit = round(floatval($list['crj_credit']), 2);
                $sj_debit = round(floatval($list['sj_debit']), 2);
                $sj_credit = round(floatval($list['sj_credit']), 2);
                $vrb_debit = round(floatval($list['vrb_debit']), 2);
                $vrb_credit = round(floatval($list['vrb_credit']), 2);
                $jv_debit = round(floatval($list['jv_debit']), 2);
                $jv_credit = round(floatval($list['jv_credit']), 2);
                $end_debit = round(floatval($list['end_debit']), 2);
                $end_credit = round(floatval($list['end_credit']), 2);

                $enddeb = $endcre = 0;

                if ($crj_debit != 0 || $crj_credit != 0) {
                    ["end_debit" => $enddeb, "end_credit" => $endcre] = $this->createGlTrans($beg_debit, $beg_credit, "CRJ", $crj_debit, $crj_credit, $request->trans, $brcode, $date1, $date2, $acctcode);
                }

                if ($crb_debit != 0 || $crb_credit != 0) {
                    ["end_debit" => $enddeb, "end_credit" => $endcre] = $this->createGlTrans($enddeb, $endcre, "CRB", $crb_debit, $crb_credit, $request->trans, $brcode, $date1, $date2, $acctcode);
                }

                if ($sj_debit != 0 || $sj_credit != 0) {
                    ["end_debit" => $enddeb, "end_credit" => $endcre] = $this->createGlTrans($enddeb, $endcre, "SJ", $sj_debit, $sj_credit, $request->trans, $brcode, $date1, $date2, $acctcode);
                }

                if ($vrb_debit != 0 || $vrb_credit != 0) {
                    ["end_debit" => $enddeb, "end_credit" => $endcre] = $this->createGlTrans($enddeb, $endcre, "VRB", $vrb_debit, $vrb_credit, $request->trans, $brcode, $date1, $date2, $acctcode);
                }

                if ($jv_debit != 0 || $jv_credit != 0) {
                    ["end_debit" => $enddeb, "end_credit" => $endcre] = $this->createGlTrans($enddeb, $endcre, "JV", $jv_debit, $jv_credit, $request->trans, $brcode, $date1, $date2, $acctcode);
                }

                $query = TFINGeneralLedger::where("brcode", $brcode)->where("acctcode", $acctcode)->where("cutoffdate", $nextmonth);

                if ($request->trans == 1) {
                    $query->update([
                        "debit" => $end_debit,
                        "credit" => $end_credit,
                        "remarks" => "POSTED"
                    ]);
                } else {
                    $query->update([
                        "debit" => $end_debit,
                        "credit" => $end_credit,
                        "remarks" => ""
                    ]);
                }
            }
            DB::commit();

            return response()->json(["message" => "Done\nINFO: Please post data for this month after generation of closing JVs.\n\nPlease print the following JV Nos. $exclude_jv"], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    public function printTrialBalance(Request $request)
    {
        $libraries = new LibrariesCtrl();
        $dates = new DateHelperCtrl();
        $form = cache()->get("tb_data");
        if (!$form || is_null($form) || empty($form)) return response()->json(["message" => "Data cache is not found! Please extract to generate new data!"], 400);
        $brcode = trim($request->brcode);
        ["date_from" => $date1, "date_to" => $date2] = $dates->getDates($request->datefrom, $request->dateto);
        $branch = $libraries->getBranchDetails($brcode);
        $header['branch_details'] = $branch->BusName;
        $header['title'] = "Trial Balance";
        $header['period_covered'] = 'Covered Period: ' . $date1 . ' - ' . $date2;
        $footer['draft'] = 'Run Date: ';
        $footer['print_name'] = "Trial Balance";
        $footer['covered_period'] = 'Covered Period: ' . $date1 . ' - ' . $date2;
        return Pdf::loadView('Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance.main-tb', ["data" => json_decode($form['data']), "header" => $header, "footer" => $footer])->setPaper("a4", "landscape")->stream("trialbalance.pdf");
    }

    private function getExcludedJV(Object $request)
    {
        $brcode = $request->brcode;
        $eoy = $request->eoy;
        ["curr_month" => $month, "curr_year" => $year] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);

        if ($month == 12 && $eoy == "no1") return "'" . $year . "-12-204'";
        else if ($month == 12 && $eoy == "no") {
            if ($year <= 2017) {
                if ($brcode == "010") return "'" . $year . "-12-58', '" . $year . "-12-59', '" . $year . "-12-60'";
                else return "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
            } else return "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
        } else return "'1901-01-01'";
    }

    private function getCOA(Object $request)
    {
        $coaarr = array();
        $brcode = $request->brcode;
        ["date_from" => $date1, "curr_month" => $month, "prev_year" => $prev_year] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);
        $coa = LBCoa::selectRaw("DISTINCT rtrim(lbcoa.acctcode) as acctcode, lbcoa.acctname as acctname, CAST(LEFT(lbcoa.acctcode, 4) as int) as acct, SUM(COALESCE(tfin_gl.debit, 0))  coa_debit, SUM(COALESCE(tfin_gl.credit, 0)) As coa_credit")
            ->leftJoin("tfin_gl", function ($query) use ($brcode, $date1) {
                $query->on("tfin_gl.acctcode", "=", "lbcoa.acctcode")
                    ->where("tfin_gl.brcode", $brcode)
                    ->where("tfin_gl.cutoffdate", $date1);
            })
            ->orderByRaw("rtrim(lbcoa.acctcode)")
            ->groupBy("lbcoa.acctcode", "lbcoa.acctname", DB::raw("CAST(LEFT(lbcoa.acctcode, 4) as int)"))
            ->havingRaw('SUM(COALESCE(tfin_gl.debit, 0)) <> 0 OR SUM(COALESCE(tfin_gl.credit, 0)) <> 0')
            ->get()
            ->toArray();

        foreach ($coa as $obj) {
            $default_data = array_merge($this->defaultData(), $obj);
            $data = [];

            if ($month != 1) $data = $default_data;
            else if ($obj["acct"] >= 400 || ($obj["acct"] >= 1000 && $obj["acct"] < 1200)) continue;
            else if (str_contains($obj["acctcode"], '100 900') || str_contains($obj["acctcode"], '200 1000') || str_contains($obj["acctcode"], '300 700')) $data = $this->getBegBal($default_data, $brcode, $prev_year);
            else $data = $default_data;

            $coaarr[] = $data;
        }

        return $coaarr;
    }

    private function getBegBal(array $default_data, String $brcode, String $prev_year)
    {
        $acctcode = trim($default_data["acctcode"]);
        $acct = trim($default_data["acct"]);
        $debit = floatval($default_data["coa_debit"]);
        $credit = floatval($default_data["coa_credit"]);
        $certain_branch = ["004", "002", "011"];
        $certain_branch_2 = ["018", "002", "019"];

        $select = "SUM(debit) As debit, SUM(credit) As credit";

        $jv = [
            $prev_year . "-12",
            $prev_year . "-12-1",
            $prev_year . "-12-203",
            $prev_year . "-12-204"
        ];

        $initial_query = tJvDvBody::selectRaw($select)->where("brcode", $brcode)->where("acctcode", $acctcode);

        if (str_contains($acctcode, '100 900') || str_contains($acctcode, '200 1000')) {
            $adv = $initial_query->where("jvnumber", $jv[3])->first();
            if ($adv) {
                $debit += is_null($adv->debit) ? 0 : round(floatval($adv->debit), 2);
                $credit += is_null($adv->credit) ? 0 : round(floatval($adv->credit), 2);
            }
            return array_merge($default_data, ["coa_debit" => $debit, "coa_credit" => $credit]);
        }

        if (collect($certain_branch)->contains($brcode) && ($acct >= 400 || ($acct >= 1000 && $acct < 1200))) return $default_data;

        if (str_contains($acctcode, '300 700')) {
            if (collect($certain_branch)->contains($brcode)) {
                $select = "SUM(debit-credit) as total";

                $adv = TFINGeneralLedger::selectRaw($select)->where("brcode", $brcode)->where("acctcode", $acctcode)->whereDate("cutoffdate", $jv[1])->first();
                $adv2 = tJvDvBody::selectRaw($select)->where("brcode", $brcode)->where(DB::raw("LEFT(jvnumber, 7)"), $jv[0])->where("acctcode", $acctcode)->first();

                $tc1 = $tc2 = 0;

                if ($adv) $tc1 = is_null($adv->total) ? 0 : round(floatval($adv->total), 2);
                if ($adv2) $tc2 = is_null($adv2->total) ? 0 : round(floatval($adv2->total), 2);

                $cumulative =  round($tc1 + $tc2, 2);

                if ($cumulative > 0) return array_merge($default_data, ["coa_debit" => $cumulative]);
                return array_merge($default_data, ["coa_credit" => floatval($cumulative * -1)]);
            }
            if (collect($certain_branch_2)->contains($brcode)) return $default_data;

            // {
            // -- Upon checking, di naman nag babago ang data kaya naka comment na dito -- CJ
            // $adv = $initial_query->whereIn("jvnumber", [$jv[2], $jv[3]])->first();
            // if ($adv) {
            //     $dr = round(floatval($adv->debit), 2);
            //     $cr = round(floatval($adv->credit), 2);
            //     $debit -= $credit;
            // }
            // } else {
            $adv = $initial_query->where("jvnumber", $jv[2])->first();
            if ($adv) {
                $dr = round(floatval($adv->debit), 2);
                $cr = round(floatval($adv->credit), 2);
                if ($dr > 0) {
                    $cr -= $dr;
                    $dr = 0;
                }
                $debit += $dr;
                $credit += $cr;
            }

            return array_merge($default_data, ["coa_debit" => $debit, "coa_credit" => $credit]);
            // }
        }

        return $default_data;
    }

    private function checkDisbalance(Object $request)
    {
        $brcode = trim($request->brcode);
        ["date_from" => $date1, "date_to" => $date2] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);

        // -- DV
        $initial_dv = DVHead::where("tDvHead.cancelled", 0)
            ->where('tDvHead.brcode', $brcode)
            ->whereBetween('tDvHead.dvdate', [$date1, $date2])
            ->whereNotNull("tDvHead.dvnumber")
            ->groupBy("tDvHead.dvnumber", "tDvHead.brcode");

        // -- DV details
        $dv_details = (clone $initial_dv)
            ->join("tdvbodydetail", function ($join) {
                $join->on('tDvHead.brcode', '=', 'tdvbodydetail.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tdvbodydetail.dvnumber');
            })
            ->selectRaw("SUM(tdvbodydetail.debit) as debit, SUM(tdvbodydetail.credit) as credit, tDvHead.dvnumber, tDvHead.brcode")
            ->havingRaw("SUM(tdvbodydetail.debit) <> SUM(tdvbodydetail.credit)")
            ->orderBy("tDvHead.dvnumber")
            ->first();

        // -- disbalance
        if ($dv_details) return ["disbalance" => ['chkno' => "DV# " . $dv_details->dvnumber, "from" => "dvbodydetail", "debit" => round(floatval($dv_details->debit)), "credit" => round(floatval($dv_details->credit))], "status" => 400];

        // -- DV Body
        $dv_body = (clone $initial_dv)
            ->join("tDvBody", function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })
            ->whereNotIn('tDvHead.dvnumber', function ($query) use ($brcode, $date1, $date2) {
                $query->select(DB::raw('DISTINCT dvnumber'))
                    ->from('tdvbodydetail')
                    ->where('brcode', $brcode)
                    ->whereIn('dvnumber', function ($subQuery) use ($brcode, $date1, $date2) {
                        $subQuery->select('dvnumber')
                            ->from('tdvhead')
                            ->where('cancelled', 0)
                            ->where('brcode', $brcode)
                            ->whereBetween('dvdate', [$date1, $date2]);
                    });
            })
            ->selectRaw("SUM(tDvBody.debit) as debit, SUM(tDvBody.credit) as credit, tDvHead.dvnumber, tDvHead.brcode")
            ->havingRaw("SUM(tDvBody.debit) <> SUM(tDvBody.credit)")
            ->first();

        // -- disbalance
        if ($dv_body) return ["disbalance" => ['chkno' => "DV# " . $dv_body->dvnumber, "from" => "dvbody", "debit" => round(floatval($dv_body->debit)), "credit" => round(floatval($dv_body->credit))], "status" => 400];

        // -- JV
        $initial_jv = tJvDvHead::where("tJvDvhead.brcode", $brcode)
            ->whereBetween("tJvDvhead.bookdate", [$date1, $date2])
            ->whereNotNull("tJvDvhead.jvnumber")
            ->groupBy("tJvDvHead.jvnumber", "tJvDvHead.brcode");

        $jv_body = (clone $initial_jv)
            ->join("tJvDvBody", function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
            })
            ->whereNotIn('tJvDvHead.jvnumber', function ($query) use ($brcode, $date1, $date2) {
                $query->select(DB::raw('DISTINCT jvnumber'))
                    ->from('tJvDvbodydetail')
                    ->where('brcode', $brcode)
                    ->whereIn('jvnumber', function ($subQuery) use ($brcode, $date1, $date2) {
                        $subQuery->select('jvnumber')
                            ->from('tJvDvhead')
                            ->where('cancelled', 0)
                            ->where('brcode', $brcode)
                            ->whereBetween('bookdate', [$date1, $date2]);
                    });
            })
            ->selectRaw("SUM(tJvDvBody.debit) as debit, SUM(tJvDvBody.credit) as credit, tJvDvHead.jvnumber, tJvDvHead.brcode")
            ->havingRaw("SUM(tJvDvBody.debit) <> SUM(tJvDvBody.credit)")
            ->first();

        // -- disbalance
        if ($jv_body) return ["disbalance" => ['chkno' => "JV# " . $jv_body->jvnumber, "from" => "dvbody", "debit" => round(floatval($jv_body->debit)), "credit" => round(floatval($jv_body->credit))], "status" => 400];

        $jv_details = (clone $initial_jv)
            ->join("tJvDvbodydetail", function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvbodydetail.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvbodydetail.jvnumber');
            })
            ->selectRaw("SUM(tJvDvbodydetail.debit) as debit, SUM(tJvDvbodydetail.credit) as credit, tJvDvHead.jvnumber, tJvDvHead.brcode")
            ->orderBy("tJvDvHead.jvnumber")
            ->havingRaw("SUM(tJvDvbodydetail.debit) <> SUM(tJvDvbodydetail.credit)")
            ->get();

        foreach ($jv_details as $details) {
            if ($details->debit != 0 && $details->credit != 0) return ["disbalance" => ['chkno' => "DV# " . $details->jvnumber, "from" => "dvbody", "debit" => round(floatval($details->debit)), "credit" => round(floatval($details->credit))], "status" => 400];

            // -- Comment ko muna para di magulo sa testing ng local ko
            // $condition = $details->debit == 0 ? "debit" : "credit";
            // $jv = tJvDvBody::select("acctcode", "acctname", "debit", "credit")
            //     ->where($condition, ">", 0)
            //     ->where("brcode", $brcode)
            //     ->where("jvnumber", $details->jvnumber)
            //     ->first();

            // if ($jv) {
            //     tJvDvBodyDetail::create([
            //         "brcode" => $brcode,
            //         "jvnumber" => $details->jvnumber,
            //         "acctcode" => $jv->acctcode,
            //         "acctname" => $jv->acctname,
            //         "taxpayer" => '',
            //         "tin" => '',
            //         "gross" => 0,
            //         "debit" => floatval($jv->debit),
            //         "credit" => floatval($jv->credit)
            //     ]);
            // }
        }

        return ["disbalance" => [], "status" => 200];
    }

    private function arrangeVRB(Object $dv, String $date1, String $date2)
    {
        $vrb = [];
        foreach ($dv as $row) {
            if (intval($row->cancelled == 1) && is_null($row->canceldate)) {
                continue;
            }

            $canceldate = date("m/d/Y", strtotime($row->canceldate));
            if (intval($row->cancelled == 1) && $canceldate >= $date1 && $canceldate <= $date2) {
                continue;
            }

            array_push($vrb, ["acctcode" => $row->acctcode, "acctname" => $row->acctname, "dv_debit" => round(floatval($row->debit), 2), "dv_credit" => round(floatval($row->credit), 2)]);
        }
        return $vrb;
    }

    private function getVRBData(Object $request)
    {
        $brcode = $request->brcode;
        ["date_from" => $date1, "date_to" => $date2] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);

        $dv_body = DVHead::select('tDvHead.dvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tDvBody.acctcode', 'tDvBody.acctname', 'tDvBody.debit', 'tDvBody.credit')
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })->where('tDvHead.brcode', '=', $brcode)
            ->whereBetween('dvdate', [$date1, $date2])
            ->where('tDvHead.dvnumber', '!=', '')
            ->whereNotNull('tDvBody.acctcode')
            ->whereNotIn('tDvHead.dvnumber', function ($query) use ($brcode, $date1, $date2) {
                $query->select(DB::raw('DISTINCT dvnumber'))
                    ->from('tdvbodydetail')
                    ->where('brcode', $brcode)
                    ->whereIn('dvnumber', function ($subQuery) use ($brcode, $date1, $date2) {
                        $subQuery->select('dvnumber')
                            ->from('tdvhead')
                            ->where('brcode', $brcode)
                            ->whereBetween('dvdate', [$date1, $date2]);
                    });
            })->orderBy('tDvBody.acctcode')
            ->get();

        $dv1 = count($dv_body) < 0 ? [] : $this->arrangeVRB($dv_body, $date1, $date2);

        $dv_body_details = DVHead::select('tDvHead.dvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tdvbodydetail.debit', 'tdvbodydetail.credit', 'tdvbodydetail.acctcode', 'tdvbodydetail.acctname')
            ->whereNotNull('tdvbodydetail.acctcode')
            ->leftJoin('tdvbodydetail', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tdvbodydetail.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tdvbodydetail.dvnumber');
            })->where('tDvHead.brcode', '=', $brcode)
            ->whereBetween('dvdate', [$date1, $date2])
            ->get();

        $dv2 = count($dv_body_details) < 0 ? [] : $this->arrangeVRB($dv_body_details, $date1, $date2);

        return $this->compareArrays(array_merge($dv1, $dv2), "dv_credit", "dv_debit");
    }

    private function getJVData(Object $request, String $exclude_jv)
    {
        $brcode = trim($request->brcode);
        ["date_from" => $date1, "date_to" => $date2] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);
        $initial_jv = tJvDvHead::selectRaw("acctcode, acctname, round(sum(debit), 2) as jv_debit, round(sum(credit), 2) as jv_credit")
            ->where("tJvDvHead.cancelled", 0)
            ->where('tJvDvHead.brcode', $brcode)
            ->whereBetween('tJvDvHead.bookdate', [$date1, $date2])
            ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
            ->where(function ($query) {
                $query->whereNotNull("acctcode")
                    ->WhereNot("acctcode", " ");
            })
            ->where(function ($query) {
                $query->whereNotNull("tJvDvHead.jvnumber")
                    ->orWhere("tJvDvHead.jvnumber", "!=", "");
            })
            ->groupBy("acctcode", "acctname")
            ->orderBy("acctcode");

        $jv_body = (clone $initial_jv)
            ->leftJoin("tJvDvBody", function ($query) {
                $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                    ->on("tJvDvBody.jvnumber", "=", "tJvDvHead.jvnumber");
            })
            ->whereNotIn("tJvDvHead.jvnumber", function ($query) use ($brcode) {
                $query->select("jvnumber")
                    ->from("TFINANCE.dbo.tJvDvBodyDetail")
                    ->where("brcode", $brcode)
                    ->distinct()
                    ->get();
            })
            ->get()
            ->toArray();

        $jv_detail = (clone $initial_jv)
            ->leftJoin("tJvDvBodyDetail", function ($query) {
                $query->on("tJvDvBodyDetail.brcode", "=", "tJvDvHead.brcode")
                    ->on("tJvDvBodyDetail.jvnumber", "=", "tJvDvHead.jvnumber");
            })
            ->havingRaw("round(sum(debit), 2) != 0 OR round(sum(credit), 2) != 0")
            ->get()
            ->toArray();

        return $this->compareArrays(array_merge($jv_body, $jv_detail), "jv_credit", "jv_debit");
    }

    private function getCRBData(Object $request)
    {
        $brcode = $request->brcode;
        ["date_from" => $date1, "date_to" => $date2] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);

        $codes = [$brcode];
        if ($brcode == "011") array_push($codes, "001");

        $data = DVCheckData::selectRaw("tchckbook.bankname, acctcode, sum(checkamount) as checkamount, checkstatus, cancelledfrom")
            ->leftJoin('tchckbook', function ($join) {
                $join->on('tdvchkdata.bank', '=', 'tchckbook.bankname')
                    ->on('tdvchkdata.brcode', '=', 'tchckbook.brcode');
            })->whereIn('tdvchkdata.brcode', $codes)
            ->whereBetween('checkdate', [$date1, $date2])
            ->groupBy("bankname", "acctcode", "checkstatus", "cancelledfrom")
            ->orderBy("acctcode")
            ->get();

        $crb = [];
        $total = 0;

        foreach ($data as $row) {
            if ($row->checkstatus > 2 && (is_null($row->cancelledfrom) || empty($row->cancelledfrom))) continue;

            $creds = round(floatval($row->checkamount), 2);
            $total += $creds;
            array_push($crb, ["acctcode" => $row->acctcode, "acctname" => $row->bankname, "crb_debit" => 0, "crb_credit" => $creds]);
        }
        array_push($crb, ["acctcode" => "200 100", "acctname" => "VOUCHERS PAYABLE", "crb_debit" => round($total, 2), "crb_credit" => 0]);

        return $this->compareArrays($crb, "crb_credit", "crb_debit");
    }

    public function EgmpcTrialBalance(Request $request)
    {
        set_time_limit(0);
        // AJAX 09262018

        // Passed data
        $brcode = trim($request->brcode);
        ["date_from" => $date1, "date_to" => $date2, "last_month" => $date3, "curr_month" => $month, "curr_year" => $year, "prev_year" => $prev_year] = app(DateHelperCtrl::class)->getDates($request->datefrom, $request->dateto);
        $exclude_jv = $this->getExcludedJV($request);
        $newcoa = $coaarr = $arr_err = $sj = $crj = array();

        if ($brcode == "001") {
            return "errorHead Office?";
        }

        // Comment ko muna
        // ??
        // if ($brcode != "018") {
        //     $db = "IARS_" . $brcode;
        // }

        //-- Update areaid if empty
        // $this->updateAreaId($brcode, $date1, $date2);

        // if ($date1 != "01/01/2017") {
        //     if (!$this->isPosted($brcode, $date1, $date3)) {
        //         return response()->json(["message" => "error: Previous month transactions not yet posted.", "status" => "400"]);
        //     }
        // }

        // $this->removePrepostedRecord($brcode, $date1, $year);

        //-- Chart of Accounts
        $coaarr = $this->getCOA($request);

        // -- Check for disbalanced entries
        ["disbalance" => $disbalance, "status" => $check_status] = $this->checkDisbalance($request);

        if ($check_status == 400) return response()->json(["message" => "Disbalance entries", "data" => $disbalance, "status" => 400], 400);

        // -- VRB
        $vrb = $this->getVRBData($request);

        // -- JV
        $jv = $this->getJVData($request, $exclude_jv);

        // -- CRB
        $crb = $this->getCRBData($request);

        $newcoa = $this->getCrjTB2($brcode, $date1, $date2);

        $totaldebit = 0;
        $totalcredit = 0;
        if ($year <= 2017) { //-- <=2017
            //-- CRJ
            $crj_arr = CRJHead::select('acctcode', 'acctname', 'debit', 'credit')
                ->leftJoin('tcrjbody', function ($join) {
                    $join->on('tcrjhead.brcode', '=', 'tcrjbody.brcode')
                        ->on('tcrjhead.crjnumber', '=', 'tcrjbody.crjnumber');
                })->where('tcrjhead.brcode', '=', $brcode)
                ->where('tcrjhead.datefrom', '=', $date1)
                ->where('tcrjhead.dateto', '=', $date2)
                ->get();

            foreach ($crj_arr as $row) {
                array_push($crj, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }

            //-- SJ
            $sj_arr = SJHead::select('acctcode', 'acctname', 'debit', 'credit')
                ->leftJoin('tsjbody', function ($join) {
                    $join->on('tsjhead.brcode', '=', 'tsjbody.brcode')
                        ->on('tsjhead.sjnumber', '=', 'tsjbody.sjnumber');
                })->where('tsjhead.brcode', '=', $brcode)
                ->where('tsjhead.datefrom', '=', $date1)
                ->where('tsjhead.dateto', '=', $date2)
                ->get();

            foreach ($sj_arr as $row) {
                array_push($sj, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
        } else { //-- >=2018
            if ($brcode == "002" && (($month == 1 && $year == 2018) || ($month == 2 && $year == 2018) || ($month == 3 && $year == 2018))) {
                //-- CRJ
                $crj_arr = CRJHead::select('acctcode', 'acctname', 'debit', 'credit')
                    ->leftJoin('tcrjbody', function ($join) {
                        $join->on('tcrjhead.brcode', '=', 'tcrjbody.brcode')
                            ->on('tcrjhead.crjnumber', '=', 'tcrjbody.crjnumber');
                    })->where('tcrjhead.brcode', '=', $brcode)
                    ->where('tcrjhead.datefrom', '=', $date1)
                    ->where('tcrjhead.dateto', '=', $date2)
                    ->get();

                foreach ($crj_arr as $row) {
                    array_push($crj, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }

                //-- SJ
                $sj_arr = SJHead::select('acctcode', 'acctname', 'debit', 'credit')
                    ->leftJoin('tsjbody', function ($join) {
                        $join->on('tsjhead.brcode', '=', 'tsjbody.brcode')
                            ->on('tsjhead.sjnumber', '=', 'tsjbody.sjnumber');
                    })->where('tsjhead.brcode', '=', $brcode)
                    ->where('tsjhead.datefrom', '=', $date1)
                    ->where('tsjhead.dateto', '=', $date2)
                    ->get();

                foreach ($sj_arr as $row) {
                    array_push($sj, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
            } else {
                // if ($brcode != "002" && $brcode != "011" && $brcode != "004") {
                //     //-- CRJ
                //     $exclude = areaGPR::where('brcode', '=', $brcode)
                //         ->where('bookcode', '!=', $brcode)
                //         ->distinct()
                //         ->pluck('areaid')
                //         ->toArray();

                //     //-- Different book code (expansion)
                //     $insubquery = areaGPR::where('brcode', '!=', $brcode)
                //         ->where('bookcode', '=', $brcode)
                //         ->distinct()
                //         ->pluck('areaid')
                //         ->toArray();

                //     $include = CRJSundries::select("fin_tbl_crjsundries.acctcode", "lbCoA.acctname")
                //         ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                //         ->join("lbCoA", "lbCoA.acctcode", "=", "fin_tbl_crjsundries.acctcode")
                //         ->whereIn('fin_tbl_crjhead.areaid', $insubquery)
                //         ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                //         ->distinct("fin_tbl_crjsundries.acctcode")
                //         ->orderBy("acctcode")
                //         ->get();

                //     if (count($include) > 0) {
                //         foreach ($include as $row) {
                //             $found = "no";
                //             $acctcode = trim($row->acctcode);
                //             $acctname = is_null($row->acctname) ? "" : trim(str_replace("Ñ", "N", $row->acctname));
                //             $acctname = str_replace("'", "`", $acctname);

                //             foreach ($newcoa as $src) {
                //                 if (trim($src["acctcode"]) == $acctcode) {
                //                     $found = "yes";
                //                     break;
                //                 }
                //             }
                //             if ($found == "no") {
                //                 array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "crj_debit" => 0, "crj_credit" => 0]);
                //             }
                //         }
                //     }

                //     //Get COA
                //     $coa = CRJSundries::select("fin_tbl_crjsundries.acctcode", "lbCoA.acctname")
                //         ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                //         ->join("lbCoA", "lbCoA.acctcode", "=", "fin_tbl_crjsundries.acctcode")
                //         ->where('fin_tbl_crjhead.brcode', '=', $brcode)
                //         ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                //         ->orderBy('fin_tbl_crjsundries.acctcode')
                //         ->distinct("fin_tbl_crjsundries.acctcode")
                //         ->get();

                //     // return $coa;

                //     foreach ($coa as $row) {
                //         $found = "no";
                //         $acctcode = is_null($row->acctcode) ? " " : $row->acctcode;
                //         $acctname = $row->acctname;
                //         $acctname = $acctname ? str($acctname)->replace('Ñ', 'N')->replace("'", "`")->trim() : '';

                //         foreach ($newcoa as $src) {
                //             if (trim($src["acctcode"]) == $acctcode) {
                //                 $found = "yes";
                //                 break;
                //             }
                //         }
                //         if ($found == "no") {
                //             array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "crj_debit" => 0, "crj_credit" => 0]);
                //         }
                //     }
                //     $addcoa = [];
                //     //Include this COA
                //     if ($brcode == "004" || $brcode == "002" || $brcode == "011") {
                //         $addcoa = $this->getIncluded2($newcoa);
                //     } else {
                //         $addcoa = $this->getIncluded1($newcoa);
                //     }

                //     if (count($addcoa) > 0) {
                //         foreach ($addcoa as $rowcoa) {
                //             if (count($rowcoa) > 0) {
                //                 array_push($newcoa, $rowcoa);
                //             }
                //         }
                //     }

                //     sort($newcoa);

                //     //-- From same branch CRJ
                //     $rs1 = CRJHead::select('uid', 'areaid', 'contractnumber')
                //         ->where('brcode', '=', $brcode)
                //         ->where('orstatus', '<>', 'CANCELLED')
                //         ->whereBetween('ordate', [$date1, $date2])
                //         ->get();

                //     // -- Loop through CRJ Data using uid, Comparing areaid
                //     foreach ($rs1 as $row) {
                //         $uid = $row->uid;
                //         $areaid = strtoupper(trim($row->areaid));
                //         $contractnumber = strtoupper(trim($row->contractnumber));
                //         $accept = "yes";

                //         // -- Check if contract is epi
                //         $epi = SJHead::select('epi')
                //             ->where('brcode', '=', $brcode)
                //             ->where('contno', '=', $contractnumber)
                //             ->where('epi', '=', 1)
                //             ->first();

                //         $cntype = !empty($epi) ? "epi" : "";

                //         if ($areaid == '') {
                //             $chk = fin_tbl_crjlot_detail::where('headuid', '=', $uid)
                //                 ->whereIN("areaid", $exclude)
                //                 ->count();

                //             if ($chk > 0) {
                //                 $accept = "no";
                //                 break;
                //             }
                //         } else {
                //             foreach ($exclude as $ex) {
                //                 $areaid1 = strtoupper(trim($ex));
                //                 if ($areaid == $areaid1) {
                //                     $accept = "no";
                //                     break;
                //                 }
                //             }
                //         }

                //         if ($accept == "no") {
                //             continue;
                //         }

                //         // -- principal, interest & vat (lot)
                //         $rssum = crjlot::selectRaw('SUM(principal) as crl, SUM(interest-vat) as iil,  SUM(vat) as eot')
                //             ->where('headuid', '=', $uid)
                //             ->where('paytype', '<>', 'reserve')
                //             ->get();

                //         $crl = round(floatval($rssum[0]->crl), 2);
                //         $iil = round(floatval($rssum[0]->iil), 2);
                //         $eot = round(floatval($rssum[0]->eot), 2);
                //         $totalcredit += $crl + $iil + $eot;

                //         if ($crl != 0 || $iil != 0 || $eot != 0) {
                //             array_walk($newcoa, function (&$rowcoa) use ($cntype, $crl, $iil, $eot) {
                //                 if ($cntype == "epi") {
                //                     if (trim($rowcoa["acctcode"]) == "100 200-07") {
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                //                     }
                //                     if (trim($rowcoa["acctcode"]) == "400 200-02") {
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil;
                //                     }
                //                 } else {
                //                     if (trim($rowcoa["acctcode"]) == "100 200-01") {
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                //                     }
                //                     if (trim($rowcoa["acctcode"]) == "400 200-01") {
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil;
                //                     }
                //                 }

                //                 if (trim($rowcoa["acctcode"]) == "200 500-01") {
                //                     $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $eot;
                //                 }
                //             });
                //         }
                //         $totalvat = 0;

                //         $rs2 = CRJSundries::select('acctcode', 'debit', DB::raw('(credit - vat) as ncredit'), 'vat')
                //             ->where('headuid', '=', $uid)
                //             ->get();

                //         if (count($rs2) > 0) {
                //             foreach ($rs2 as $rs2row) {
                //                 $acctcode = trim($rs2row->acctcode);
                //                 $debit = round(floatval($rs2row->debit), 2);
                //                 $credit = round(floatval($rs2row->ncredit), 2);
                //                 $vat = round(floatval($rs2row->vat), 2);
                //                 $totaldebit += $debit;
                //                 $totalcredit += $credit + $vat;
                //                 $totalvat += $vat;
                //                 foreach ($newcoa as &$rowcoa) {
                //                     if (trim($rowcoa["acctcode"]) == $acctcode) {
                //                         $rowcoa["crj_debit"] = round(floatval($rowcoa["crj_debit"]), 2) + $debit;
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $credit;
                //                     }
                //                 }
                //             }
                //         }
                //         foreach ($newcoa as &$rowcoa) {
                //             if (trim($rowcoa["acctcode"]) == "200 500-01") {
                //                 $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $totalvat;
                //                 break;
                //             }
                //         }
                //     }

                //     $rs_query = CRJHead::where('orstatus', '<>', 'CANCELLED')
                //         ->whereBetween('ordate', [$date1, $date2])
                //         ->whereIn('areaid', function ($subQuery) use ($brcode) {
                //             $subQuery->select('areaid')
                //                 ->from('fin_tbl_areagpr')
                //                 ->where('bookcode', '=', $brcode)
                //                 ->where('brcode', '<>', $brcode);
                //         })->pluck('uid')->toArray();

                //     //-- From other branch but must be included in this book (expansion)
                //     $rs = CRJHead::select('uid', 'areaid', 'contractnumber')
                //         ->whereIN("uid", $rs_query)
                //         ->get();

                //     if (count($rs) > 0) {
                //         foreach ($rs as $row) {
                //             $uid = $row->uid;
                //             $areaid = $row->areaid;
                //             $accept = "no";
                //             $contractnumber = strtoupper(trim($row->contractnumber));

                //             // -- Check if contract is epi
                //             $epi = SJHead::select('epi')
                //                 ->where('brcode', '=', $brcode)
                //                 ->where('contno', '=', $contractnumber)
                //                 ->where('epi', '=', 1)
                //                 ->first();

                //             $cntype = (!empty($epi->epi) > 0) ? "epi" : "";

                //             foreach ($include as $area_id) {
                //                 $areaid1 = strtoupper(trim($area_id));
                //                 if ($areaid == $areaid1) {
                //                     $accept = "yes";
                //                     break;
                //                 }
                //             }

                //             //-- principal, interest & vat (lot)
                //             $crjlot_details = CRJLot::selectRaw('SUM(principal) As crl, SUM(interest-vat) As iil, SUM(vat) As eot')
                //                 ->where('headuid', '=', $uid)
                //                 ->where('paytype', '<>', 'reserve')
                //                 ->first();

                //             $crl = round(floatval($crjlot_details->crl), 2);
                //             $iil = round(floatval($crjlot_details->iil), 2);
                //             $eot = round(floatval($crjlot_details->eot), 2);
                //             $totalcredit += $crl + $iil + $eot;
                //             if ($crl != 0 || $iil != 0 || $eot != 0) {
                //                 array_walk($newcoa, function (&$rowcoa) use ($cntype, $crl, $iil, $eot) {
                //                     if ($cntype == "epi") {
                //                         if (trim($rowcoa["acctcode"]) == "100 200-07") {
                //                             $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                //                         }
                //                         if (trim($rowcoa["acctcode"]) == "400 200-02") {
                //                             $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil;
                //                         }
                //                     } else {
                //                         if (trim($rowcoa["acctcode"]) == "100 200-01") {
                //                             $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $crl;
                //                         }
                //                         if (trim($rowcoa["acctcode"]) == "400 200-01") {
                //                             $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $iil;
                //                         }
                //                     }

                //                     if (trim($rowcoa["acctcode"]) == "200 500-01") {
                //                         $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $eot;
                //                     }
                //                 });
                //             }
                //         }
                //     }

                //     $query2 = CRJSundries::selectRaw('acctcode, SUM(debit) as debit, SUM(credit - vat) as ncredit, SUM(vat) as vat')
                //         ->whereIN("headuid", $rs_query)
                //         ->groupBy("acctcode")
                //         ->orderBy("acctcode")
                //         ->get();

                //     if (count($query2) > 0) {
                //         foreach ($query2 as $row2) {
                //             $totalvat = 0;
                //             $acctcode = trim($row2->acctcode);
                //             $debit = round(floatval($row2->debit), 2);
                //             $credit = round(floatval($row2->ncredit), 2);
                //             $vat = round(floatval($row2->vat), 2);
                //             $totaldebit += $debit;
                //             $totalcredit += $credit + $vat;
                //             $totalvat += $vat;

                //             array_walk($newcoa, function (&$coa) use ($acctcode, $debit, $credit) {
                //                 if (trim($coa["acctcode"]) == $acctcode) {
                //                     $coa["crj_debit"] += $debit;
                //                     $coa["crj_credit"] += $credit;
                //                 }
                //             });

                //             foreach ($newcoa as $rowcoa) {
                //                 if (trim($rowcoa["acctcode"]) == "200 500-01") {
                //                     $rowcoa["crj_credit"] = round(floatval($rowcoa["crj_credit"]), 2) + $totalvat;
                //                 }
                //             }
                //         }
                //     }
                // } else {
                //     $newcoa = $this->getCrjTB2($brcode, $date1, $date2);
                // }

                array_push($crj, ...$newcoa);

                //-- SJ
                $sjdata = SalesJournalEntry::select('acctcode', 'acctname', DB::raw('SUM(debit) as debit'), DB::raw('SUM(credit) as credit'))
                    ->where('bookcode', '=', $brcode)
                    ->where('date1', '=', $date1)
                    ->where('date2', '=', $date2)
                    ->groupBy("acctcode", "acctname")
                    ->orderBy("acctcode")
                    ->get();

                foreach ($sjdata as $row) {
                    array_push($sj, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "sj_debit" => round(floatval($row->debit), 2), "sj_credit" => round(floatval($row->credit), 2)]);
                }
            }
        }

        $data = $this->mergeAllArray($coaarr, $crj, $crb, $sj, $vrb, $jv);

        cache()->put("tb_data", ['data' => json_encode($data)], now()->addMinutes(30));
        return response()->json($data);
    }

    public function EgmpcTrialBalance2(Request $request)
    {
        //trial_balance_ajax
        set_time_limit(0);
        $brcode = $request->brcode;
        $eoy = $request->eoy;
        $from = Carbon::parse($request->datefrom);
        $to = Carbon::parse($request->dateto);

        $date1 = $from->startOfMonth()->format("m/d/Y");
        $date2 = $to->endOfMonth()->format("m/d/Y");
        $month = $from->month;
        $year = $from->year;
        $exclude_jv = "";

        $newcoa = array();
        $arr_err = array();
        $array_details = array();

        if ($brcode == "001") {
            return response()->json(['Message' => "ERROR: Head Office?"]);
        }

        if ($brcode != "018") {
            $db = "IARS_" . $brcode;
        }

        //-- Update areaid if empty
        $toUpdate = CRJHead::select('fin_tbl_crjhead.contractnumber', 'fin_tbl_crjhead.brcode', 'fin_tbl_crjhead.contractnumber', DB::raw('RTRIM(fin_tbl_crjlot_detail.areaid) as areaid'), 'fin_tbl_crjhead.ornumber')
            ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.contractnumber', '=', 'fin_tbl_crjlot_detail.contractnumber')
            ->where(function ($query) {
                $query->whereNull('fin_tbl_crjhead.areaid')
                    ->orWhere('fin_tbl_crjhead.areaid', '');
            })
            ->where('fin_tbl_crjhead.brcode', '=', $brcode)
            ->where('fin_tbl_crjhead.contractnumber', '!=', "")
            ->where('fin_tbl_crjlot_detail.areaid', '!=', "")
            ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
            ->orderBy('fin_tbl_crjhead.contractnumber')
            ->distinct()
            ->limit(10) //remove limit
            ->get();

        if (count($toUpdate) > 0) {
            foreach ($toUpdate as $recarea) {
                $xbrcode = trim($recarea->brcode);
                $xcontno = trim($recarea->contractnumber);
                $xareaid = trim($recarea->areaid);
                $xornumber = trim($recarea->ornumber);

                // CRJHead::where([['brcode', $xbrcode], ['contractnumber', $xcontno], ['ornumber', $xornumber]])
                // ->update([
                //     'areaid' => $xareaid,
                // ]);
            }
        }

        //-- removing pre-posted record
        $prepost = TFINGLTrans::select('posted')
            ->where('brcode', $brcode)
            ->where('cutoffdate', $date1)
            ->where('posted', 1)
            ->first();

        if (empty($prepost)) {
            // TFINGLTrans::where([['brcode', $brcode], ['cutoffdate', $date1]])->delete();

            $prepost_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";

            // tJvDvHead::where('brcode', $brcode)
            //     ->whereIn('jvnumber', $prepost_jv)
            //     ->delete();

            // tJvDvBody::where('brcode', $brcode)
            //     ->whereIn('jvnumber', $prepost_jv)
            //     ->delete();

            // tJvDvBodyDetail::where('brcode', $brcode)
            //     ->whereIn('jvnumber', $prepost_jv)
            //     ->delete();
        }
        // tgathered_or::where('brcode', '=', $brcode)
        //     ->where('date1', '=', $date1)
        //     ->where('date2', '=', $date2)
        //     ->delete();

        //-- crypts and entombments 09192018E
        $type = DB::table("$db.dbo.tLots")->select(DB::raw('RTRIM(AreaId) as AreaId'), DB::raw('RTRIM(LotType) as LotType'))
            ->where('LotType', '=', 'crypt')
            ->get();

        //-- Previous month's transaction must be posted
        if ($date1 != "01/01/2017") {
            $exist = TFINGeneralLedger::where([['brcode', '=', $brcode], ['cutoffdate', '=', $date1]])->first();

            if (empty($exist)) {
                $exist2 = TFINGeneralLedger::select('brcode')
                    ->where('brcode', '=', $brcode)
                    ->where('cutoffdate', '<', $date1)
                    ->first();

                if (count($exist2) >= 0) {
                    return response()->json(['Message' => "ERROR: Previous month transactions not yet posted."]);
                }
            }
        }

        //-- Chart of Accounts
        $coa = LBCoa::select('acctcode', DB::raw('RTRIM(acctname) as acctname'))
            ->orderBy('acctcode')
            ->get();

        $arr = [];
        foreach ($coa as $row) {
            $acctcode = trim($row->acctcode);
            $acctname = strtoupper($row->acctname);
            $dr = 0;
            $cr = 0;

            $bb = TFINGeneralLedger::selectRaw('SUM(debit) as dr, SUM(credit) as cr')
                ->where('brcode', $brcode)
                ->where('cutoffdate', $date1)
                ->where('acctcode', $acctcode)
                ->get();

            if (count($bb) > 0) {
                $dr = is_null($bb[0]->dr) ? 0 : round(floatval($bb[0]->dr), 2);
                $cr = is_null($bb[0]->cr) ? 0 : round(floatval($bb[0]->cr), 2);

                if ($month == 1) {
                    $xacctcode = intval(substr($acctcode, 0, 2));
                    $yacctcode = intval(substr($acctcode, 0, 4));

                    $aacctcode = trim(substr($acctcode, 0, 7));
                    $bacctcode = trim(substr($acctcode, 0, 8));
                    $prev_year = intval($year - 1);
                    $myjv = $prev_year . "-12";
                    $date3 = $prev_year . "-12-1";

                    if ($aacctcode == '100 900' || $bacctcode == '200 1000') {
                        $ownjv = $prev_year . "-12-204";

                        $adv = tJvDvBody::selectRaw('SUM(debit) as adr, SUM(credit) as acr')
                            ->where('brcode', $brcode)
                            ->where('jvnumber', '=', $ownjv)
                            ->where('acctcode', '=', $acctcode)
                            ->get();

                        if (count($adv) > 0) {
                            $dr += is_null($adv->adr) ? 0 : round(floatval($adv->adr), 2);
                            $cr += is_null($adv->acr) ? 0 : round(floatval($adv->acr), 2);
                        }
                    } else if ($xacctcode >= 40 || ($yacctcode >= 1000 && $yacctcode < 1200)) {
                        $dr = $cr = 0;
                    } else if ($acctcode == '300 700') {
                        $cum1 = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) AS tcumulative1'))
                            ->where('brcode', '=', $brcode)
                            ->where('cutoffdate', '=', $date3)
                            ->where('acctcode', '=', '300 700')
                            ->get();

                        if (count($cum1) > 0) {
                            $tcumulative1 = is_null($cum1->tcumulative1) ? 0 : round(floatval($cum1->tcumulative1), 2);
                        }

                        $cum2 = tJvDvBody::select(DB::raw('SUM(debit - credit) AS tcumulative2'))
                            ->where('brcode', '=', $brcode)
                            ->whereRaw('LEFT(jvnumber, 7) = ?', [$myjv])
                            ->where('acctcode', '=', '300 700')
                            ->get();

                        if (count($cum2) > 0) {
                            $tcumulative = round(floatval(($tcumulative1) + $cum2->tcumulative2), 2);
                            if ($tcumulative > 0) {
                                $dr = $tcumulative;
                                $cr = 0;
                            }
                            if ($tcumulative < 0) {
                                $dr = 0;
                                $cr = floatval($tcumulative * -1);
                            }
                        }
                    }
                }
            }
            array_push($arr, ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => $dr, "credit" => $cr]);
        }
        array_push($array_details, ["type" => "coa", "data" => $arr]);

        //-- Check for disbalanced entries
        //-- DV
        $chk = DVHead::select('brcode', 'dvnumber', 'dvdate')
            ->where([
                ['cancelled', 0],
                ['brcode', $brcode],
            ])
            ->whereBetween('dvdate', [$date1, $date2])
            ->orderBy('dvnumber')
            ->get();

        foreach ($chk as $each) {
            if (!is_null($each->dvnumber)) {
                $each->date1 = $date1;
                $each->date2 = $date2;
                $sum_of_dv_not_in_detail = $this->getDVSumWhereNotInDetail($each);
                $sum_of_dv = $this->getDVSum($each);

                //detailed
                if ($sum_of_dv_not_in_detail->with_data) {
                    array_push($arr_err, [
                        'chkno' => "DV# " . $each->dvnumber,
                        "from" => "dvbody",
                        "debit" => round(floatval($sum_of_dv_not_in_detail->debit)),
                        "credit" => round(floatval($sum_of_dv_not_in_detail->credit)),
                    ]);

                    if (round($sum_of_dv_not_in_detail->debit, 2) != round($sum_of_dv_not_in_detail->credit, 2)) {
                        echo json_encode($arr_err);
                        exit();
                    }
                }

                //not detailed
                if ($sum_of_dv->with_data) {
                    array_push($arr_err, [
                        'chkno' => "DV# " . $each->dvnumber,
                        "from" => "dvbody",
                        "debit" => round(floatval($sum_of_dv_not_in_detail->debit)),
                        "credit" => round(floatval($sum_of_dv_not_in_detail->credit)),
                    ]);

                    if (round($sum_of_dv->debit, 2) != round($sum_of_dv->credit, 2)) {
                        echo json_encode($arr_err);
                        exit();
                    }
                }
            }
        }

        //-- JV
        $check_jv = tJvDvHead::select('jvnumber', 'brcode')->where([
            ['cancelled', '=', 0],
            ['brcode', $brcode],
        ])->whereBetween('bookdate', [$date1, $date2])
            ->orderBy('jvnumber')
            ->distinct()
            ->get();

        foreach ($check_jv as $jv) {
            if (!is_null($jv->jvnumber)) {
                $jv->date1 = $date1;
                $jv->date2 = $date2;
                $sum_of_jv_not_in_detail = $this->getJVSumWhereNotInDetail($jv);
                $sum_of_jv = $this->getJVSum($jv);

                array_push($arr_err, ['chkno' => "JV# " . $jv->jvnumber, "from" => "jvdvbody", "debit" => $sum_of_jv_not_in_detail->debit, "credit" => $sum_of_jv_not_in_detail->credit]);

                if (round($sum_of_jv_not_in_detail->debit, 2) != round($sum_of_jv_not_in_detail->credit, 2)) {
                    echo json_encode($arr_err);
                    exit();
                }

                array_push($arr_err, ['chkno' => "JV# " . $jv->jvnumber, "from" => "jvdvbodydetail", "debit" => $sum_of_jv->debit, "credit" => $sum_of_jv->credit]);

                if (round($sum_of_jv->debit, 2) != round($sum_of_jv->credit, 2)) {
                    $data_to_insert = (array)
                    [
                        'brcode' => $brcode,
                        'jvnumber' => $jv->jvnumber,
                        'taxpayer' => " ",
                        'tin' => " ",
                        'gross' => 0,
                    ];

                    if ($sum_of_jv->debit == 0) {
                        $bal = tJvDvBody::select('acctcode', 'acctname', 'debit', 'credit')
                            ->where('debit', '=', 0)
                            ->where('brcode', '=', $brcode)
                            ->where('jvnumber', '=', $jv->jvnumber)
                            ->first();

                        // tJvDvBodyDetail::create($data_to_insert + [
                        //     'acctcode' => $bal->acctcode, 'acctname' => $bal->acctname,
                        //     'debit' => round(floatval($bal->debit)),
                        //     'credit' => round(floatval($bal->credit)),
                        // ]);
                    }

                    if ($sum_of_jv->credit == 0) {
                        $bal = tJvDvBody::select('acctcode', 'acctname', 'debit', 'credit',)
                            ->where('credit', '=', 0)
                            ->where('brcode', '=', $brcode)
                            ->where('jvnumber', '=', $jv->jvnumber)
                            ->first();

                        // tJvDvBodyDetail::create($data_to_insert + [
                        //     'acctcode' => $bal->acctcode, 'acctname' => $bal->acctname,
                        //     'debit' => round(floatval($bal->debit)),
                        //     'credit' => round(floatval($bal->credit)),
                        // ]);

                        if (round($sum_of_jv_not_in_detail->debit, 2) != 0 && round($sum_of_jv_not_in_detail->credit, 2) != 0) {
                            echo json_encode($arr_err);
                            exit();
                        }
                    }
                }
            }
        }

        //-- DV
        //-- 1
        $dv1 = DVHead::select('tDvHead.dvnumber', 'tdvhead.jvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tDvBody.acctcode', 'tDvBody.acctname', 'tDvBody.debit', 'tDvBody.credit')
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })->where('tDvHead.brcode', '=', $brcode)
            ->whereBetween('dvdate', [$date1, $date2])
            ->whereNotIn('tDvHead.dvnumber', function ($query) use ($brcode, $date1, $date2) {
                $query->select(DB::raw('DISTINCT dvnumber'))
                    ->from('tdvbodydetail')
                    ->where('brcode', $brcode)
                    ->whereIn('dvnumber', function ($subQuery) use ($brcode, $date1, $date2) {
                        $subQuery->select('dvnumber')
                            ->from('tdvhead')
                            ->where('brcode', $brcode)
                            ->whereBetween('dvdate', [$date1, $date2]);
                    });
            })->get();

        $arr = [];
        foreach ($dv1 as $row) {
            if (!is_null($row->dvnumber)) {
                if (intval($row->cancelled == 1) && is_null($row->canceldate)) {
                    continue;
                }

                $canceldate = date("m/d/Y", strtotime($row->canceldate));
                $jvnumber = trim($row->jvnumber);

                if (intval($row->cancelled == 1) && $canceldate >= $date1 && $canceldate <= $date2 && $jvnumber == "") {
                    continue;
                }

                if ($row->debit != 0 || $row->credit != 0) {
                    array_push($arr, ["dvno" => $row->dvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
            }
        }
        array_push($array_details, ["type" => "dv1", "data" => $arr]);

        //-- 2
        $dv2 = DVHead::select('tDvHead.dvnumber', 'tdvhead.jvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tdvbodydetail.debit', 'tdvbodydetail.credit', 'tdvbodydetail.acctcode', 'tdvbodydetail.acctname')
            ->leftJoin('tdvbodydetail', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tdvbodydetail.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tdvbodydetail.dvnumber');
            })->where('tDvHead.brcode', '=', $brcode)
            ->whereBetween('dvdate', [$date1, $date2])
            ->get();

        $arr = [];
        foreach ($dv2 as $row) {
            if (!is_null($row->dvnumber)) {
                if (intval($row->cancelled == 1) && is_null($row->canceldate)) {
                    continue;
                }

                $canceldate = date("m/d/Y", strtotime($row->canceldate));
                $jvnumber = trim($row->jvnumber);

                if (intval($row->cancelled == 1) && $canceldate >= $date1 && $canceldate <= $date2 && $jvnumber == "") {
                    continue;
                }

                if ($row->debit != 0 || $row->credit != 0) {
                    array_push($arr, ["dvno" => $row["dvnumber"], "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
            }
        }
        array_push($array_details, ["type" => "dv2", "data" => $arr]);

        //-- JV1
        if ($month == 12 && $eoy == "no1") { //-- Exclude final jv (for closing of IS entries)
            $exclude_jv = "'" . $year . "-12-204'";
        } else if ($month == 12 && $eoy == "no") { //-- Exclude final jv (for closing of IS entries)
            if ($year <= 2017) {
                if ($brcode == "010") {
                    $exclude_jv = "'" . $year . "-12-58', '" . $year . "-12-59', '" . $year . "-12-60'";
                }
                // else if ($brcode=='018') $exclude_jv = "'".$year."-12-52', '".$year."-12-53', '".$year."-12-54'";
                // else if ($brcode=='019') $exclude_jv = "'".$year."-12-44', '".$year."-12-45', '".$year."-12-46'";
                else {
                    $exclude_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
                }
            }
        } else {
            $exclude_jv = "'1901-01-01'";
        }

        //-- 1
        $jvdv1 = tJvDvHead::select('tJvDvHead.brcode', 'tJvDvHead.jvnumber', 'tJvDvHead.bookdate', 'tJvDvHead.cancelled', 'tJvDvBody.acctcode', 'tJvDvBody.acctname', 'tJvDvBody.debit', 'tJvDvBody.credit')
            ->leftJoin('tJvDvBody', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
            })
            ->where('tJvDvHead.cancelled', 0)
            ->where('tJvDvHead.brcode', $brcode)
            ->whereBetween('tJvDvHead.bookdate', [$date1, $date2])
            ->whereNotIn('tJvDvHead.jvnumber', function ($subQuery) use ($brcode) {
                $subQuery->select('jvnumber')
                    ->from('tJvDvBodyDetail')
                    ->where('brcode', $brcode);
            })
            ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
            ->get();

        $arr = [];
        foreach ($jvdv1 as $row) {
            if (!is_null($row->jvnumber)) {
                array_push($arr, ["jvno" => $row->jvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
        }
        array_push($array_details, ["type" => "jv1", "data" => $arr]);

        //-- 2
        $jvdv2 = tJvDvHead::select('tJvDvHead.brcode', 'tJvDvHead.jvnumber', 'tJvDvHead.bookdate', 'tJvDvHead.cancelled', 'tJvDvBodyDetail.acctcode', 'tJvDvBodyDetail.acctname', 'tJvDvBodyDetail.debit', 'tJvDvBodyDetail.credit')
            ->leftJoin('tJvDvBodyDetail', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBodyDetail.brcode')
                    ->on('tJvDvHead.jvnumber', '=', 'tJvDvBodyDetail.jvnumber');
            })
            ->where('tJvDvHead.cancelled', 0)
            ->where('tJvDvHead.brcode', $brcode)
            ->whereBetween('tJvDvHead.bookdate', [$date1, $date2])
            ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
            ->get();

        $arr = [];
        foreach ($jvdv2 as $row) {
            if (!is_null($row->jvnumber)) {
                if ($row->debit != 0 || $row->credit != 0) {
                    array_push($arr, ["jvno" => $row->jvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
            }
        }
        array_push($array_details, ["type" => "jv2", "data" => $arr]);

        //-- CRB
        if ($brcode == "011") {
            $crb_data = DVCheckData::select('bankname', 'acctcode', 'checkdate', 'checknumber', 'checkamount', 'checkstatus', 'cancelledfrom')
                ->leftJoin('tChckBook', function ($join) {
                    $join->on('tdvchkdata.bank', '=', 'tchckbook.bankname')
                        ->on('tdvchkdata.brcode', '=', 'tchckbook.brcode');
                })->whereIn('tdvchkdata.brcode', [$brcode, '001'])
                ->whereBetween('checkdate', [$date1, $date2])
                ->get();
        } else {
            $crb_data = DVCheckData::select('bankname', 'acctcode', 'checkdate', 'checknumber', 'checkamount', 'checkstatus', 'cancelledfrom')
                ->leftJoin('tChckBook', function ($join) {
                    $join->on('tdvchkdata.bank', '=', 'tchckbook.bankname')
                        ->on('tdvchkdata.brcode', '=', 'tchckbook.brcode');
                })->where('tdvchkdata.brcode', '=', $brcode)
                ->whereBetween('checkdate', [$date1, $date2])
                ->get();
        }

        $totalcrbdr = 0;
        $arr = [];
        foreach ($crb_data as $row) {
            $insertme = "yes";
            if ($row->checkstatus > 2) {
                if (is_null($row->cancelledfrom) || empty($row->cancelledfrom)) {
                    $insertme = "no";
                }
            }
            if ($insertme == "yes") {
                $totalcrbdr += round(floatval($row->checkamount), 2);
                array_push($arr, ["chkno" => $row->checknumber, "acctcode" => $row->acctcode, "acctname" => $row->bankname, "debit" => 0, "credit" => round(floatval($row->checkamount), 2)]);
            }
        }

        array_push($arr, ["chkno" => "", "acctcode" => "200 100", "acctname" => "VOUCHERS PAYABLE", "debit" => round($totalcrbdr, 2), "credit" => 0]);

        array_push($array_details, ["type" => "crb", "data" => $arr]);

        $totaldebit = 0;
        $totalcredit = 0;

        //OBJ TO GET CRJ AND SJ DATA
        $data = (object) [
            'brcode' => $brcode,
            'date1' => $date1,
            'date2' => $date2,
        ];

        if ($year <= 2017) {
            //-- CRJ
            $crj_data = $this->getCRJData($data);

            $arr = [];
            foreach ($crj_data as $crj) {
                array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
            array_push($array_details, ["type" => "crj", "data" => $arr]);

            //-- SJ
            $sj_data = $this->getSJData($data);

            $arr = [];
            foreach ($sj_data as $sj) {
                array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
            array_push($array_details, ["type" => "sj", "data" => $arr]);
        } else if ($brcode == "002" && (($month == 1 && $year == 2018) || ($month == 2 && $year == 2018) || ($month == 3 && $year == 2018))) {
            //-- CRJ
            $crj_data = $this->getCRJData($data);

            $arr = [];
            foreach ($crj_data as $crj) {
                array_push($arr, ["acctcode" => $crj->acctcode, "acctname" => str_replace("'", "`", $crj->acctname), "debit" => round(floatval($crj->debit), 2), "credit" => round(floatval($crj->credit), 2)]);
            }
            array_push($array_details, ["type" => "crj", "data" => $arr]);

            //-- SJ
            $sj_data = $this->getSJData($data);

            $arr = [];
            foreach ($sj_data as $sj) {
                array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
            array_push($array_details, ["type" => "sj", "data" => $arr]);
        } else {
            //-- CRJ
            $exclude = areaGPR::select('areaid')
                ->where('brcode', '=', $brcode)
                ->where('bookcode', '!=', $brcode)
                ->get();

            //-- Different book code (dagupan-baesa)
            $include = areaGPR::select('areaid')
                ->where('bookcode', '=', $brcode)
                ->get();

            if (count($include) > 0) {
                foreach ($include as $row) {
                    $areaid = $row->areaid;

                    $coa = CRJSundries::select('acctcode')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->where('fin_tbl_crjhead.areaid', '=', $areaid)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->distinct()
                        ->get();

                    foreach ($coa as $coa_row) {
                        $found = "no";
                        $acctcode = trim($coa_row->acctcode);
                        $acctname = "";

                        $acname = LBCoa::select('acctname')->where('acctcode', '=', $acctcode)->first();
                        $acctname = is_null($acname->acctname) ? "" : trim(str_replace("Ñ", "N", $acname->acctname));
                        $acctname = str_replace("'", "`", $acctname);
                        $ca = null;

                        foreach ($newcoa as $src) {
                            if (trim($src["acctcode"]) == $acctcode) {
                                $found = "yes";
                                break;
                            }
                        }
                        if ($found == "no") {
                            array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0]);
                        }
                    }
                }
            }
            //Get COA
            $sundries_data = CRJSundries::select('acctcode')
                ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                ->where('fin_tbl_crjhead.brcode', '=', $brcode)
                ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                ->orderBy('acctcode')
                ->distinct()
                ->get();

            foreach ($sundries_data as $row) {
                $found = "no";
                $acctcode = $row->acctcode;
                $acctname = "";

                $an = LBCoa::select('acctname')
                    ->where('acctcode', '=', $acctcode)
                    ->first();

                $acctname = is_null($an->acctname) ? "" : trim(str_replace("Ñ", "N", $an->acctname));
                $acctname = str_replace("'", "`", $acctname);
                $an = null;

                foreach ($newcoa as $src) {
                    if (trim($src["acctcode"]) == $acctcode) {
                        $found = "yes";
                        break;
                    }
                }
                if ($found == "no") {
                    array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0]);
                }
            }

            $found1a = "no";
            $found1b = "no";
            $found1c = "no";
            $found1d = "no";
            $found1da = "no";
            $found1e = "no";
            $found1f = "no";
            $found2a = "no";
            $found4a = "no";
            $found4b = "no";
            $found4c = "no";
            $found4d = "no";
            $found4e = "no";
            $found4f = "no";

            foreach ($newcoa as $src) {
                if (trim($src["acctcode"]) == "100 100-02-01") {
                    $found1a = "yes";
                }
                if (trim($src["acctcode"]) == "100 100-02-24") {
                    $found1b = "yes";
                }
                if (trim($src["acctcode"]) == "100 200-01") {
                    $found1c = "yes";
                }
                if (trim($src["acctcode"]) == "100 200-04") {
                    $found1d = "yes";
                }
                if (trim($src["acctcode"]) == "100 200-07") {
                    $found1da = "yes";
                }
                if (trim($src["acctcode"]) == "100 500-10") {
                    $found1e = "yes";
                }
                if (trim($src["acctcode"]) == "100 100-02-37") {
                    $found1f = "yes";
                }
                if (trim($src["acctcode"]) == "200 500-01") {
                    $found2a = "yes";
                }
                if (trim($src["acctcode"]) == "400 200-01") {
                    $found4a = "yes";
                }
                if (trim($src["acctcode"]) == "400 200-02") {
                    $found4b = "yes";
                }
                if (trim($src["acctcode"]) == "400 300-01") {
                    $found4c = "yes";
                }
                if (trim($src["acctcode"]) == "400 400-03") {
                    $found4d = "yes";
                }
                if (trim($src["acctcode"]) == "400 400-08") {
                    $found4e = "yes";
                }
                if (trim($src["acctcode"]) == "400 400-14") {
                    $found4f = "yes";
                }
            }
            if ($found1a == "no") {
                array_push($newcoa, ["acctcode" => "100 100-02-01", "acctname" => "CSBI SA/CA# 001-11-000010-9", "debit" => 0, "credit" => 0]);
            }
            if ($found1b == "no") {
                array_push($newcoa, ["acctcode" => "100 100-02-24", "acctname" => "CSBI SA#001-20-000070-1", "debit" => 0, "credit" => 0]);
            }
            if ($found1c == "no") {
                array_push($newcoa, ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0]);
            }
            if ($found1d == "no") {
                array_push($newcoa, ["acctcode" => "100 200-04", "acctname" => "CONTRACTS RECEIVABLE CRYPT", "debit" => 0, "credit" => 0]);
            }
            if ($found1da == "no") {
                array_push($newcoa, ["acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0]);
            }
            if ($found1e == "no") {
                array_push($newcoa, ["acctcode" => "100 500-10", "acctname" => "PREPAID INSURANCE - JUAN`S LIFE", "debit" => 0, "credit" => 0]);
            }
            if ($found1f == "no") {
                array_push($newcoa, ["acctcode" => "100 100-02-37", "acctname" => "CSBI SA#401-20-000043-9", "debit" => 0, "credit" => 0]);
            }
            if ($found2a == "no") {
                array_push($newcoa, ["acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0]);
            }
            if ($found4a == "no") {
                array_push($newcoa, ["acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0]);
            }
            if ($found4b == "no") {
                array_push($newcoa, ["acctcode" => "400 200-02", "acctname" => "INTEREST INCOME - CRYPT", "debit" => 0, "credit" => 0]);
            }
            if ($found4c == "no") {
                array_push($newcoa, ["acctcode" => "400 300-01", "acctname" => "INTERMENT INCOME - ADULT", "debit" => 0, "credit" => 0]);
            }
            if ($found4d == "no") {
                array_push($newcoa, ["acctcode" => "400 400-03", "acctname" => "MISCELLANEOUS INCOME - DOCUMENTATION FEE", "debit" => 0, "credit" => 0]);
            }
            if ($found4e == "no") {
                array_push($newcoa, ["acctcode" => "400 400-08", "acctname" => "MISCELLANEOUS INCOME - INTERMENT", "debit" => 0, "credit" => 0]);
            }
            if ($found4f == "no") {
                array_push($newcoa, ["acctcode" => "400 400-14", "acctname" => "MISCELLANEOUS INCOME - INCOME FROM ULTRIMA", "debit" => 0, "credit" => 0]);
            }

            //-- From same branch CRJ
            $rs = CRJHead::select('uid', 'areaid', 'contractnumber', 'areaid')
                ->where('brcode', '=', $brcode)
                ->where('orstatus', '!=', 'CANCELLED')
                ->where('contractnumber', '!=', '')
                ->whereBetween('ordate', [$date1, $date2])
                ->get();

            //-- Loop through CRJ Data
            foreach ($rs as $row) {
                $uid = $row->uid;
                $ornumber = $row->ornumber;
                $discontract = trim($row->contractnumber);
                $areaid = trim($row->areaid);
                $accept = "yes";

                $epi = 0;
                $rsepi = SJHead::select('epi')
                    ->where('brcode', '=', $brcode)
                    ->where('contno', '=', $discontract)
                    ->orderby('uid', 'desc')
                    ->first();

                $epi = !$rsepi || is_null($rsepi->epi) ? 0 : intval($rsepi->epi);

                if ($areaid == '') {
                    $check_areaid = fin_tbl_crjlot_detail::select('areaid')
                        ->where('headuid', '=', $uid)
                        ->get();

                    if (count($check_areaid) > 0) {
                        foreach ($check_areaid as $chk) {
                            $areaid = trim($chk->areaid);
                            foreach ($exclude as $exc) {
                                $areaid1 = trim($exc->areaid);
                                if ($areaid == $areaid1) {
                                    $accept = "no";
                                    break;
                                }
                            }
                        }
                    }
                    $check_areaid = null;
                } else {
                    foreach ($exclude as $exc) {
                        $areaid1 = trim($exc->areaid);
                        if ($areaid == $areaid1) {
                            $accept = "no";
                            break;
                        }
                    }
                }

                if ($accept == "no") {
                    continue;
                }

                //-- CHECK GATHERED OR NUMBERS
                // array_push($arror, ["brcode" => $brcode, "bookcode" => $brcode, "ornumber" => $ornumber, "debit" => 0, "credit" => 0, "date1" => $date1, "date2" => $date2]);

                //-- LOT
                $crl1 = 0;
                $crl2 = 0;
                $iil1 = 0;
                $iil2 = 0;

                $piv = CRJLot::select(DB::raw("SUM(principal) as crl"), DB::raw("SUM(interest-vat) as iil"), DB::raw("SUM(vat) as eot"))
                    ->where('headuid', '=', $uid)
                    ->where('paytype', '!=', 'reserve')
                    ->get();

                if ($brcode == "004" || $brcode == "002" || $brcode == "011") {
                    $foundme = "no";

                    $chkarea = fin_tbl_crjlot_detail::select(DB::raw('RTRIM(areaid) as areaid'))
                        ->where('headuid', '=', $uid)
                        ->first();

                    if (!empty($chkarea)) {
                        $hiwa_areaid = $chkarea->areaid;
                        foreach ($type as $row) {
                            if (trim($row->AreaId) == $hiwa_areaid) {
                                $foundme = "yes";
                                break;
                            }
                        }
                    }

                    if ($foundme == "yes") {
                        $crl2 += round(floatval($piv[0]->crl), 2);
                        $iil2 += round(floatval($piv[0]->iil), 2);
                    } else {
                        $crl1 += round(floatval($piv[0]->crl), 2);
                        $iil1 += round(floatval($piv[0]->iil), 2);
                    }
                } else {
                    $crl1 += round(floatval($piv[0]->crl), 2);
                    $iil1 += round(floatval($piv[0]->iil), 2);
                }

                $eot = round(floatval($piv[0]->eot), 2);
                $totalcredit += $crl1 + $crl2 + $iil1 + $iil2 + $eot;

                foreach ($newcoa as $rowcoa) {
                    if (trim($rowcoa["acctcode"]) == "100 200-01") {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl1, 2, '.', '');
                    }
                    if (trim($rowcoa["acctcode"]) == "100 200-04" && $epi == 0) {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl2, 2, '.', '');
                    } else if (trim($rowcoa["acctcode"]) == "100 200-07" && $epi == 1) {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl2, 2, '.', '');
                    }
                    if (trim($rowcoa["acctcode"]) == "400 200-01") {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $iil1, 2, '.', '');
                    }
                    if (trim($rowcoa["acctcode"]) == "400 200-02") {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $iil2, 2, '.', '');
                    }
                    if (trim($rowcoa["acctcode"]) == "200 500-01") {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $eot, 2, '.', '');
                    }
                }

                //-- trivantage 100 200-02 -> plan/plus -> 400 200-03
                //-- trivantage gold 100 200-06
                $totalvat = 0;
                //-- CHECK GATHERED OR NUMBERS
                // foreach ($arror as $rowor) {
                //     if (trim($rowor["ornumber"]) == $ornumber) {
                //         $rowor["credit"] = floatval($rowor["credit"] + $totalcredit);
                //     }
                // }

                $query = CRJSundries::select('acctcode', 'debit', DB::raw('credit - vat as ncredit'), 'vat')
                    ->where('uid', '=', $uid)
                    ->get();

                if (count($query) > 0) {
                    foreach ($query as $row) {
                        $acctcode = trim($row->acctcode);
                        $debit = round(floatval($row->debit), 2);
                        $credit = round(floatval($row->ncredit), 2);
                        $vat = round(floatval($row->vat), 2);
                        $totaldebit += $debit;
                        $totalcredit += $credit + $vat;
                        $totalvat += $vat;
                        foreach ($newcoa as $rowcoa) {
                            if (trim($rowcoa["acctcode"]) == $acctcode) {
                                $rowcoa["debit"] = number_format(round(floatval($rowcoa["debit"]), 2) + $debit, 2, '.', '');
                                $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $credit, 2, '.', '');
                            }
                        }
                    }
                }
                foreach ($newcoa as $rowcoa) {
                    if (trim($rowcoa["acctcode"]) == "200 500-01") {
                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $totalvat, 2, '.', '');
                        break;
                    }
                }
                //-- CHECK GATHERED OR NUMBERS
                // foreach ($arror as &$rowor) {
                //     if (trim($rowor["ornumber"]) == $ornumber) {
                //         $rowor["debit"] = floatval($rowor["debit"] + $totaldebit);
                //         $rowor["credit"] = floatval($rowor["credit"] + $totalcredit);
                //     }
                // }
            }
            //-- From other branch but must be included in this book (expansion)
            $check_book = CRJHead::select('uid', 'areaid', 'ornumber', 'contractnumber')
                ->where('orstatus', '!=', 'CANCELLED')
                ->whereBetween('ordate', [$date1, $date2])
                ->whereIn('areaid', function ($subQuery) use ($brcode) {
                    $subQuery->select('areaid')
                        ->from('fin_tbl_areagpr')
                        ->where('bookcode', '=', $brcode)
                        ->where('brcode', '!=', $brcode);
                })->get();

            //-- Loop through CRJ Data using uid, Comparing areaid
            if (count($check_book) > 0) {
                foreach ($check_book as $row) {
                    $uid = $row->uid;
                    $ornumber = $row->ornumber;
                    $discontract = trim($row->contractnumber);
                    $areaid = trim($row->areaid);
                    $accept = "no";

                    $epi = 0;
                    //-- Check if contract is epi
                    $epi = SJHead::select('epi')
                        ->where('brcode', '=', $brcode)
                        ->where('contno', '=', $discontract)
                        ->orderby('uid', 'desc')
                        ->first();

                    foreach ($include as $row) {
                        $areaid1 = strtoupper(trim($row->areaid));
                        if ($areaid == $areaid1) {
                            $accept = "yes";
                            break;
                        }
                    }

                    if ($accept == "no") {
                        continue;
                    }

                    //-- principal, interest & vat (lot)
                    $crjlot_details = CRJLot::selectRaw('SUM(principal) As crl, SUM(interest-vat) As iil, SUM(vat) As eot')
                        ->where('headuid', '=', $uid)
                        ->where('paytype', '!=', 'reserve')
                        ->first();

                    $crl = round(floatval($crjlot_details->crl), 2);
                    $iil = round(floatval($crjlot_details->iil), 2);
                    $eot = round(floatval($crjlot_details->eot), 2);
                    $totalcredit += $crl + $iil + $eot;
                    foreach ($newcoa as $rowcoa) {
                        if (trim($rowcoa["acctcode"]) == "100 200-01" && $epi == 0) {
                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                        }

                        if (trim($rowcoa["acctcode"]) == "100 200-07" && $epi == 1) {
                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                        }

                        if (trim($rowcoa["acctcode"]) == "400 200-01") {
                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $iil, 2, '.', '');
                        }
                        if (trim($rowcoa["acctcode"]) == "200 500-01") {
                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $eot, 2, '.', '');
                        }
                    }
                    $totalvat = 0;
                    $query = CRJSundries::select('acctcode', 'debit', DB::raw('credit - vat as ncredit'), 'vat')
                        ->where('uid', '=', $uid)->get();

                    if (count($query) > 0) {
                        foreach ($query as $row) {
                            $acctcode = trim($row->acctcode);
                            $debit = round(floatval($row->debit), 2);
                            $credit = round(floatval($row->ncredit), 2);
                            $vat = round(floatval($row->vat), 2);
                            $totaldebit += $debit;
                            $totalcredit += $credit + $vat;
                            $totalvat += $vat;

                            foreach ($newcoa as $rowcoa) {
                                if (trim($rowcoa["acctcode"]) == $acctcode) {
                                    $rowcoa["debit"] = number_format(round(floatval($rowcoa["debit"]), 2) + $debit, 2, '.', '');
                                    $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $credit, 2, '.', '');
                                }
                            }
                        }
                    }
                    foreach ($newcoa as $rowcoa) {
                        if (trim($rowcoa["acctcode"]) == "200 500-01") {
                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $totalvat, 2, '.', '');
                            break;
                        }
                    }
                }
            }
            array_push($array_details, ["type" => "crj", "data" => $newcoa]);

            //-- SJ
            $sjdata = SalesJournalEntry::select('acctcode', 'acctname', 'debit', 'credit')
                ->where('bookcode', '=', $brcode)
                ->where('date1', '=', $date1)
                ->where('date2', '=', $date2)
                ->get();

            $arr = [];
            foreach ($sjdata as $row) {
                array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
            }
            array_push($array_details, ["type" => "sj", "data" => $arr]);
        }
        echo json_encode($array_details);
    }

    public function CremTrialBalance(Request $request)
    {
        set_time_limit(0);
        $brcode = $request->brcode;
        $dfrom = Carbon::parse($request->datefrom);
        $dto = Carbon::parse($request->dateto);

        $startdate = $dfrom->startOfMonth()->format('m/d/Y');
        $nextmonth = Carbon::parse($startdate)->addMonth()->startOfMonth()->format('m/d/Y');
        $enddate = Carbon::parse($nextmonth)->subDay()->format('m/d/Y');
        $leftdate = substr($startdate, 0, 5);

        $prevmonth = Carbon::parse($startdate)->subMonth()->format('m/d/Y');
        $nextmonth1 = Carbon::parse($prevmonth)->addMonth()->format('m/d/Y');
        $prevmonth1 = Carbon::parse($nextmonth1)->subDay()->format('m/d/Y');
        $prevyear = date("Y", strtotime("-1 month", strtotime($startdate)));
        $prevmm = date("m", strtotime("-1 month", strtotime($startdate)));
        $leftdate1 = substr($prevmonth, 0, 5);
        $startyear = Carbon::create($dfrom->year, 1, 1)->format('Y');

        $dfrom = $startdate;
        $dto = $enddate;
        $draft = "";

        $arrcrj = array();
        $arrdata = array();
        $arrtb = array();

        $getbr = DB::connection('crematory')
            ->table('lbCremUsers')
            ->select('brloc')->where('brcode', '=', $brcode)->first();

        $brname = strtoupper(trim($getbr->brloc));

        //-- Must not be empty
        $chk = DB::connection('crematory')
            ->table('fin_tbl_gl')
            ->where('brcode', '=', $brcode)
            ->first();

        if (empty($chk)) {
            return response()->json('fin_tbl_gl must not be empty!');
        }

        //-- Previous Month must be posted
        $chk2 = DB::connection('crematory')
            ->table('fin_tbl_gltrans')
            ->select('posted')
            ->whereBetween('refdate', [$prevmonth, $prevmonth1])
            ->where('brcode', '=', $brcode)
            ->where('posted', '=', 1)
            ->first();

        if (empty($chk2)) {
            if ($brcode == "902" && $prevmonth <= "2020-02-01") {
            } else {
                return response()->json("No posted data from previous month!");
            }
        }

        //-- All accounts
        $coa = DB::connection('crematory')
            ->table('lbCoA')
            ->select('acctcode', 'acctname')
            ->orderBy('acctcode')
            ->get();

        $chkposted = DB::connection('crematory')
            ->table('fin_tbl_gltrans')
            ->select('posted')
            ->whereBetween('refdate', [$startdate, $enddate])
            ->where('brcode', '=', $brcode)
            ->where('posted', '=', 1)
            ->first();

        $posted = (empty($chkposted)) ? '0' : intval($chkposted->posted);

        if ($posted == 0) {
            //-- Remove forwarded balance to next month (hps added code-12032019)
            // DB::connection('crematory')
            //     ->table('fin_tbl_gl')
            //     ->where('brcode', '=', $brcode)
            //     ->where('begbaldate', '=', $nextmonth)
            //     ->delete();
            $draft = "(DRAFT ONLY)";
        }

        $chkgl = DB::connection('crematory')
            ->table('fin_tbl_gltrans')
            ->select('uid')->where('brcode', '=', $brcode)
            ->whereBetween('refdate', [$startdate, $enddate])
            ->get();

        if (count($chkgl) >= 0) {
            $query = DB::connection('crematory')
                ->table('fin_tbl_gl')
                ->where('brcode', '=', $brcode)
                ->whereBetween('begbaldate', [$prevmonth, $prevmonth1])
                ->get();

            foreach ($query as $row) {
                $acde = trim($row->acctcode);
                $arr = explode(" ", $acde);
                $prefix = $arr[0];
                $brcde = trim($row->brcode);
                $idr = round(floatval($row->debit), 2);
                $icr = round(floatval($row->credit), 2);

                $sum = DB::connection('crematory')
                    ->table('fin_tbl_gltrans')
                    ->select(DB::raw("SUM(debit) as debit"), DB::raw("SUM(credit) as credit"))
                    ->where('brcode', '=', $brcode)
                    ->where('acctcode', '=', $acde)
                    ->whereBetween('refdate', [$prevmonth, $prevmonth1])
                    ->get();

                if ($sum) {
                    $dr = 0;
                    $cr = 0;
                } else {
                    $dr = round(floatval($sum[0]->debit), 2);
                    $cr = round(floatval($sum[0]->credit), 2);
                }

                if ($leftdate1 == "01/01" && intval($prefix) >= 400) {
                    $idr = 0;
                    $icr = 0;
                }

                $newdr = $idr + $dr;
                $newcr = $icr + $cr;

                if ($newdr > $newcr) {
                    $newdr -= $newcr;
                    $newcr = 0;
                } else if ($newcr > $newdr) {
                    $newcr -= $newdr;
                    $newdr = 0;
                } else {
                    $newcr = 0;
                    $newdr = 0;
                }

                $chkme = DB::connection('crematory')
                    ->table('fin_tbl_gl')
                    ->where('brcode', '=', $brcode)
                    ->where('brcode', '=', $brcode)
                    ->where('acctcode', '=', $acde)
                    ->where('begbaldate', '=', $startdate)
                    ->get();

                // if (empty($chkme)) {
                //     DB::connection('crematory')
                //         ->table('fin_tbl_gl')
                //         ->create([
                //             'brcode' => $brcode,
                //             'acctcode' => $acde,
                //             'debit' => $newdr,
                //             'credit' => $newcr,
                //             'begbaldate' => $startdate,
                //         ]);
                // }

            }
        }

        foreach ($coa as $row) {
            $acctcode = trim($row->acctcode);
            $acctname = trim($row->acctname);
            $normal = "debit";
            $left3 = intval(substr($acctcode, 0, 3));

            //-- Normal balance
            if ($left3 >= 200 && $left3 <= 400) {
                $normal = "credit";
            }

            //-- Beginning Balances
            // if ($prevyear==2016){
            //     $sql = "SELECT TOP (1) debit, credit FROM fin_tbl_gl WHERE brcode='$brcode' AND acctcode='$acctcode' AND begbaldate='$prevmonth'";
            // }else{
            $bb = DB::connection('crematory')
                ->table('fin_tbl_gl')
                ->select('debit', 'credit')
                ->where('brcode', '=', $brcode)
                ->where('acctcode', '=', $acctcode)
                ->where('begbaldate', '>=', $startdate)
                ->where('begbaldate', '<=', $enddate)
                ->first();

            $begbaldr = 0;
            $begbalcr = 0;

            if (!empty($bb)) {
                $begbaldr = round(floatval($bb->debit), 2);
                $begbalcr = round(floatval($bb->credit), 2);
            }

            if ($leftdate == "01/01") {
                if ($acctcode == '300 700') {
                    $tcumulative = $begbaldr - $begbalcr;
                    //-- CUMULATIVE SHARING BEGINNING FOR THE YEAR
                    $cs = DB::connection('crematory')
                        ->table('fin_cummulative_sharing')
                        ->select('actual_fromIS')
                        ->where('brcode', '=', $brcode)
                        ->whereYear('cutoffdate', $prevyear)
                        ->orderBy('uid', 'desc')
                        ->first();

                    $begbaldr = 0;
                    if ($prevyear > 2020) {
                        // $begbalcr = ($rscs->EOF)?$begbalcr:floatval($rscs->fields['actual_fromIS']-$tcumulative);
                    }
                }
                if (intval(substr($acctcode, 0, 3)) >= 400) {
                    $begbaldr = 0;
                    $begbalcr = 0;
                }
                if (intval(substr($acctcode, 0, 4)) >= 1000) {
                    $begbaldr = 0;
                    $begbalcr = 0;
                }
            }

            if ($normal == "debit") {
                $begbal = $begbaldr - $begbalcr;
            }
            if ($normal == "credit") {
                $begbal = $begbalcr - $begbaldr;
            }

            array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => $startdate, "refdoc" => "BB", "refdesc" => "BEGINNING BALANCE", "debit" => $begbaldr, "credit" => $begbalcr, "runbal" => $begbal]);

            //-- DV
            $dv = DVHead::select('tDvBody.dvnumber', 'tDvBody.acctcode', 'tDvBody.acctname', 'tDvBody.debit', 'tDvBody.credit', 'tDvHead.dvdate', 'tDvHead.particulars')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })->where('tDvHead.brcode', '=', $brcode)
                ->where('posted', '<', 2)
                ->where('cancelled', '=', 0)
                ->whereBetween('tDvHead.dvdate', [$dfrom, $dto])
                ->where('tDvBody.acctcode', '=', $acctcode)
                ->orderBy('tDvHead.dvdate')
                ->orderBy('tDvHead.dvnumber')
                ->get();

            //-- JV
            $jv = tJvDvHead::select('tJvDvHead.jvnumber', 'bookdate', 'particulars', 'tJvDvBody.debit', 'tJvDvBody.credit')
                ->leftJoin('tjvdvbody', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })->where('tJvDvHead.brcode', '=', $brcode)
                ->where('posted', '<', 2)
                ->where('cancelled', '=', 0)
                ->whereBetween('bookdate', [$dfrom, $dto])
                ->where('acctcode', '=', $acctcode)
                ->orderBy('bookdate')
                ->orderBy('tJvDvHead.jvnumber')
                ->get();

            //-- CRB
            $crb = DB::connection('tfinance')
                ->table('tdvchkdata')
                ->select('tdvchkdata.bank', 'checkdate', 'checknumber', 'checkamount', 'payee', 'acctcode', 'dvnumber', 'cancelledfrom', 'checkstatus')
                ->leftJoin('tChckBook', function ($join) {
                    $join->on('tdvchkdata.brcode', '=', 'tChckBook.brcode')
                        ->on('tdvchkdata.bank', '=', 'tChckBook.bankname');
                })
                ->where('tdvchkdata.brcode', '=', $brcode)
                ->whereBetween('checkdate', [$dfrom, $dto])
                ->where('acctcode', '=', $acctcode)
                ->orderBy('checkdate')
                ->orderBy('checknumber')
                ->get();

            //-- CRJ data
            foreach ($arrcrj as $row) {
                $disacctcde = trim($row['acctcode']);
                if ($disacctcde == $acctcode) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => $row['refdate'], "refdoc" => $row['refdoc'], "refdesc" => str($row['refdesc']), "debit" => $row['debit'], "credit" => $row['credit'], "runbal" => 0]);
                }
            }

            //-- DV data
            if (count($dv) > 0) {
                foreach ($dv as $row) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->dvdate)), "refdoc" => "DV#" . $row->dvnumber, "refdesc" => str($row->particulars), "debit" => $row->debit, "credit" => $row->credit, "runbal" => 0]);
                }
            }

            //-- JV data
            if (count($jv) > 0) {
                foreach ($jv as $row) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->bookdate)), "refdoc" => "JV#" . $row->jvnumber, "refdesc" => str($row->particulars), "debit" => $row->debit, "credit" => $row->credit, "runbal" => 0]);
                }
            }

            //-- CRB
            if (count($crb) > 0) {
                foreach ($crb as $row) {
                    $chkstat = intval($row->checkstatus);
                    $cancelfrom = is_null($row->cancelledfrom) ? "" : strtolower(trim($row->cancelledfrom));

                    if ($chkstat > 2 && $cancelfrom != "jv") {
                        continue;
                    }

                    //-- Expense / Payment
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->checkdate)), "refdoc" => "CHK#" . $row->checknumber, "refdesc" => str($row->payee), "debit" => 0, "credit" => $row->checkamount, "runbal" => 0]);

                    //-- Vouchers Payable
                    array_push($arrdata, ["acctcode" => "200 200", "acctname" => "VOUCHERS PAYABLE", "refdate" => date("m/d/Y", strtotime($row->checkdate)), "refdoc" => "CHK#" . $row->checknumber, "refdesc" => "DV#" . $row->dvnumber, "debit" => $row->checkamount, "credit" => 0, "runbal" => 0]);
                }
            }
        }

        //-- Unique codes
        $arrcdes = array();
        $sort = array();

        foreach ($arrdata as $data) {
            if (!in_array($data["acctcode"], $arrcdes)) {
                array_push($arrcdes, $data["acctcode"]);
            }
        }
        sort($arrcdes);

        //-- Sort according to code and transaction date
        foreach ($arrdata as $k => $v) {
            $sort["acctcode"][$k] = $v["acctcode"];
            $sort["refdate"][$k] = $v["refdate"];
        }

        array_multisort($sort["acctcode"], SORT_ASC, $sort["refdate"], SORT_ASC, $arrdata);

        $totaldr = 0;
        $totalcr = 0;

        foreach ($arrcdes as $head) {
            $acctcode = trim($head);
            $normal = "debit";
            $acctdr = 0;
            $acctcr = 0;
            $left3 = intval(substr($acctcode, 0, 3));
            $acctname = "";

            //-- Normal balance
            if ($left3 >= 200 && $left3 <= 400) {
                $normal = "credit";
            }

            array_push($arrtb, ["acctcode" => $acctcode, "acctname" => "", "bbdr" => '-', "bbcr" => '-', "crjdr" => '-', "crjcr" => '-', "dvdr" => '-', "dvcr" => '-', "jvdr" => '-', "jvcr" => '-', "crbdr" => '-', "crbcr" => '-', "ebdr" => '-', "ebcr" => '-']);

            foreach ($arrdata as $body) {
                $disacctcde = $body['acctcode'];

                if ($disacctcde == $acctcode) {
                    $acctname = str_replace("?", "", $body['acctname']);
                    $ref = substr($body['refdoc'], 0, 2);
                    $debit = round(floatval($body['debit']), 2);
                    $credit = round(floatval($body['credit']), 2);

                    if ($ref == "DV") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["dvdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["dvcr"]), 2) + $credit;
                                $arrtb[$i]["dvdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["dvcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "BB") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["bbdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["bbcr"]), 2) + $credit;
                                $arrtb[$i]["bbdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["bbcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "JV") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["jvdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["jvcr"]), 2) + $credit;
                                $arrtb[$i]["jvdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["jvcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "CH") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["crbdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["crbcr"]), 2) + $credit;
                                $arrtb[$i]["crbdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["crbcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["crjdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["crjcr"]), 2) + $credit;
                                $arrtb[$i]["crjdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["crjcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    }
                    $acctdr += $debit;
                    $acctcr += $credit;
                }
            }
            //    if ($acctdr!=0 || $acctcr!=0){
            if ($acctdr > $acctcr) {
                $netcr = 0;
                $netdr = $acctdr - $acctcr;
            } else {
                $netcr = $acctcr - $acctdr;
                $netdr = 0;
            }
            $totaldr += $netdr;
            $totalcr += $netcr;
            //    }
        }

        $data = ['brname' => $brname, 'draft' => $draft, 'totaldr' => $totaldr, 'totalcr' => $totalcr, 'alldata' => $arrtb];
        return response()->json($data);
    }

    public function MortuaryTrialBalance(Request $request)
    {
        set_time_limit(0);
        $brcode = $request->brcode;
        $dfrom = Carbon::parse($request->datefrom);
        $dto = Carbon::parse($request->dateto);

        $startdate = $dfrom->startOfMonth()->format('m/d/Y');
        $nextmonth = Carbon::parse($startdate)->addMonth()->startOfMonth()->format('m/d/Y');
        $enddate = Carbon::parse($nextmonth)->subDay()->format('m/d/Y');
        $leftdate = substr($startdate, 0, 5);

        $prevmonth = Carbon::parse($startdate)->subMonth()->format('m/d/Y');
        $nextmonth1 = Carbon::parse($prevmonth)->addMonth()->format('m/d/Y');
        $prevmonth1 = Carbon::parse($nextmonth1)->subDay()->format('m/d/Y');
        $prevyear = date("Y", strtotime("-1 month", strtotime($startdate)));
        $prevmm = date("m", strtotime("-1 month", strtotime($startdate)));
        $leftdate1 = substr($prevmonth, 0, 5);
        $startyear = Carbon::create($dfrom->year, 1, 1)->format('Y');

        $dfrom = $startdate;
        $dto = $enddate;
        $draft = "";

        $arrcrj = array();
        $arrdata = array();
        $arrtb = array();

        //--Location

        $getbr = DB::connection('mortuary')
            ->table('lbMortUsers')
            ->select('brloc')
            ->where('brcode', '=', $brcode)
            ->first();
        $brname = strtoupper(trim($getbr->brloc));

        //-- Previous Month must be posted
        $chk = DB::connection('mortuary')
            ->table('fin_tbl_gltrans')
            ->select('posted')
            ->whereBetween('refdate', [$prevmonth, $prevmonth1])
            ->where('brcode', '=', $brcode)
            ->where('posted', '=', 1)
            ->first();

        // if (empty($chk)) {
        //     if ($brcode == "902" && $prevmonth <= "2020-02-01") {} else {
        //         return response()->json("No posted data from previous month!");
        //     }
        // }

        //-- All accounts
        $coa = DB::connection('mortuary')
            ->table('lbCoA')
            ->select('acctcode', 'acctname')
            ->orderBy('acctcode')
            ->get();

        $chkposted = DB::connection('mortuary')
            ->table('fin_tbl_gltrans')
            ->select('posted')
            ->whereBetween('refdate', [$startdate, $enddate])
            ->where('brcode', '=', $brcode)
            ->where('posted', '=', 1)
            ->first();

        $posted = (empty($chkposted)) ? '0' : intval($chkposted->posted);

        if ($posted == 0) {
            // DB::connection('mortuary')
            //     ->table('fin_tbl_gl')
            //     ->where('brcode', '=', $brcode)
            //     ->where('begbaldate', '=', $nextmonth)
            //     ->delete();
            $draft = "(DRAFT ONLY)";
        }

        $chk2 = DB::connection('mortuary')
            ->table('fin_tbl_gltrans')
            ->whereBetween('refdate', [$startdate, $enddate])
            ->where('brcode', '=', $brcode)
            ->get();

        if (count($chk2) <= 0) {
            $query = DB::connection('mortuary')
                ->table('fin_tbl_gl')
                ->where('brcode', '=', $brcode)
                ->whereBetween('begbaldate', [$prevmonth, $prevmonth1])
                ->get();

            foreach ($query as $row) {
                $acde = trim($row->acctcode);
                $arr = explode(" ", $acde);
                $prefix = $arr[0];
                $brcde = trim($row->brcode);
                $idr = round(floatval($row->debit), 2);
                $icr = round(floatval($row->credit), 2);

                $sum = DB::connection('mortuary')
                    ->table('fin_tbl_gltrans')
                    ->select(DB::raw("SUM(debit) as debit"), DB::raw("SUM(credit) as credit"))
                    ->where('brcode', '=', $brcode)
                    ->where('acctcode', '=', $acde)
                    ->whereBetween('refdate', [$prevmonth, $prevmonth1])
                    ->get();

                if (count($sum) <= 0) {
                    $dr = 0;
                    $cr = 0;
                } else {
                    $dr = round(floatval($sum[0]->debit), 2);
                    $cr = round(floatval($sum[0]->credit), 2);
                }

                if ($leftdate1 == "01/01" && intval($prefix) >= 400) {
                    $idr = 0;
                    $icr = 0;
                }

                $newdr = $idr + $dr;
                $newcr = $icr + $cr;

                if ($newdr > $newcr) {
                    $newdr -= $newcr;
                    $newcr = 0;
                } else if ($newcr > $newdr) {
                    $newcr -= $newdr;
                    $newdr = 0;
                } else {
                    $newcr = 0;
                    $newdr = 0;
                }

                $chkme = DB::connection('mortuary')
                    ->table('fin_tbl_gl')
                    ->where('brcode', '=', $brcode)
                    ->where('acctcode', '=', $acde)
                    ->where('begbaldate', '=', $startdate)
                    ->get();

                if (count($chkme) <= 0) {
                    // DB::connection('mortuary')
                    //     ->table('fin_tbl_gl')
                    //     ->create([
                    //         'brcode' => $brcode,
                    //         'acctcode' => $acde,
                    //         'debit' => $newdr,
                    //         'credit' => $newcr,
                    //         'begbaldate' => $startdate,
                    //     ]);
                }
            }
        }
        foreach ($coa as $row) {
            $acctcode = trim($row->acctcode);
            $acctname = trim($row->acctname);
            $normal = "debit";
            $left3 = intval(substr($acctcode, 0, 3));

            //-- Normal balance
            if ($left3 >= 200 && $left3 <= 400) {
                $normal = "credit";
            }

            //-- Beginning Balances
            $bb = DB::connection('mortuary')
                ->table('fin_tbl_gl')
                ->select('debit', 'credit')
                ->where('brcode', '=', $brcode)
                ->where('acctcode', '=', $acctcode)
                ->whereBetween('begbaldate', [$startdate, $enddate])
                ->first();

            $begbaldr = 0;
            $begbalcr = 0;

            if (!empty($bb) || !is_null($bb)) {
                $begbaldr = round(floatval($bb->debit), 2);
                $begbalcr = round(floatval($bb->credit), 2);
            }

            if ($leftdate == "01/01") {
                if ($acctcode == '300 700') {
                    $tcumulative = $begbaldr - $begbalcr;

                    //-- CUMULATIVE SHARING BEGINNING FOR THE YEAR
                    $cs = DB::connection('mortuary')
                        ->table('fin_cummulative_sharing')
                        ->select('actual_fromIS')
                        ->where('brcode', '=', $brcode)
                        ->whereYear('cutoffdate', $prevyear)
                        ->orderBy('uid', 'desc')
                        ->first();

                    $begbaldr = 0;
                    if ($prevyear > 2020) {
                        $begbalcr = (empty($cs)) ? $begbalcr : floatval($cs->actual_fromIS - $tcumulative);
                    }
                }
                if (intval(substr($acctcode, 0, 3)) >= 400) {
                    $begbaldr = 0;
                    $begbalcr = 0;
                }
            }
            if ($normal == "debit") {
                $begbal = $begbaldr - $begbalcr;
            }
            if ($normal == "credit") {
                $begbal = $begbalcr - $begbaldr;
            }

            array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => $startdate, "refdoc" => "BB", "refdesc" => "BEGINNING BALANCE", "debit" => $begbaldr, "credit" => $begbalcr, "runbal" => $begbal]);

            //-- SJ
            $sj = DB::connection('mortuary')
                ->table('tbl_tSjBody')
                ->select('acctcode', 'acctname', DB::raw("SUM(debit) as dr"), DB::raw("SUM(debit) as cr"))
                ->where('brcode', '=', $brcode)
                ->where('acctcode', '=', $acctcode)
                ->whereDate('datefrom', $dfrom)
                ->whereDate('dateto', $dto)
                ->groupBy('acctcode', 'acctname')
                ->get();

            //-- DV
            $dv = DVHead::select('tDvBody.dvnumber', 'tDvBody.acctcode', 'tDvBody.acctname', 'tDvBody.debit', 'tDvBody.credit', 'tDvHead.dvdate', 'tDvHead.particulars')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })->where('tDvHead.brcode', '=', $brcode)
                ->where('posted', '<', 2)
                ->where('cancelled', '=', 0)
                ->whereBetween('tDvHead.dvdate', [$dfrom, $dto])
                ->where('tDvBody.acctcode', '=', $acctcode)
                ->orderBy('tDvHead.dvdate')
                ->orderBy('tDvHead.dvnumber')
                ->get();

            //-- JV
            $jv = tJvDvHead::select('tJvDvHead.jvnumber', 'bookdate', 'particulars', 'tJvDvBody.debit', 'tJvDvBody.credit')
                ->leftJoin('tjvdvbody', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })->where('tJvDvHead.brcode', '=', $brcode)
                ->where('posted', '<', 2)
                ->where('cancelled', '=', 0)
                ->whereBetween('bookdate', [$dfrom, $dto])
                ->where('acctcode', '=', $acctcode)
                ->orderBy('bookdate')
                ->orderBy('tJvDvHead.jvnumber')
                ->get();

            //-- CRB
            $crb = DB::connection('tfinance')
                ->table('tdvchkdata')
                ->select('tdvchkdata.bank', 'checkdate', 'checknumber', 'checkamount', 'payee', 'acctcode', 'dvnumber', 'cancelledfrom', 'cancelledon', 'checkstatus')
                ->leftJoin('tChckBook', function ($join) {
                    $join->on('tdvchkdata.brcode', '=', 'tChckBook.brcode')
                        ->on('tdvchkdata.bank', '=', 'tChckBook.bankname');
                })
                ->where('tdvchkdata.brcode', '=', $brcode)
                ->whereBetween('checkdate', [$dfrom, $dto])
                ->where('acctcode', '=', $acctcode)
                ->orderBy('checkdate')
                ->orderBy('checknumber')
                ->get();

            //-- SJ data
            if (count($sj) > 0) {
                foreach ($sj as $row) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => "", "refdoc" => "SJ#", "refdesc" => "Sales Journal", "debit" => $row->dr, "credit" => $row->cr, "runbal" => 0]);

                    if ($acctcode == "100 200-01" && $row->dr > 0) {
                        $referral_entry = floatval($row->dr * 0.20);

                        array_push($arrdata, ["acctcode" => "500 100-55", "acctname" => "REFERRAL EXPENSE", "refdate" => "", "refdoc" => "SJ#", "refdesc" => "Sales Journal", "debit" => $referral_entry, "credit" => 0, "runbal" => 0]);

                        array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => "", "refdoc" => "SJ#", "refdesc" => "Sales Journal", "debit" => 0, "credit" => $referral_entry, "runbal" => 0]);
                    }
                }
            }

            //-- CRJ
            foreach ($arrcrj as $row) {
                $disacctcde = trim($row['acctcode']);
                if ($disacctcde == $acctcode) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => $row['refdate'], "refdoc" => $row['refdoc'], "refdesc" => $row['refdesc'], "debit" => $row['debit'], "credit" => $row['credit'], "runbal" => 0]);
                }
            }

            //-- DV data
            if (count($dv) > 0) {
                foreach ($dv as $row) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->dvdate)), "refdoc" => "DV#" . $row->dvnumber, "refdesc" => $row->particulars, "debit" => $row->debit, "credit" => $row->credit, "runbal" => 0]);
                }
            }

            //-- JV data
            if (count($jv) > 0) {
                foreach ($jv as $row) {
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->bookdate)), "refdoc" => "JV#" . $row->jvnumber, "refdesc" => $row->particulars, "debit" => $row->debit, "credit" => $row->credit, "runbal" => 0]);
                }
            }

            //-- CRB
            if (count($crb) > 0) {
                foreach ($crb as $row) {
                    $chkstat = intval($row->checkstatus);
                    $cancelledon = is_null($row->cancelledon) ? date("m/d/Y", strtotime("1/1/2999")) : date("m/d/Y", strtotime($row->cancelledon));
                    $cancelfrom = is_null($row->cancelledfrom) ? "" : strtolower(trim($row->cancelledfrom));

                    if ($chkstat > 2 && $cancelfrom != "jv") {
                        continue;
                    }

                    //-- Expense / Payment
                    array_push($arrdata, ["acctcode" => $acctcode, "acctname" => $acctname, "refdate" => date("m/d/Y", strtotime($row->checkdate)), "refdoc" => "CHK#" . $row->checknumber, "refdesc" => $row->payee, "debit" => 0, "credit" => $row->checkamount, "runbal" => 0]);
                    //-- Vouchers Payable
                    array_push($arrdata, ["acctcode" => "200 100", "acctname" => "VOUCHERS PAYABLE", "refdate" => date("m/d/Y", strtotime($row->checkdate)), "refdoc" => "CHK#" . $row->checknumber, "refdesc" => "DV#" . $row->dvnumber, "debit" => $row->checkamount, "credit" => 0, "runbal" => 0]);
                }
            }
        }

        //-- Unique codes
        $arrcdes = array();
        foreach ($arrdata as $data) {
            if (!in_array($data["acctcode"], $arrcdes)) {
                array_push($arrcdes, $data["acctcode"]);
            }
        }
        sort($arrcdes);

        //-- Sort according to code and transaction date
        $sort = array();
        foreach ($arrdata as $k => $v) {
            $sort["acctcode"][$k] = $v["acctcode"];
            $sort["refdate"][$k] = $v["refdate"];
        }
        array_multisort($sort["acctcode"], SORT_ASC, $sort["refdate"], SORT_ASC, $arrdata);

        $totaldr = 0;
        $totalcr = 0;

        foreach ($arrcdes as $head) {
            $acctcode = trim($head);
            $normal = "debit";
            $acctdr = 0;
            $acctcr = 0;
            $left3 = intval(substr($acctcode, 0, 3));
            $acctname = "";

            //-- Normal balance
            if ($left3 >= 200 && $left3 <= 400) {
                $normal = "credit";
            }

            array_push($arrtb, ["acctcode" => $acctcode, "acctname" => "", "bbdr" => '-', "bbcr" => '-', "sjdr" => '-', "sjcr" => '-', "crjdr" => '-', "crjcr" => '-', "dvdr" => '-', "dvcr" => '-', "jvdr" => '-', "jvcr" => '-', "crbdr" => '-', "crbcr" => '-', "ebdr" => '-', "ebcr" => '-']);

            foreach ($arrdata as $body) {
                $disacctcde = $body['acctcode'];
                if ($disacctcde == $acctcode) {
                    $acctname = str_replace("?", "", $body['acctname']);
                    $ref = substr($body['refdoc'], 0, 2);
                    $debit = round(floatval($body['debit']), 2);
                    $credit = round(floatval($body['credit']), 2);

                    if ($ref == "SJ") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["sjdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["sjcr"]), 2) + $credit;
                                $arrtb[$i]["sjdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["sjcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "DV") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["dvdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["dvcr"]), 2) + $credit;
                                $arrtb[$i]["dvdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["dvcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "BB") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["bbdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["bbcr"]), 2) + $credit;
                                $arrtb[$i]["bbdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["bbcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else if ($ref == "JV") {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["jvdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["jvcr"]), 2) + $credit;
                                $arrtb[$i]["jvdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["jvcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    } else {
                        for ($i = 0; $i < count($arrtb); $i++) {
                            $arracctcode = trim($arrtb[$i]["acctcode"]);
                            if ($arracctcode == $acctcode) {
                                $newdr = round(floatval($arrtb[$i]["crjdr"]), 2) + $debit;
                                $newcr = round(floatval($arrtb[$i]["crjcr"]), 2) + $credit;
                                $arrtb[$i]["crjdr"] = ($newdr == 0) ? '-' : $newdr;
                                $arrtb[$i]["crjcr"] = ($newcr == 0) ? '-' : $newcr;
                                $arrtb[$i]["acctname"] = $acctname;
                            }
                        }
                    }
                    $acctdr += $debit;
                    $acctcr += $credit;
                }
            }
            //    if ($acctdr!=0 || $acctcr!=0){
            if ($acctdr > $acctcr) {
                $netcr = 0;
                $netdr = $acctdr - $acctcr;
            } else {
                $netcr = $acctcr - $acctdr;
                $netdr = 0;
            }
            $totaldr += $netdr;
            $totalcr += $netcr;
            //    }
        }

        $data = ['brname' => $brname, 'draft' => $draft, 'totaldr' => $totaldr, 'totalcr' => $totalcr, 'alldata' => $arrtb];
        return response()->json($data);
    }

    public function getDVSumWhereNotInDetail(object $data)
    {

        $dv_details = DVHead::select(DB::raw("SUM(tDvBody.debit) as debit"), DB::raw("SUM(tDvBody.credit) as credit"))
            ->leftJoin('tDvBody', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
            })->where('tDvHead.dvnumber', '=', $data->dvnumber)
            ->where('tDvHead.brcode', '=', $data->brcode)
            ->whereNotIn('tDvHead.dvnumber', function ($query) use ($data) {
                $query->select(DB::raw('DISTINCT dvnumber'))
                    ->from('tdvbodydetail')
                    ->where('brcode', $data->brcode)
                    ->whereIn('dvnumber', function ($subQuery) use ($data) {
                        $subQuery->select('dvnumber')
                            ->from('tdvhead')
                            ->where('cancelled', 0)
                            ->where('brcode', $data->brcode)
                            ->whereBetween('dvdate', [$data->date1, $data->date2]);
                    });
            })->first();

        return (object) ['with_data' => !is_null($dv_details), 'debit' => $dv_details->debit, 'credit' => $dv_details->credit];
    }

    public function getDVSum(object $data)
    {
        $dv_details = DVHead::select(DB::raw("SUM(tdvbodydetail.debit) as debit"), DB::raw("SUM(tdvbodydetail.credit) as credit"))
            ->leftJoin('tdvbodydetail', function ($join) {
                $join->on('tDvHead.brcode', '=', 'tdvbodydetail.brcode')
                    ->on('tDvHead.dvnumber', '=', 'tdvbodydetail.dvnumber');
            })->where('tDvHead.brcode', '=', $data->brcode)
            ->where('tdvhead.dvnumber', '=', $data->dvnumber)
            ->first();

        return (object) ['with_data' => !is_null($dv_details), 'debit' => $dv_details->debit, 'credit' => $dv_details->credit];
    }

    public function getJVSumWhereNotInDetail(object $data)
    {

        $details = tJvDvHead::select(DB::raw("SUM(tjvdvbody.debit) as debit"), DB::raw("SUM(tjvdvbody.credit) as credit"))
            ->leftJoin('tjvdvbody', function ($join) {
                $join->on('tjvdvhead.brcode', '=', 'tjvdvbody.brcode')
                    ->on('tjvdvhead.jvnumber', '=', 'tjvdvbody.jvnumber');
            })->where('tjvdvhead.jvnumber', '=', $data->jvnumber)
            ->where('tjvdvhead.brcode', $data->brcode)
            ->whereNotIn('tjvdvhead.jvnumber', function ($query) use ($data) {
                $query->select(DB::raw('DISTINCT jvnumber'))
                    ->from('tjvdvbodydetail')
                    ->where('brcode', $data->brcode)
                    ->whereIn('jvnumber', function ($subQuery) use ($data) {
                        $subQuery->select('jvnumber')
                            ->from('tjvdvhead')
                            ->where('cancelled', 0)
                            ->where('brcode', $data->brcode)
                            ->whereBetween('bookdate', [$data->date1, $data->date2]);
                    });
            })->first();

        return (object) ['debit' => $details->debit, 'credit' => $details->credit];
    }

    public function getJVSum(object $data)
    {
        $details = tJvDvHead::select(DB::raw("SUM(tjvdvbodydetail.debit) as debit"), DB::raw("SUM(tjvdvbodydetail.credit) as credit"))
            ->leftJoin('tjvdvbodydetail', function ($join) {
                $join->on('tjvdvhead.brcode', '=', 'tjvdvbodydetail.brcode')
                    ->on('tjvdvhead.jvnumber', '=', 'tjvdvbodydetail.jvnumber');
            })->where('tjvdvhead.jvnumber', '=', $data->jvnumber)
            ->where('tjvdvhead.brcode', '=', $data->brcode)->first();

        return (object) ['debit' => $details->debit, 'credit' => $details->credit];
    }

    public function getCRJData(object $data)
    {
        $details = CRJHead::select('acctcode', 'acctname', 'debit', 'credit')
            ->leftJoin('tcrjbody', function ($join) {
                $join->on('tcrjhead.brcode', '=', 'tcrjbody.brcode')
                    ->on('tcrjhead.crjnumber', '=', 'tcrjbody.crjnumber');
            })->where('tcrjhead.brcode', '=', $data->brcode)
            ->where('tcrjhead.datefrom', '=', $data->date1)
            ->where('tcrjhead.dateto', '=', $data->date2)
            ->get();

        return (object) $details;
    }

    public function getSJData(object $data)
    {
        $details = SJHead::select('acctcode', 'acctname', 'debit', 'credit')
            ->leftJoin('tsjbody', function ($join) {
                $join->on('tsjhead.brcode', '=', 'tsjbody.brcode')
                    ->on('tsjhead.sjnumber', '=', 'tsjbody.sjnumber');
            })->where('tsjhead.brcode', '=', $data->brcode)
            ->where('tsjhead.datefrom', '=', $data->date1)
            ->where('tsjhead.dateto', '=', $data->date2)
            ->get();

        return (object) $details;
    }

    public function unpost(Request $request)
    {
        $brcode = trim($request->brcode);
        $trans = trim($request->trans);
        $company = trim($request->company);
        $cutoffdate = Carbon::parse($request->cutoffdate)->startOfMonth()->toDateString();
        $nextcutoffdate = Carbon::parse($cutoffdate)->addMonth()->startOfMonth()->format('Y-m-d');
        $enddate = Carbon::parse($nextcutoffdate)->subDay()->format('Y-m-d');

        if ($trans == 'unpost') {
            if ($company == "CREMATORY") {
                try {
                    DB::transaction(function () use ($brcode, $nextcutoffdate, $cutoffdate) {
                        // DB::connection('crematory')
                        //     ->table('fin_tbl_gl')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('begbaldate', '>=', $nextcutoffdate)
                        //     ->delete();

                        // DB::connection('crematory')
                        //     ->table('fin_tbl_gltrans')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('refdate', '>=', $cutoffdate)
                        //     ->delete();
                    });
                    return response()->json(['message' => 'Branch code ' . $brcode . ' with cutoffdate ' . $cutoffdate . ' successfully unposted!']);
                } catch (\Exception $e) {
                    return response()->json(['message' => $e->getMessage()], 400);
                }
            } else if ($company == "MORTUARY") {
                try {
                    DB::transaction(function () use ($brcode, $nextcutoffdate, $cutoffdate) {
                        // DB::connection('mortuary')
                        //     ->table('fin_tbl_gl')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('begbaldate', '>=', $nextcutoffdate)
                        //     ->delete();

                        // DB::connection('mortuary')
                        //     ->table('fin_tbl_gltrans')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('refdate', '>=', $cutoffdate)
                        //     ->delete();
                    });

                    return response()->json(['message' => 'Branch code ' . $brcode . ' with cutoffdate ' . $cutoffdate . ' successfully unposted!']);
                } catch (\Exception $e) {
                    return response()->json(['message' => $e->getMessage()], 400);
                }
            } else {
                try {
                    DB::transaction(function () use ($brcode, $nextcutoffdate, $cutoffdate) {
                        // DB::connection('tfinance')
                        //     ->table('tfin_gl')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('cutoffdate', '=', $nextcutoffdate)
                        //     ->update([
                        //         'remarks' => '',
                        //     ]);

                        // DB::connection('tfinance')
                        //     ->table('tfin_gltrans')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('cutoffdate', '=', $cutoffdate)
                        //     ->update([
                        //         'posted' => 0,
                        //     ]);

                        // DB::connection('tfinance')
                        //     ->table('tfin_vp_sched')
                        //     ->where('brcode', '=', $brcode)
                        //     ->where('cutoffdate', '=', $cutoffdate)
                        //     ->delete();
                    });
                    return response()->json(['message' => 'Branch code ' . $brcode . ' with cutoffdate ' . $cutoffdate . ' successfully unposted!']);
                } catch (\Exception $e) {
                    return response()->json(['message' => $e->getMessage()], 400);
                }
            }
        }
    }

    public function print($brcode, $eoy, $datefrom, $dateto)
    {
        try {
            // Passed data
            $brcode = trim($brcode);
            $eoy = trim($eoy);
            $from = Carbon::parse($datefrom);
            $to = Carbon::parse($dateto);

            $date1 = $from->startOfMonth()->format("m/d/Y");
            $date2 = $to->endOfMonth()->format("m/d/Y");
            $date3 = date('m/d/Y', strtotime('-1 month', strtotime($date1)));
            $month = $from->month;
            $year = $from->year;
            $exclude_jv = "";

            $arr = array();
            $newcoa = array();
            $arr_err = array();
            $array_details = array();

            if ($brcode == "001") {
                return "errorHead Office?";
            }


            //-- Update areaid if empty
            $update = CRJHead::select('fin_tbl_crjhead.contractnumber', 'fin_tbl_crjhead.brcode', 'fin_tbl_crjhead.contractnumber', 'fin_tbl_crjlot_detail.areaid', 'fin_tbl_crjhead.ornumber')
                ->leftJoin('fin_tbl_crjlot_detail', 'fin_tbl_crjhead.contractnumber', '=', 'fin_tbl_crjlot_detail.contractnumber')

                ->where('fin_tbl_crjhead.brcode', '=', $brcode)
                ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                ->where('fin_tbl_crjhead.contractnumber', '!=', "")
                ->where('fin_tbl_crjlot_detail.areaid', '!=', "")
                ->where(function ($query) {
                    $query->whereNull('fin_tbl_crjhead.areaid')
                        ->orWhere('fin_tbl_crjhead.areaid', '');
                })
                ->orderBy('fin_tbl_crjhead.contractnumber')
                ->distinct()
                ->limit(10) //hide limit
                ->get();

            if (count($update) > 0) {
                foreach ($update as $recarea) {
                    $xbrcode = trim($recarea->brcode);
                    $xcontno = trim($recarea->contno);
                    $xareaid = trim($recarea->areaid);
                    $xornumber = trim($recarea->ornumber);

                    // CRJHead::where(['brcode', '=', $xbrcode], ['contractnumber', '=', $xcontno], ['ornumber', '=', $xornumber])
                    //->update([
                    //     'areaid' => $xareaid,
                    // ]);
                }
            }

            //-- Previous month's transaction must be posted
            if ($date1 != "01/01/2017") {
                $exist = TFINGeneralLedger::where([['brcode', '=', $brcode], ['cutoffdate', '=', $date3]])->first();

                if (empty($exist)) {
                    $exist2 = TFINGeneralLedger::select('brcode')->where([['brcode', '=', $brcode], ['cutoffdate', '<', $date1]])->first();
                    if (count($exist2) >= 0) {
                        echo "~error: Previous month transactions not yet posted.";
                        exit();
                    }
                }
            }

            //-- removing pre-posted record
            $prepost = TFINGLTrans::select('posted')
                ->where([['posted', '=', 1], ['brcode', '=', $brcode], ['cutoffdate', '=', $date1]])
                ->first();

            if (empty($prepost)) {
                // TFINGLTrans::where([['brcode', $brcode], ['cutoffdate', $date1]])->delete();

                $prepost_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";

                // tJvDvHead::where('brcode', $brcode)
                //     ->whereIn('jvnumber', $prepost_jv)
                //     ->delete();

                // tJvDvBody::where('brcode', $brcode)
                //     ->whereIn('jvnumber', $prepost_jv)
                //     ->delete();

                // tJvDvBodyDetail::where('brcode', $brcode)
                //     ->whereIn('jvnumber', $prepost_jv)
                //     ->delete();
            }

            //-- Chart of Accounts
            $coa = LBCoa::select('acctcode', 'acctname')->orderBy('acctcode')->distinct()->get();
            $arr1 = [];

            foreach ($coa as $row) {
                $acctcode = trim($row->acctcode);
                $acctname = trim($row->acctname);

                $bb = TFINGeneralLedger::selectRaw('SUM(debit) as dr, SUM(credit) as cr')->where([
                    ['brcode', $brcode],
                    ['cutoffdate', $date1],
                    ['acctcode', $acctcode],
                ])->get();

                if (count($bb) > 0) {
                    $dr = is_null($bb[0]->dr) ? 0 : round(floatval($bb[0]->dr), 2);
                    $cr = is_null($bb[0]->cr) ? 0 : round(floatval($bb[0]->cr), 2);

                    if ($month == 1) {
                        //not used
                        // $xacctcode = intval(substr($acctcode, 0, 2));
                        // $yacctcode = intval(substr($acctcode, 0, 4));

                        $aacctcode = trim(substr($acctcode, 0, 7));
                        $bacctcode = trim(substr($acctcode, 0, 8));
                        $prev_year = intval($year - 1);
                        $myjv = $prev_year . "-12";
                        $date3 = $prev_year . "-12-1";

                        if ($aacctcode == '100 900' || $bacctcode == '200 1000') {

                            $ownjv = $prev_year . "-12-204";
                            $adv = tJvDvBody::selectRaw('SUM(debit) as adr, SUM(credit) as acr')->where([
                                ['brcode', $brcode],
                                ['jvnumber', $ownjv],
                                ['acctcode', $acctcode],
                            ])->get();

                            if (count($adv) > 0) {
                                $dr += is_null($adv->adr) ? 0 : round(floatval($adv->adr), 2);
                                $cr += is_null($adv->acr) ? 0 : round(floatval($adv->acr), 2);
                            }
                        }

                        if ($aacctcode == '300 700') {
                            $ownjv2 = $prev_year . "-12-203";
                            $ownjv3 = $prev_year . "-12-204";

                            if ($brcode == "018" || $brcode == "002" || $brcode == "019") {
                                $adv = tJvDvBody::selectRaw('SUM(debit) as adr, SUM(credit) as acr')->where([
                                    ['brcode', $brcode],
                                    ['acctcode', $aacctcode],
                                ])->whereIn('jvnumber', [$ownjv3, $ownjv2])
                                    ->get();

                                if (count($adv) > 0) {
                                    $deb = is_null($adv->adr) ? 0 : round(floatval($adv->adr), 2);
                                    $cre = is_null($adv->acr) ? 0 : round(floatval($adv->acr), 2);

                                    $deb = $deb - $cre;
                                    $dr += $deb;
                                    $cr += $deb;
                                }
                                $adv = null;
                            } else {
                                $adv = tJvDvBody::selectRaw('SUM(debit) as adr, SUM(credit) as acr')->where([
                                    ['brcode', $brcode],
                                    ['jvnumber', $ownjv2],
                                    ['acctcode', $aacctcode],
                                ])->get();

                                if (count($adv) > 0) {
                                    $deb = is_null($adv->adr) ? 0 : round(floatval($adv->adr), 2);
                                    $cre = is_null($adv->acr) ? 0 : round(floatval($adv->acr), 2);

                                    if ($deb > 0) {
                                        $cre -= $deb;
                                        $deb = 0;
                                    }
                                    $dr += $deb;
                                    $cr += $cre;
                                }
                            }
                        }
                    }
                    array_push($arr1, ["acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => $dr, "credit" => $cr]);
                } else {
                    array_push($arr1, ["acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => 0, "credit" => 0]);
                }
            }
            array_push($array_details, ["type" => "coa", "data" => $arr1]);

            // -- Check for disbalanced entries
            // -- DV
            $chk = DVHead::select('brcode', 'dvnumber')->where([
                ['cancelled', 0],
                ['brcode', $brcode],
            ])->whereBetween('dvdate', [$date1, $date2])
                ->orderBy('dvnumber')
                ->distinct()
                ->get();

            foreach ($chk as $row) {
                if (!is_null($row->dvnumber)) {
                    $row->date1 = $date1;
                    $row->date2 = $date2;
                    $sum_of_dv_not_in_detail = $this->getDVSumWhereNotInDetail($row);
                    $sum_of_dv = $this->getDVSum($row);

                    //not detailed
                    if ($sum_of_dv_not_in_detail->with_data) {
                        array_push($arr_err, [
                            'chkno' => "DV# " . $row->dvnumber,
                            "from" => "dvbody",
                            "debit" => round(floatval($sum_of_dv_not_in_detail->debit)),
                            "credit" => round(floatval($sum_of_dv_not_in_detail->credit)),
                        ]);

                        if (round($sum_of_dv_not_in_detail->debit, 2) != round($sum_of_dv_not_in_detail->credit, 2)) {
                            echo json_encode($arr_err);
                            exit();
                        }
                    }

                    //not detailed
                    if ($sum_of_dv->with_data) {
                        array_push($arr_err, [
                            'chkno' => "DV# " . $row->dvnumber,
                            "from" => "dvbody",
                            "debit" => round(floatval($sum_of_dv->debit)),
                            "credit" => round(floatval($sum_of_dv->credit)),
                        ]);

                        if (round($sum_of_dv->debit, 2) != round($sum_of_dv->credit, 2)) {
                            echo json_encode($arr_err);
                            exit();
                        }
                    }
                }
            }

            //-- JV
            $check_jv = tJvDvHead::select('jvnumber', 'brcode')->where([
                ['cancelled', '=', 0],
                ['brcode', $brcode],
            ])->whereBetween('bookdate', [$date1, $date2])
                ->orderBy('jvnumber')
                ->distinct()
                ->get();

            foreach ($check_jv as $jv) {
                if (!is_null($jv->jvnumber)) {
                    $jv->date1 = $date1;
                    $jv->date2 = $date2;
                    $sum_of_jv_not_in_detail = $this->getJVSumWhereNotInDetail($jv);
                    $sum_of_jv = $this->getJVSum($jv);

                    array_push($arr_err, ['chkno' => "JV# " . $jv->jvnumber, "from" => "jvdvbody", "debit" => $sum_of_jv_not_in_detail->debit, "credit" => $sum_of_jv_not_in_detail->credit]);

                    if (round($sum_of_jv_not_in_detail->debit, 2) != round($sum_of_jv_not_in_detail->credit, 2)) {
                        echo json_encode($arr_err);
                        exit();
                    }

                    array_push($arr_err, ['chkno' => "JV# " . $jv->jvnumber, "from" => "jvdvbodydetail", "debit" => $sum_of_jv->debit, "credit" => $sum_of_jv->credit]);

                    if (round($sum_of_jv->debit, 2) != round($sum_of_jv->credit, 2)) {
                        if ($sum_of_jv->debit == 0) {
                            $bal = tJvDvBody::select('acctcode', 'acctname', 'debit', 'credit')
                                ->where([
                                    ['debit', '=', 0],
                                    ['brcode', '=', $brcode],
                                    ['jvnumber', '=', $jv->jvnumber],
                                ])->first();

                            $data_to_insert = (array)
                            [
                                'brcode' => $brcode,
                                'jvnumber' => $jv->jvnumber,
                                'taxpayer' => " ",
                                'tin' => " ",
                                'gross' => 0,
                            ];

                            // tJvDvBodyDetail::create($data_to_insert + [
                            //     'acctcode' => $bal->acctcode, 'acctname' => $bal->acctname,
                            //     'debit' => round(floatval($bal->debit)),
                            //     'credit' => round(floatval($bal->credit)),
                            // ]);
                        }

                        if ($sum_of_jv->credit == 0) {
                            // tJvDvBody::select('acctcode', 'acctname', 'debit', 'credit', )
                            //     ->where('credit', '=', 0)
                            //     ->where('brcode', '=', $brcode)
                            //     ->where('jvnumber', '=', $jv->jvnumber)
                            //     ->first();

                            // tJvDvBodyDetail::create($data_to_insert + [
                            //     'acctcode' => $bal->acctcode, 'acctname' => $bal->acctname,
                            //     'debit' => round(floatval($bal->debit)),
                            //     'credit' => round(floatval($bal->credit)),
                            // ]);
                        }
                        if ($sum_of_jv->debit != 0 && $sum_of_jv->credit != 0) {
                            echo json_encode($arr_err);
                            exit();
                        }
                    }
                }
            }

            //-- DV
            //-- 1
            $dv1 = DVHead::select('tDvHead.dvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tDvBody.acctcode', 'tDvBody.acctname', 'tDvBody.debit', 'tDvBody.credit')
                ->leftJoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })->where('tDvHead.brcode', '=', $brcode)
                ->whereBetween('dvdate', [$date1, $date2])
                ->where('tDvHead.dvnumber', '!=', '')
                ->whereNotIn('tDvHead.dvnumber', function ($query) use ($brcode, $date1, $date2) {
                    $query->select(DB::raw('DISTINCT dvnumber'))
                        ->from('tdvbodydetail')
                        ->where('brcode', $brcode)
                        ->whereIn('dvnumber', function ($subQuery) use ($brcode, $date1, $date2) {
                            $subQuery->select('dvnumber')
                                ->from('tdvhead')
                                ->where('brcode', $brcode)
                                ->whereBetween('dvdate', [$date1, $date2]);
                        });
                })->orderBy('tDvBody.acctcode')
                ->get();

            $arr = [];
            if (!empty($dv1)) {
                foreach ($dv1 as $row) {
                    if (intval($row->cancelled == 1) && is_null($row->canceldate)) {
                        continue;
                    }

                    $canceldate = date("m/d/Y", strtotime($row->canceldate));
                    if (intval($row->cancelled == 1) && $canceldate >= $date1 && $canceldate <= $date2) {
                        continue;
                    }

                    if ($row->debit != 0 || $row->credit != 0) {
                        array_push($arr, ["dvno" => $row->dvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                    }
                }
                array_push($array_details, ["type" => "dv1", "data" => $arr]);
            }

            //-- 2
            $dv2 = DVHead::select('tDvHead.dvnumber', 'tDvHead.cancelled', 'tDvHead.canceldate', 'tdvbodydetail.debit', 'tdvbodydetail.credit', 'tdvbodydetail.acctcode', 'tdvbodydetail.acctname')
                ->leftJoin('tdvbodydetail', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tdvbodydetail.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tdvbodydetail.dvnumber');
                })->where('tDvHead.brcode', '=', $brcode)
                ->whereBetween('dvdate', [$date1, $date2])
                ->get();

            $arr = [];
            if (!empty($dv2)) {
                foreach ($dv2 as $row) {
                    if (!is_null($row->dvnumber)) {
                        if (intval($row->cancelled == 1) && is_null($row->canceldate)) {
                            continue;
                        }

                        $canceldate = date("m/d/Y", strtotime($row->canceldate));
                        if (intval($row->cancelled == 1) && $canceldate >= $date1 && $canceldate <= $date2) {
                            continue;
                        }

                        if ($row->debit != 0 || $row->credit != 0) {
                            array_push($arr, ["dvno" => $row->dvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                        }
                    }
                }
            }
            array_push($array_details, ["type" => "dv2", "data" => $arr]);

            //-- JV1
            $arr = [];
            if ($month == 12 && $eoy == "no1") { //-- Exclude final jv (for closing of IS entries)
                $exclude_jv = "'" . $year . "-12-204'";
            } else if ($month == 12 && $eoy == "no") { //-- Exclude final jv (for closing of IS entries)
                if ($year <= 2017) {
                    if ($brcode == "010") {
                        $exclude_jv = "'" . $year . "-12-58', '" . $year . "-12-59', '" . $year . "-12-60'";
                    } else {
                        $exclude_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
                    }
                } else {
                    $exclude_jv = "'" . $year . "-12-201', '" . $year . "-12-202', '" . $year . "-12-203', '" . $year . "-12-204'";
                }
            } else {
                $exclude_jv = "'1901-01-01'";
            }

            //-- 1
            $jv = tJvDvHead::select('tJvDvHead.brcode', 'tJvDvHead.jvnumber', 'tJvDvHead.bookdate', 'tJvDvHead.cancelled', 'tJvDvBody.acctcode', 'tJvDvBody.acctname', 'tJvDvBody.debit', 'tJvDvBody.credit')
                ->leftJoin('tJvDvBody', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })->where('tJvDvHead.cancelled', 0)
                ->where('tJvDvHead.brcode', $brcode)
                ->whereBetween('tJvDvHead.bookdate', [$date1, $date2])
                ->whereNotIn('tJvDvHead.jvnumber', function ($subQuery) use ($brcode) {
                    $subQuery->select('jvnumber')
                        ->from('tJvDvBodyDetail')
                        ->where('brcode', $brcode);
                })
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->limit(10) //remove limit
                ->get();

            $arr = [];
            foreach ($jv as $row) {
                if (!is_null($row->jvnumber)) {
                    array_push($arr, ["jvno" => $row->jvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
            }

            array_push($array_details, ["type" => "jv1", "data" => $arr]);

            //-- 2
            $arr = [];
            $jvdv2 = tJvDvHead::select('tJvDvHead.brcode', 'tJvDvHead.jvnumber', 'tJvDvHead.bookdate', 'tJvDvHead.cancelled', 'tJvDvBodyDetail.acctcode', 'tJvDvBodyDetail.acctname', 'tJvDvBodyDetail.debit', 'tJvDvBodyDetail.credit')
                ->leftJoin('tJvDvBodyDetail', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBodyDetail.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBodyDetail.jvnumber');
                })
                ->where('tJvDvHead.cancelled', 0)
                ->where('tJvDvHead.brcode', $brcode)
                ->whereBetween('tJvDvHead.bookdate', [$date1, $date2])
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->get();

            foreach ($jvdv2 as $row) {
                if (!is_null($row->jvnumber)) {
                    if ($row->debit != 0 || $row->credit != 0) {
                        array_push($arr, ["jvno" => $row->jvnumber, "acctcode" => $row->acctcode, "acctname" => $row->acctname, "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                    }
                }
            }
            array_push($array_details, ["type" => "jv2", "data" => $arr]);

            //-- CRB
            if ($brcode == "011") {
                $crb = DVCheckData::select('bankname', 'acctcode', 'checkdate', 'checknumber', 'checkamount', 'checkstatus', 'cancelledfrom')
                    ->leftJoin('tchckbook', function ($join) {
                        $join->on('tdvchkdata.bank', '=', 'tchckbook.bankname')
                            ->on('tdvchkdata.brcode', '=', 'tchckbook.brcode');
                    })->whereIn('tdvchkdata.brcode', [$brcode, '001'])
                    ->whereBetween('checkdate', [$date1, $date2])
                    ->get();
            } else {
                $crb = DVCheckData::select('bankname', 'acctcode', 'checkdate', 'checknumber', 'checkamount', 'checkstatus', 'cancelledfrom')
                    ->leftJoin('tchckbook', function ($join) {
                        $join->on('tdvchkdata.bank', '=', 'tchckbook.bankname')
                            ->on('tdvchkdata.brcode', '=', 'tchckbook.brcode');
                    })->where('tdvchkdata.brcode', '=', $brcode)
                    ->whereBetween('checkdate', [$date1, $date2])
                    ->get();
            }

            $arr = [];
            $totalcrbdr = 0;

            foreach ($crb as $row) {
                $insertme = "yes";

                if ($row->checkstatus > 2) {
                    if (is_null($row->cancelledfrom) || empty($row->cancelledfrom)) {
                        $insertme = "no";
                    }
                }

                if ($insertme == "yes") {
                    $totalcrbdr += round(floatval($row->checkamount), 2);
                    array_push($arr, ["chkno" => $row->checknumber, "acctcode" => $row->acctcode, "acctname" => $row->bankname, "debit" => 0, "credit" => round(floatval($row->checkamount), 2)]);
                }
            }
            array_push($arr, ["chkno" => "", "acctcode" => "200 100", "acctname" => "VOUCHERS PAYABLE", "debit" => round($totalcrbdr, 2), "credit" => 0]);
            array_push($array_details, ["type" => "crb", "data" => $arr]);

            $totaldebit = 0;
            $totalcredit = 0;
            if ($year <= 2017) { //-- <=2017
                //-- CRJ
                $crj = CRJHead::select('acctcode', 'acctname', 'debit', 'credit')
                    ->leftJoin('tcrjbody', function ($join) {
                        $join->on('tcrjhead.brcode', '=', 'tcrjbody.brcode')
                            ->on('tcrjhead.crjnumber', '=', 'tcrjbody.crjnumber');
                    })->where('tcrjhead.brcode', '=', $brcode)
                    ->where('tcrjhead.datefrom', '=', $date1)
                    ->where('tcrjhead.dateto', '=', $date2)
                    ->get();

                $arr = [];
                foreach ($crj as $row) {
                    array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
                array_push($array_details, ["type" => "crj", "data" => $arr]);

                //-- SJ
                $sj = SJHead::select('acctcode', 'acctname', 'debit', 'credit')
                    ->leftJoin('tsjbody', function ($join) {
                        $join->on('tsjhead.brcode', '=', 'tsjbody.brcode')
                            ->on('tsjhead.sjnumber', '=', 'tsjbody.sjnumber');
                    })->where('tsjhead.brcode', '=', $brcode)
                    ->where('tsjhead.datefrom', '=', $date1)
                    ->where('tsjhead.dateto', '=', $date2)
                    ->get();

                $arr = [];
                foreach ($sj as $row) {
                    array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                }
                array_push($array_details, ["type" => "sj", "data" => $arr]);
            } else { //-- >=2018
                $mm1 = date("n", strtotime($date1));
                $yy1 = date("Y", strtotime($date1));

                if ($brcode == "002" && (($mm1 == 1 && $yy1 == 2018) || ($mm1 == 2 && $yy1 == 2018) || ($mm1 == 3 && $yy1 == 2018))) {
                    //-- CRJ
                    $crj = CRJHead::select('acctcode', 'acctname', 'debit', 'credit')
                        ->leftJoin('tcrjbody', function ($join) {
                            $join->on('tcrjhead.brcode', '=', 'tcrjbody.brcode')
                                ->on('tcrjhead.crjnumber', '=', 'tcrjbody.crjnumber');
                        })->where('tcrjhead.brcode', '=', $brcode)
                        ->where('tcrjhead.datefrom', '=', $date1)
                        ->where('tcrjhead.dateto', '=', $date2)
                        ->get();

                    $arr = [];
                    foreach ($crj as $row) {
                        array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                    }
                    array_push($array_details, ["type" => "crj", "data" => $arr]);

                    //-- SJ
                    $sj = SJHead::select('acctcode', 'acctname', 'debit', 'credit')
                        ->leftJoin('tsjbody', function ($join) {
                            $join->on('tsjhead.brcode', '=', 'tsjbody.brcode')
                                ->on('tsjhead.sjnumber', '=', 'tsjbody.sjnumber');
                        })->where('tsjhead.brcode', '=', $brcode)
                        ->where('tsjhead.datefrom', '=', $date1)
                        ->where('tsjhead.dateto', '=', $date2)
                        ->get();

                    $arr = [];
                    foreach ($sj as $row) {
                        array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                    }
                    array_push($array_details, ["type" => "sj", "data" => $arr]);
                } else {
                    //-- CRJ
                    $exclude = areaGPR::select('areaid')
                        ->where('brcode', '=', $brcode)
                        ->where('bookcode', '!=', $brcode)
                        ->get();

                    //-- Different book code (expansion)
                    $include = areaGPR::select('areaid')
                        ->where('brcode', '!=', $brcode)
                        ->where('bookcode', '=', $brcode)
                        ->get();

                    if (count($include) > 0) {
                        foreach ($include as $row) {
                            $areaid = $row->areaid;
                            $coa = CRJSundries::select('acctcode')
                                ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                                ->where('fin_tbl_crjhead.areaid', '=', $areaid)
                                ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                                ->distinct()
                                ->get();

                            foreach ($coa as $row) {
                                $found = "no";
                                $acctcode = trim($row->acctcode);
                                $acctname = "";

                                $accno = LBCoa::select('acctname')->where('acctname', '=', $acctcode)->first();
                                $acctname = is_null($accno->acctname) ? "" : trim(str_replace("Ñ", "N", $accno->acctname));
                                $acctname = str_replace("'", "`", $acctname);

                                foreach ($newcoa as $src) {
                                    if (trim($src["acctcode"]) == $acctcode) {
                                        $found = "yes";
                                        break;
                                    }
                                }
                                if ($found == "no") {
                                    array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0]);
                                }
                            }
                        }
                    }
                    //Get COA
                    $coa = CRJSundries::select('acctcode')
                        ->leftJoin('fin_tbl_crjhead', 'fin_tbl_crjsundries.headuid', '=', 'fin_tbl_crjhead.uid')
                        ->where('fin_tbl_crjhead.brcode', '=', $brcode)
                        ->whereBetween('fin_tbl_crjhead.ordate', [$date1, $date2])
                        ->orderBy('acctcode')
                        ->distinct()
                        ->get();

                    foreach ($coa as $row) {
                        $found = "no";
                        $acctcode = is_null($row->acctcode) ? " " : $row->acctcode;
                        $acctname = "";

                        if ($acctcode) {
                            $an = LBCoa::select('acctname')->where('acctcode', '=', $acctcode)->first();

                            $acctname = optional($an)->acctname;
                            $acctname = $acctname ? str($acctname)->replace('Ñ', 'N')->replace("'", "`")->trim() : '';

                            foreach ($newcoa as $src) {
                                if (trim($src["acctcode"]) == $acctcode) {
                                    $found = "yes";
                                    break;
                                }
                            }
                            if ($found == "no") {
                                array_push($newcoa, ["acctcode" => $acctcode, "acctname" => $acctname, "debit" => 0, "credit" => 0]);
                            }
                        }
                    }

                    //Include this COA
                    $found1 = "no";
                    $found2 = "no";
                    $found3 = "no";
                    $found4 = "no";

                    foreach ($newcoa as $src) {
                        if (trim($src["acctcode"]) == "100 200-01") {
                            $found1 = "yes";
                        }
                        if (trim($src["acctcode"]) == "400 200-01") {
                            $found2 = "yes";
                        }
                        if (trim($src["acctcode"]) == "200 500-01") {
                            $found3 = "yes";
                        }
                        if (trim($src["acctcode"]) == "100 200-07") {
                            $found4 = "yes";
                        }
                    }
                    if ($found1 == "no") {
                        array_push($newcoa, ["acctcode" => "100 200-01", "acctname" => "CONTRACTS RECEIVABLE LOT", "debit" => 0, "credit" => 0]);
                    }
                    if ($found2 == "no") {
                        array_push($newcoa, ["acctcode" => "400 200-01", "acctname" => "INTEREST INCOME - LOT", "debit" => 0, "credit" => 0]);
                    }
                    if ($found3 == "no") {
                        array_push($newcoa, ["acctcode" => "200 500-01", "acctname" => "EVAT - OUTPUT TAX", "debit" => 0, "credit" => 0]);
                    }
                    if ($found4 == "no") {
                        array_push($newcoa, ["acctcode" => "100 200-07", "acctname" => "CONTRACTS RECEIVABLE EPI CRYPT", "debit" => 0, "credit" => 0]);
                    }

                    //-- From same branch CRJ
                    $rs1 = CRJHead::select('uid', 'areaid', 'contractnumber')
                        ->where('brcode', '=', $brcode)
                        ->where('orstatus', '!=', 'CANCELLED')
                        ->whereBetween('ordate', [$date1, $date2])
                        ->get();

                    // -- Loop through CRJ Data using uid, Comparing areaid
                    foreach ($rs1 as $row) {
                        $uid = $row->uid;
                        $areaid = strtoupper(trim($row->areaid));
                        $contractnumber = strtoupper(trim($row->contractnumber));
                        $accept = "yes";

                        // -- Check if contract is epi
                        $epi = SJHead::select('epi')
                            ->where('brcode', '=', $brcode)
                            ->where('contno', '=', $contractnumber)
                            ->where('epi', '=', 1)
                            ->first();

                        $cntype = (!empty($epi->epi) > 0) ? "epi" : "";

                        if ($areaid == '') {
                            $chk = fin_tbl_crjlot_detail::select('areaid')
                                ->where('headuid', '=', $uid)
                                ->get();

                            if (!empty($chk)) {
                                foreach ($chk as $row) {
                                    $areaid = strtoupper(trim($row->areaid));

                                    foreach ($exclude as $ex) {
                                        $areaid1 = strtoupper(trim($ex->areaid));
                                        if ($areaid == $areaid1) {
                                            $accept = "no";
                                            break;
                                        }
                                    }
                                }
                            }
                        } else {
                            foreach ($exclude as $ex) {
                                $areaid1 = strtoupper(trim($ex->areaid));
                                if ($areaid == $areaid1) {
                                    $accept = "no";
                                    break;
                                }
                            }
                        }

                        if ($accept == "no") {
                            continue;
                        }

                        // -- principal, interest & vat (lot)
                        $rssum = crjlot::selectRaw('SUM(principal) as crl, SUM(interest-vat) as iil,  SUM(vat) as eot')
                            ->where('headuid', '=', $uid)
                            ->where('paytype', '!=', 'reserve')
                            ->get();

                        $crl = round(floatval($rssum[0]->crl), 2);
                        $iil = round(floatval($rssum[0]->iil), 2);
                        $eot = round(floatval($rssum[0]->eot), 2);
                        $totalcredit += $crl + $iil + $eot;

                        foreach ($newcoa as $rowcoa) {
                            if ($cntype == "epi") {
                                if (trim($rowcoa["acctcode"]) == "100 200-07") {
                                    $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                                }
                            } else {
                                if (trim($rowcoa["acctcode"]) == "100 200-01") {
                                    $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                                }
                            }

                            if (trim($rowcoa["acctcode"]) == "400 200-01") {
                                $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $iil, 2, '.', '');
                            }
                            if (trim($rowcoa["acctcode"]) == "200 500-01") {
                                $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $eot, 2, '.', '');
                            }
                        }
                        $totalvat = 0;

                        $rs2 = CRJSundries::select('acctcode', 'debit', DB::raw('credit - vat as ncredit'), 'vat')
                            ->where('headuid', '=', $uid)
                            ->get();

                        if (!empty($rs2)) {
                            foreach ($rs2 as $rs2row) {
                                $acctcode = trim($rs2row->acctcode);
                                $debit = round(floatval($rs2row->debit), 2);
                                $credit = round(floatval($rs2row->ncredit), 2);
                                $vat = round(floatval($rs2row->vat), 2);
                                $totaldebit += $debit;
                                $totalcredit += $credit + $vat;
                                $totalvat += $vat;
                                foreach ($newcoa as &$rowcoa) {
                                    if (trim($rowcoa["acctcode"]) == $acctcode) {
                                        $rowcoa["debit"] = number_format(round(floatval($rowcoa["debit"]), 2) + $debit, 2, '.', '');
                                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $credit, 2, '.', '');
                                    }
                                }
                            }
                        }
                        foreach ($newcoa as &$rowcoa) {
                            if (trim($rowcoa["acctcode"]) == "200 500-01") {
                                $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $totalvat, 2, '.', '');
                                break;
                            }
                        }
                    }

                    //-- From other branch but must be included in this book (expansion)
                    $rs = CRJHead::select('uid', 'areaid', 'contractnumber')
                        ->where('orstatus', '!=', 'CANCELLED')
                        ->whereBetween('ordate', [$date1, $date2])
                        ->whereIn('areaid', function ($subQuery) use ($brcode) {
                            $subQuery->select('areaid')
                                ->from('fin_tbl_areagpr')
                                ->where('bookcode', '=', $brcode)
                                ->where('brcode', '=', $brcode);
                        })->get();

                    if (count($rs) > 0) {
                        foreach ($rs as $row) {
                            $uid = $row->uid;
                            $areaid = $row->areaid;
                            $accept = "no";
                            $contractnumber = strtoupper(trim($row->contractnumber));

                            // -- Check if contract is epi
                            $epi = SJHead::select('epi')
                                ->where('brcode', '=', $brcode)
                                ->where('contno', '=', $contractnumber)
                                ->where('epi', '=', 1)
                                ->first();

                            $cntype = (!empty($epi->epi) > 0) ? "epi" : "";

                            if ($areaid == '') {
                                $chk = fin_tbl_crjlot_detail::select('areaid')
                                    ->where('headuid', '=', $uid)
                                    ->get();

                                if (!empty($chk)) {
                                    foreach ($chk as $row) {
                                        $areaid = strtoupper(trim($row->areaid));

                                        foreach ($exclude as $ex) {
                                            $areaid1 = strtoupper(trim($ex->areaid));
                                            if ($areaid == $areaid1) {
                                                $accept = "no";
                                                break;
                                            }
                                        }
                                    }
                                }
                            } else {
                                foreach ($exclude as $ex) {
                                    $areaid1 = strtoupper(trim($ex->areaid));
                                    if ($areaid == $areaid1) {
                                        $accept = "no";
                                        break;
                                    }
                                }
                            }
                            if ($accept == "no") {
                                continue;
                            }

                            //-- principal, interest & vat (lot)
                            $crjlot_details = CRJLot::selectRaw('SUM(principal) As crl, SUM(interest-vat) As iil, SUM(vat) As eot')
                                ->where('headuid', '=', $uid)
                                ->where('paytype', '!=', 'reserve')
                                ->first();

                            $crl = round(floatval($crjlot_details->crl), 2);
                            $iil = round(floatval($crjlot_details->iil), 2);
                            $eot = round(floatval($crjlot_details->eot), 2);
                            $totalcredit += $crl + $iil + $eot;
                            foreach ($newcoa as $rowcoa) {
                                if ($cntype == "epi") {
                                    if (trim($rowcoa["acctcode"]) == "100 200-07") {
                                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                                    }
                                } else {
                                    if (trim($rowcoa["acctcode"]) == "100 200-01") {
                                        $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $crl, 2, '.', '');
                                    }
                                }
                                if (trim($rowcoa["acctcode"]) == "400 200-01") {
                                    $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $iil, 2, '.', '');
                                }
                                if (trim($rowcoa["acctcode"]) == "200 500-01") {
                                    $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $eot, 2, '.', '');
                                }
                            }
                            $totalvat = 0;
                            $query2 = CRJSundries::select('acctcode', 'debit', DB::raw('credit - vat as ncredit'), 'vat')
                                ->where('headuid', '=', $uid)->get();

                            if (count($query2) > 0) {
                                foreach ($query2 as $row2) {
                                    $acctcode = trim($row2->acctcode);
                                    $debit = round(floatval($row2->debit), 2);
                                    $credit = round(floatval($row2->ncredit), 2);
                                    $vat = round(floatval($row2->vat), 2);
                                    $totaldebit += $debit;
                                    $totalcredit += $credit + $vat;
                                    $totalvat += $vat;

                                    foreach ($newcoa as $rowcoa) {
                                        if (trim($rowcoa["acctcode"]) == $acctcode) {
                                            $rowcoa["debit"] = number_format(round(floatval($rowcoa["debit"]), 2) + $debit, 2, '.', '');
                                            $rowcoa["credit"] = number_format(round(floatval($rowcoa["credit"]), 2) + $credit, 2, '.', '');
                                        }
                                    }
                                }
                            }
                            array_push($array_details, ["type" => "crj", "data" => $newcoa]);

                            //-- SJ
                            $sjdata = SalesJournalEntry::select('acctcode', 'acctname', 'debit', 'credit')
                                ->where('bookcode', '=', $brcode)
                                ->where('date1', '=', $date1)
                                ->where('date2', '=', $date2)
                                ->get();

                            $arr = [];
                            foreach ($sjdata as $row) {
                                array_push($arr, ["acctcode" => $row->acctcode, "acctname" => str_replace("'", "`", $row->acctname), "debit" => round(floatval($row->debit), 2), "credit" => round(floatval($row->credit), 2)]);
                            }
                            array_push($array_details, ["type" => "sj", "data" => $arr]);
                        }
                    }
                }
            }

            return $array_details;


            // pwede natin i-session nalang kaso HOW?
            // $data = Session::get('trial_balance_data');


        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
        }
    }

    public function print2(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $libraries = new LibrariesCtrl();

        $date_from = new DateTime($request->date_from);
        $date_to = new DateTime($request->date_to);

        $header['branch_details'] = $libraries->getBranchDetails($request->brcode);
        $header['period_covered'] = 'Covered Period: ' . $date_from->format('F d, Y') . '-' . $date_to->format('F d, Y');


        // return ['header' => $header, 'body' => $data[0], 'total' => array_values($data[1])];

        if ($request->company == "CREMATORY") {
            $chunks = array_chunk($request->alldata, 200);
            $print_form = 'crematory-tb';
            $data_to_print = ['header' => $header, 'body' => $chunks[0]];
        } else if ($request->company == "MORTUARY") {
            $chunks = array_chunk($request->alldata, 200);
            $print_form = 'mortuary-tb';
            $data_to_print = ['header' => $header, 'body' => $chunks[0]];
        } else {
            $print_form = 'head-office-tb';

            $data = $this->fetchCoa($request->json, $request->date_from);
            $data_to_print = ['header' => $header, 'body' => $data[0], 'total' => array_values($data[1])];
        }

        $pdf = Pdf::loadView(
            "Finance.Gardens.PrintingForms.FinancialStatement.TrialBalance." . $print_form,
            $data_to_print,
        )->setPaper('folio', 'landscape');

        return $pdf->stream('trial-balance_' . $header['period_covered'] . ".pdf");
    }

    public function fetchCoa($json, $date_from)
    {
        set_time_limit(0);
        $arr_coa = $json[0];
        $arr_dv1 = $json[1];
        $arr_dv2 = $json[2];
        $arr_jv1 = $json[3];
        $arr_jv2 = $json[4];
        $arr_crb = $json[5];
        $arr_crj = $json[6];
        $arr_sj = $json[7];

        $total = array();
        $tmptbl = [];

        // Initialize tmptbl from arr_coa
        foreach ($arr_coa['data'] as $coa) {
            $ndr = (float) $coa['debit'];
            $ncr = (float) $coa['credit'];

            $tmptbl[] = [
                "acctcode" => trim($coa['acctcode']),
                "acctname" => trim($coa['acctname']),
                "crjdr" => 0,
                "crjcr" => 0,
                "crbdr" => 0,
                "crbcr" => 0,
                "sjdr" => 0,
                "sjcr" => 0,
                "vrbdr" => 0,
                "vrbcr" => 0,
                "jvdr" => 0,
                "jvcr" => 0,
                "bbdr" => $ndr,
                "bbcr" => $ncr,
                "ebdr" => 0,
                "ebcr" => 0
            ];
        }

        // Update tmptbl with each array
        $this->updateTmptbl($tmptbl, $arr_dv1['data'], 'vrbdr', 'vrbcr');
        $this->updateTmptbl($tmptbl, $arr_dv2['data'], 'vrbdr', 'vrbcr');
        $this->updateTmptbl($tmptbl, $arr_jv1['data'], 'jvdr', 'jvcr');
        $this->updateTmptbl($tmptbl, $arr_jv2['data'], 'jvdr', 'jvcr');
        $this->updateTmptbl($tmptbl, $arr_crb['data'], 'crbdr', 'crbcr');
        $this->updateTmptbl($tmptbl, $arr_crj['data'], 'crjdr', 'crjcr');
        $this->updateTmptbl($tmptbl, $arr_sj['data'], 'sjdr', 'sjcr');

        // calculation
        $chkdate = new DateTime($date_from);

        $total_bbdr = 0;
        $total_bbcr = 0;
        $total_ebdr = 0;
        $total_ebcr = 0;
        $total_vrbdr = 0;
        $total_vrbcr = 0;
        $total_jvdr = 0;
        $total_jvcr = 0;
        $total_crbdr = 0;
        $total_crbcr = 0;
        $total_crjdr = 0;
        $total_crjcr = 0;
        $total_sjdr = 0;
        $total_sjcr = 0;

        foreach ($tmptbl as &$item) {
            if (strlen($item['acctcode']) > 0) {
                $prefix = (int) explode(' ', trim($item['acctcode']))[0];
                $neweb_dr = 0;
                $neweb_cr = 0;
                $ebdr = 0;
                $ebcr = 0;

                if ($chkdate->format('m') == '01' && $prefix > 300) {
                    $item['bbdr'] = 0;
                    $item['bbcr'] = 0;
                    $ebdr = $item['vrbdr'] + $item['jvdr'] + $item['crbdr'] + $item['crjdr'] + $item['sjdr'];
                    $ebcr = $item['vrbcr'] + $item['jvcr'] + $item['crbcr'] + $item['crjcr'] + $item['sjcr'];
                } else {
                    $ebdr = $item['bbdr'] + $item['vrbdr'] + $item['jvdr'] + $item['crbdr'] + $item['crjdr'] + $item['sjdr'];
                    $ebcr = $item['bbcr'] + $item['vrbcr'] + $item['jvcr'] + $item['crbcr'] + $item['crjcr'] + $item['sjcr'];
                }

                if ($prefix >= 100 && $prefix <= 199 || $prefix >= 500) {
                    $neweb_dr = $ebdr - $ebcr;
                    if ($neweb_dr <= 0) {
                        $neweb_cr = abs($neweb_dr);
                        $neweb_dr = 0;
                    } else {
                        $neweb_cr = 0;
                    }
                } else {
                    $neweb_cr = $ebcr - $ebdr;
                    if ($neweb_cr <= 0) {
                        $neweb_dr = abs($neweb_cr);
                        $neweb_cr = 0;
                    } else {
                        $neweb_dr = 0;
                    }
                }

                $item['ebdr'] = $neweb_dr;
                $item['ebcr'] = $neweb_cr;

                if ($chkdate->format('m') == '01' && $prefix > 300) {
                    $total_bbdr += 0;
                    $total_bbcr += 0;
                    $total_ebdr += $neweb_dr;
                    $total_ebcr += $neweb_cr;
                } else {
                    $total_bbdr += $item['bbdr'];
                    $total_bbcr += $item['bbcr'];
                    $total_ebdr += $neweb_dr;
                    $total_ebcr += $neweb_cr;
                }

                $total_vrbdr += $item['vrbdr'];
                $total_vrbcr += $item['vrbcr'];
                $total_jvdr += $item['jvdr'];
                $total_jvcr += $item['jvcr'];
                $total_crbdr += $item['crbdr'];
                $total_crbcr += $item['crbcr'];
                $total_crjdr += $item['crjdr'];
                $total_crjcr += $item['crjcr'];
                $total_sjdr += $item['sjdr'];
                $total_sjcr += $item['sjcr'];
            }
        }

        $arr_with_balance = array_filter($tmptbl, function ($item) {
            return $item['ebdr'] != 0 || $item['ebcr'] != 0 || $item['bbdr'] != 0 || $item['bbcr'] != 0 || $item['vrbdr'] != 0 || $item['vrbcr'] != 0 || $item['jvdr'] != 0 || $item['jvcr'] != 0 || $item['crbdr'] != 0 || $item['crbcr'] != 0 || $item['crjdr'] != 0 || $item['crjcr'] != 0 || $item['sjdr'] != 0 || $item['sjcr'] != 0;
        });

        $tbltb = [];
        if (count($arr_with_balance) > 0) {
            foreach ($arr_with_balance as $item) {
                $tbltb[] = $item;
            }
        }

        array_push($total, [
            // zero out beginning balances total
            'total_bbdr' => $total_bbdr,
            'total_bbcr' => $total_bbcr,
            'total_ebdr' => $total_ebdr,
            'total_ebcr' => $total_ebcr,
            //
            'total_vrbdr' => $total_vrbdr,
            'total_vrbcr' => $total_vrbcr,
            'total_jvdr' => $total_jvdr,
            'total_jvcr' => $total_jvcr,
            'total_crbdr' => $total_crbdr,
            'total_crbcr' => $total_crbcr,
            'total_crjdr' => $total_crjdr,
            'total_crjcr' => $total_crjcr,
            'total_sjdr' => $total_sjdr,
            'total_sjcr' => $total_sjcr,
        ]);

        return [$tbltb, $total];
    }


    // Function to update tmptbl
    public function updateTmptbl(&$tmptbl, $arr, $drField, $crField)
    {
        set_time_limit(0);
        foreach ($arr as $item) {
            $acde = trim($item['acctcode']);
            $dr = number_format((float) $item['debit'], 2);
            $cr = number_format((float) $item['credit'], 2);
            foreach ($tmptbl as &$tbl) {
                if ($tbl['acctcode'] == $acde) {
                    $tbl[$drField] += (float) $dr;
                    $tbl[$crField] += (float) $cr;
                }
            }
        }
    }
}
