<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Finance\Fin_Contrec;
use App\Models\Finance\FinGlBackoverdraft;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\LBCoa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialPositionCtr extends Controller
{
    public function getOptions($select)
    {
        switch ($select) {
            case 0:
                return "sum(debit-credit) as total_bal";
            case 1:
                return "sum(credit-debit) as total_bal";
            case 2:
                return "sum(credit) as total_bal";
            case 3:
                return "sum(debit) as total_bal";
        }
    }

    public function modifyRecord(Request $request)
    {
        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "cutoffdate" => $cutoffdate] = $soi->getCutoffDates($request->dateFrom);
        $brcode = $request->brcode;
        $dvno = str_pad(strval(intval($request->dvno)), 8, "0", STR_PAD_LEFT);
        $choice = $request->choice;

        if (!$soi->checkIfPosted($brcode, $nextcutoff)) {
            $condition = [
                ["tDVHead.brcode", "=", $brcode],
                ["tDVHead.dvnumber", "=", $dvno]
            ];
            $chck = DVHead::where($condition)->where("tDVHead.posted", 1);

            if (!$chck->first()) {
                return response()->json(["message" => "No record found!",  "status" => 400]);
            }

            $query = null;
            // Add record to VP schedule
            if ($choice == 1) {
                $data = $chck->selectRaw("tDvHead.brcode, tDvHead.dvdate, tDvHead.dvnumber, tDvHead.payee, tDvBody.credit")->leftJoin("tDvBody", function ($subquery) {
                    $subquery->on("tDvBody.brcode", "=", "tDVHead.brcode")
                        ->on("tDvBody.dvnumber", "=", "tDVHead.dvnumber");
                })->where("tDvBody.acctcode", '200 100')
                    ->first()
                    ->toArray();

                $query = FinVpSched::create($data + ["current_month" => $data["credit"], "comparative" => 0, "cutoffdate" => $cutoffdate]);
            }
            // Delete record to VP schedule
            else if ($choice == 2) {
                $query = FinVpSched::where($condition)
                    ->whereDate('cutoffdate', $cutoffdate)
                    ->delete();
            }

            if ($query) {
                return response()->json(["message" => "DV#" . $dvno . $choice == 1 ? " Successfully Added" : " Successfully Deleted", "status" => 201]);
            }
        } else {
            return response()->json(["message" => "General Ledger Already Posted!", "status" => 400]);
        }
    }

    public function extractFinancialPosition($brcode, $cutoff)
    {
        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "cutoffdate" => $cutoffdate, "currentYear" => $comparativedate, "previousyear" => $previousyear] = $soi->getCutoffDates($cutoff);
        $disarray = [];
        $currentyear = Carbon::parse($cutoff)->format("Y");

        if (!$soi->checkIfPosted($brcode, $cutoffdate)) {
            $backoverdraft = FinGlBackoverdraft::where("brcode", $brcode)->whereDate("cutoffdate", $cutoffdate);
            if ($backoverdraft->first()) {
                $backoverdraft->delete();
            }

            return response()->json(["message" => "No posted!", "list" => $disarray]);
        }

        $coa = LBCoa::select("acctname", "acctcode")->where(function ($query) {
            $query->whereRaw("left(acctcode, 4)='100 '")
                ->orWhereRaw("left(acctcode, 4)='200 '")
                ->orWhereRaw("left(acctcode, 4)='300 '");
        })->whereNot("acctcode", "LIKE", "%-%")->orderBy("acctcode")->get();

        $tempcode = "";
        foreach ($coa as $item) {
            $acctcode = $item->acctcode;
            $code = explode(" ", $acctcode);
            $lcode = intval($code[0]);
            $rcode = intval($code[1]);
            $acctname = $item->acctname;
            $mtotal = $mtotal1 = $mtotal2 = 0;

            if ($tempcode != $acctcode) {
                $total_query = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $nextcutoff);
                $total_query1 = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $comparativedate);
                if ($lcode == 100 && $rcode <= 800) {
                    $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                } else if ($lcode == 100 && $rcode == 900) {
                    $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->where("debit", ">", 0)->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->where("debit", ">", 0)->first();
                } else if ($lcode == 200 && $rcode <= 800) {
                    $total_query = $total_query->selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->first();
                } else if ($lcode == 200 && $rcode >= 900) {
                    $total_query = $total_query->selectRaw($this->getOptions(1))->where(function ($query) {
                        $query->where("acctcode", "200 900")->orWhere("acctcode", "200 1000");
                    })->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(1))->where(function ($query) {
                        $query->where("acctcode", "200 900")->orWhere("acctcode", "200 1000");
                    })->first();

                    if ($currentyear <= 2017) {
                        $add_query = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $comparativedate)->where("acctcode", "200 900");

                        $add_query1 = $add_query->first();
                        $add_query2 = $add_query->where("debit", "<", 0)->first();

                        $mtotal1 += $add_query1 ? floatval($add_query1->total_bal) : 0;
                        $mtotal1 += $add_query2 ? floatval($add_query2->total_bal) : 0;
                    }
                } else {
                    $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                }

                $mtotal += $total_query ? floatval($total_query->total_bal) : 0;
                $mtotal1 += $total_query1 ? floatval($total_query1->total_bal) : 0;

                if ($brcode == '018' || $brcode == '019') {
                    $jvnumcurrent = "'" . $currentyear . "-12-204'";
                    $jvnumprevious = "'" . $previousyear . "-12-204'";

                    $jv_total = tJvDvBody::selectRaw("sum(debit-credit) as total_bal")->leftJoin("tJvDvHead", function ($query) {
                        $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                            ->on("tJvDvBody.jvnumber", "=");
                    })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumcurrent])->first();

                    $jv_total1 = tJvDvBody::selectRaw("sum(debit-credit) as total_bal")->leftJoin("tJvDvHead", function ($query) {
                        $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                            ->on("tJvDvBody.jvnumber", "=");
                    })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumprevious])->first();

                    $mtotal -= $jv_total ? floatval($jv_total->total_bal) : 0;
                    $mtotal1 -= $jv_total1 ? floatval($jv_total1->total_bal) : 0;
                }

                if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                    $sched = '';
                    switch ($acctcode) {
                        case '100 100':
                            $sched = '1';
                            break;
                        case '100 200':
                            $sched = '2';
                            break;
                        case '100 300':
                            $sched = '3';
                            break;
                        case '100 400':
                            $sched = '4';
                            break;
                        case '100 500':
                            $sched = '5';
                            break;
                        case '100 600':
                            $sched = '6';
                            break;
                        case '100 700':
                            $sched = '7';
                            break;
                        case '100 800':
                            $sched = '8';
                            break;
                        case '100 900':
                            $sched = '9';
                            break;
                        case '100 1000':
                            $sched = '10';
                            break;
                        case '100 1100':
                            $sched = '11';
                            break;
                        case '200 100':
                            $sched = '12';
                            break;
                        case '200 300':
                            $sched = '13';
                            break;
                        case '200 400':
                            $sched = '14';
                            break;
                        case '200 500':
                            $sched = '15';
                            break;
                        case '200 600':
                            $sched = '16';
                            break;
                        case '200 1000':
                            $sched = '17';
                            break;
                        case '200 1100':
                            $sched = '18';
                            break;
                        case '200 1500':
                            $sched = '19';
                            break;
                        case '200 1600':
                            $sched = '20';
                            break;
                    }
                    $disarray[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2, "sched" => $sched);
                }
            }

            $tempcode = $acctcode;
        }

        if (count($disarray) > 0) {
            return response()->json(["message" => "Data found", "list" => $disarray]);
        } else {
            return response()->json(["message" => "No data found", "list" => $disarray]);
        }
    }

    public function printFinancialPositionAsset($brcode, $cutoff)
    {
        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "endcutoff" => $endcutoff, "cutoffdate" => $cutoffdate, "currentYear" => $comparativedate, "previousyear" => $previousyear, "comparative" => $comparative] = $soi->getCutoffDates($cutoff);

        // return $comparativedate;
        $disarray1 = $disarray2 = [];
        $currentyear = Carbon::parse($cutoff)->format("Y");

        $coa = LBCoa::select(DB::raw("CAST(SUBSTRING(acctcode, 4, 5) AS INT) AS code"), "acctname", "acctcode")->whereRaw("left(acctcode, 4)='100 '")->whereNot("acctcode", "LIKE", "%-%")->whereRaw("SUBSTRING(acctcode, 1, 7)!='100 000'")->orderBy("code")->get();

        foreach ($coa as $item) {
            $acctcode = $item->acctcode;
            $rcode = $item->code;
            $acctname = $item->acctname;
            $mtotal = $mtotal1 = $mtotal2 = 0;
            $current = $current1 = $non_current = $non_current1 = $comparemtotal = $comparemtotal1 = $lotinventories = $lotinventories1 =  0;

            $cut = $rcode >= 1000 ? 8 : 7;

            $total_query = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $nextcutoff)->whereRaw("SUBSTRING(acctcode,1,$cut) = '$acctcode'");

            $total_query1 = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $comparativedate)->whereRaw("SUBSTRING(acctcode,1,$cut) = '$acctcode'");
            if ($rcode <= 800 && $rcode != 200) {
                $total_query = $total_query->whereRaw("SUBSTRING(acctcode, 1, 8)!='100 1000'")->first();
                $total_query1 = $total_query1->whereRaw("SUBSTRING(acctcode, 1, 8)!='100 1000'")->first();

                if ($rcode == 500) {
                    $total_query2 = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $nextcutoff)->where("acctcode", '100 500-13')->first();
                    $total_query3 = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $comparativedate)->where("acctcode", '100 500-13')->first();

                    $mtotal -= $total_query2 ? floatval($total_query2->total_bal) : 0;
                    $mtotal1 -= $total_query3 ? floatval($total_query3->total_bal) : 0;
                }
            } else if ($rcode == 200) {
                $total_query = $total_query->first();
                $total_query1 = $total_query1->first();

                ["current" => $current, "non_current" => $non_current, "comparemtotal" => $comparemtotal] = $this->computeNonCurrent($brcode, $cutoffdate);
                ["current" => $current1, "non_current" => $non_current1, "comparemtotal" => $comparemtotal1] = $this->computeNonCurrent($brcode, $comparative);
            } else if ($rcode == 900) {
                $total_query = $total_query->where("debit", ">", 0)->first();
                $total_query1 = $total_query1->where("debit", ">", 0)->first();
            } else {
                $total_query = $total_query->first();
                $total_query1 = $total_query1->first();
            }

            $mtotal += $total_query ? floatval($total_query->total_bal) : 0;
            $mtotal1 += $total_query1 ? floatval($total_query1->total_bal) : 0;
            if ($brcode == '018' || $brcode == '019') {
                $jvnumcurrent = "'" . $currentyear . "-12-201', '" . $currentyear . "-12-202', '" . $currentyear . "-12-203', '" . $currentyear . "-12-204'";
                $jvnumprevious = "'" . $previousyear . "-12-201', '" . $previousyear . "-12-202', '" . $previousyear . "-12-203', '" . $previousyear . "-12-204'";

                $jv_total = tJvDvBody::selectRaw($this->getOptions(0))->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumcurrent])->first();

                $jv_total1 = tJvDvBody::selectRaw($this->getOptions(0))->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumprevious])->first();

                $mtotal -= $jv_total ? floatval($jv_total->total_bal) : 0;
                $mtotal1 -= $jv_total1 ? floatval($jv_total1->total_bal) : 0;
            }

            FinGlBackoverdraft::where("brcode", $brcode)->whereDate("cutoffdate",  $cutoffdate)->delete();

            if ($mtotal < 0) {
                $mtotal = $this->computeBankOverDraft($brcode, $cutoffdate, $mtotal, $acctcode);
            }
            if ($mtotal1 < 0) {
                $mtotal1 = $this->computeBankOverDraft($brcode, $cutoffdate, $mtotal1, $acctcode);
            }

            if ($rcode == 900) {
                if (($brcode == "011" || $brcode == "004")) {
                    $jvlocal = $previousyear . '-12-204';
                    $deduction = tJvDvBody::selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->where("brcode", $brcode)->where("jvnumber", $jvlocal)->first();

                    $mtotal1 -= $deduction ? floatval($deduction->total_bal) : 0.00;
                }
            }
            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                if ($rcode <= 500 && $rcode != 200) {
                    $disarray1[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);

                    if ($acctcode == '100 500' && ($lotinventories != 0 || $lotinventories1 != 0)) {
                        $lotinventories2 = floatval($lotinventories - $lotinventories1);
                        $disarray1[] = array("acctcode" => "100 500-13", "acctname" => "LOT INVENTORIES", "subacctname" => "LOT INVENTORIES", "total" => $lotinventories, "total1" => $lotinventories1, "total2" => $lotinventories2);
                    }
                } else if ($rcode == 200) {
                    if (round(floatval($comparemtotal)) == round(floatval($mtotal))) {
                        $mtotal = $current;
                        $xmtotal1 = $mtotal1;

                        if ($previousyear <= 2018 && round(floatval($comparemtotal1)) != round(floatval($mtotal1))) {
                            $mtotal1 = floatval($xmtotal1 * 0.54);
                            $non_current1 = floatval($xmtotal1 * 0.46);
                            $mtotal2 = $mtotal - $mtotal1;
                            $non_current2 = floatval($non_current - $non_current1);
                        } else {
                            $mtotal1 = $current1;
                            $mtotal2 = $current - $current1;
                            $non_current2 = floatval($non_current - $non_current1);
                        }

                        $disarray2[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $non_current, "total1" => $non_current1, "total2" => $non_current2);
                    }
                    $disarray1[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);
                } else {
                    $disarray2[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);
                }
            }
        }
        $branch = $soi->getBranch($brcode);

        $covered_period = strtoupper(date('F Y', strtotime($cutoffdate)) . ' - ' . date('F Y', strtotime($endcutoff)));

        $header =  [
            "branch_location" => $branch->BusName,
            "title" => "STATEMENT OF FINANCIAL POSITION",
            "cutoffdate" => $cutoffdate,
            "endcutoff" => $endcutoff,
            "previousyear" => $previousyear,
            "draft" => '',
            'print_name' => 'FINANCIAL POSITION',
            'covered_period' => $covered_period,
        ];

        return Pdf::loadView('Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.AssetFinancialPosition', ["disarray1" => $disarray1, "disarray2" => $disarray2, "header" => $header])->setPaper('letter', 'landscape')->stream("bsasset.pdf");
    }

    public function computeBankOverDraft($brcode, $cutoffdate, $mtotal, $acctcode)
    {
        $bankoverdraft = floatval(0 - $mtotal);

        FinGlBackoverdraft::create([
            "brcode" => $brcode,
            "acctcode" => $acctcode,
            "cutoffdate" => $cutoffdate,
            "particulars" => 'TEMPORARY BANK OVERDRAFT',
            "amount" => $bankoverdraft
        ]);

        return 0.00;
    }

    public function computeNonCurrent($brcode, $cutoffdate)
    {
        $chck = Fin_Contrec::selectRaw("sum(v_current) as vcurrent, sum(non_current) as non_current, sum(cn_lot+cn_plan+cn_plan_plus+cn_gold+cn_epi) as comparemtotal")->where("brcode", $brcode)->whereDate("cutoffdate",  $cutoffdate)->first();

        $current = $chck->vcurrent ? floatval($chck->vcurrent) : 0;
        $non_current = $chck->non_current ? floatval($chck->non_current) : 0;
        $comparemtotal = $chck->comparemtotal ? floatval($chck->comparemtotal) : 0;

        $non_current += $comparemtotal != $current + $non_current ? ($comparemtotal - $non_current) - $current : 0;

        return ["current" => $current, "non_current" => $non_current, "comparemtotal" => $comparemtotal];
    }
}
