<?php

namespace App\Http\Controllers\Finance\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinGlBackoverdraft;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\LBCoa;
use Carbon\Carbon;
use Illuminate\Http\Request;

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

            return response()->json(["message" => "No posted!"]);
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

                        $mtotal1 += $add_query1 ? floatval($add_query1->total_bal) : '0.00';
                        $mtotal1 += $add_query2 ? floatval($add_query2->total_bal) : '0.00';
                    }
                } else {
                    $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                    $total_query1 = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                }

                $mtotal += $total_query ? floatval($total_query->total_bal) : '0.00';
                $mtotal1 += $total_query1 ? floatval($total_query1->total_bal) : '0.00';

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

                    $mtotal -= $jv_total ? floatval($jv_total->total_bal) : '0.00';
                    $mtotal1 -= $jv_total1 ? floatval($jv_total1->total_bal) : '0.00';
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

        return response()->json($disarray);
    }
}
