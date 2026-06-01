<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\CancelledCheck;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Finance\InvoiceEntry;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JvDvGpc;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSExtractionCtrl extends Controller
{
    public function extractPcvReport(Request $request)
    {
        $data       = [];
        $final_data = [];
        $vpcode     = "200 100";
        $getBrLoc   = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();

        if ($getBrLoc->company == 'KIA' || $getBrLoc->company == 'VENTURES') {
            $vpcode = '200 200';
        }
        $getPCV = PCVHead::where('brcode', $request->brcode)
            ->whereBetween('pcvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('pcvdate')
            ->orderby('pcvnum')
            ->get();
        if (count($getPCV) < 0) {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }

        foreach ($getPCV as $row) {
            $payee  = trim($row->payee);
            $paypos = stripos($payee, "[");
            if ($paypos > 0) {
                $payee = substr($payee, 0, $paypos);
            }
            $payee     = str_replace("xxx", "", $payee);
            $Cancelled = $row['cancelled'];
            $lcPayee   = $Cancelled == 1 ? 'C A N C E L L E D' : $payee;

            $final_data['AcctCode'] = "";
            $final_data['cCredit']  = "";
            $final_data['cDebit']   = "";
            // $final_data['nDebit']= 0;
            // $final_data['nCredit']= 0;

            $final_data['Date']    = $row->pcvdate;
            $final_data['PCVNum']  = $row->pcvnum;
            $final_data['Payee']   = $lcPayee;
            $final_data['VP']      = 0;
            $final_data['drcost']  = 0;
            $final_data['mkt']     = 0;
            $final_data['gen']     = 0;
            $final_data['park']    = 0;
            $final_data['head']    = 0;
            $final_data['confi']   = 0;
            $final_data['central'] = 0;
            $final_data['prov']    = 0;

            if ($Cancelled == 0) {
                $getPCVBody = PCVBody::where('brcode', $request->brcode)
                    ->where('pcvnum', $row->pcvnum)
                    ->orderby('acctcode')
                    ->get();
                if (count($getPCVBody) > 0) {
                    foreach ($getPCVBody as $pcvBody) {
                        $AcctCode = $pcvBody->acctcode;
                        $lnDebit  = $pcvBody->debit;
                        $lnCredit = $pcvBody->credit;
                        if ($AcctCode == $vpcode || $AcctCode == '100 100-01-01') {
                            $final_data['VP'] += $lnCredit;
                        } else {
                            for ($i = 1; $i <= 9; $i++) {
                                switch ($i) {
                                    case 1:
                                        $tmpac = "50";
                                        break;
                                    case 2:
                                        $tmpac = "60";
                                        break;
                                    case 3:
                                        $tmpac = "70";
                                        break;
                                    case 4:
                                        $tmpac = "80";
                                        break;
                                    case 5:
                                        $tmpac = "90";
                                        break;
                                    case 6:
                                        $tmpac = "100";
                                        break;
                                    case 7:
                                        $tmpac = "110";
                                        break;
                                    case 8:
                                        $tmpac = "120";
                                        break;
                                    case 9:
                                        $tmpac = "";
                                        break;
                                }

                                if ($i >= 1 && $i <= 5) {
                                    for ($x = 0; $x <= 9; $x++) {
                                        $ac = $tmpac . $x . " ";
                                        if ($i == 1 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['drcost'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                        if ($i == 2 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['mkt'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                        if ($i == 3 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['gen'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                        if ($i == 4 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['park'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                        if ($i == 5 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['head'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                    }
                                } elseif ($i >= 6 && $i <= 8) {
                                    for ($x = 0; $x <= 9; $x++) {
                                        $ac = $tmpac . $x . " ";
                                        if ($i == 6 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['confi'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                        if ($i == 7 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['central'] += $lnCredit - $lnDebit;
                                            break 2;
                                        }
                                        if ($i == 8 && substr($AcctCode, 0, 4) == $ac) {
                                            $final_data['prov'] += $lnDebit - $lnCredit;
                                            break 2;
                                        }
                                    }
                                } else {
                                    $final_data['AcctCode'] .= $AcctCode . "<br>";
                                    $final_data['cCredit']  .= number_format($lnCredit, 2) . "<br>";
                                    $final_data['cDebit']   .= number_format($lnDebit, 2) . "<br>";

                                    break 1;
                                }
                            }
                        }
                    }
                }
            }
            array_push($data, $final_data);
        }

        return response()->json(['message' => 'Record Found', 'Rows' => $data]);
    }

    public function extractRrfReport(Request $request)
    {
        $disarray   = [];
        $final_data = [];
        $data       = [];
        $getRRFHead = RFVHead::selectRaw("rrfnum,postedby")
            ->where('brcode', $request->brcode)
            ->whereBetween('rfvdate', [$request->dateFrom, $request->dateTo])
            ->where('rrfnum', '>', 0)
            ->distinct('rrfnum')
            ->orderby('rrfnum')
            ->get();

        if (count($getRRFHead) > 0) {
            $tmprrfnum = "";
            foreach ($getRRFHead as $row) {
                $arrpostdate = explode("(", $row->postedby);
                $rrfdate     = date("Y-m-d", strtotime(substr($arrpostdate[1], 0, 10)));
                if ($row->rrfnum != $tmprrfnum) {
                    $array = ["rrfnum" => $row->rrfnum, "rrfdate" => $rrfdate];
                    array_push($disarray, $array);
                    $tmprrfnum = $row->rrfnum;
                }
                continue;
            }

            foreach ($disarray as $rrData) {
                $tmprrfnu   = "";
                $getRfvHead = RFVHead::selectRaw("rfvnum,rfvdate,rfvamount,particular,cvnumber,jvnum,rrfnum")
                    ->where('brcode', $request->brcode)
                    ->where('rrfnum', $rrData['rrfnum'])
                    ->orderby('rfvnum')
                    ->get();

                $final_data['RrfNum']     = $rrData['rrfnum'];
                $final_data['RrfDate']    = $rrData['rrfdate'];
                $final_data['Particular'] = "";
                $final_data['RfvNum']     = "";
                $final_data['RfvDate']    = "";
                $final_data['RfvAmount']  = "";
                $final_data['JvNum']      = "";
                $final_data['CvNum']      = "";
                foreach ($getRfvHead as $rfv) {

                    if ($tmprrfnu == $rrData['rrfnum']) {
                        $final_data['RrfNum']  .= " <br>";
                        $final_data['RrfDate'] .= " <br>";
                    }

                    $final_data['Particular'] .= $rfv->particular . " <br>";
                    $final_data['RfvNum']     .= $rfv->rfvnum . " <br>";
                    $final_data['RfvDate']    .= $rfv->rfvdate . " <br>";
                    $final_data['JvNum']      .= $rfv->jvnum . " <br>";
                    $final_data['RfvAmount']  .= number_format($rfv->rfvamount, 2) . " <br>";

                    if (is_null($rfv->cvnumber) || $rfv->cvnumber != "") {
                        $cvs = explode(',', trim($rfv->cvnumber));

                        foreach ($cvs as $cvnum) {
                            $final_data['CvNum'] .= $cvnum . " <br>";
                        }
                    }
                }
                array_push($data, $final_data);
                $tmprrfnu = $rrData['rrfnum'];
            }

            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractVrb(Request $request)
    {
        $n50dr      = 0;
        $n50cr      = 0;
        $n60dr      = 0;
        $n60cr      = 0;
        $n70dr      = 0;
        $n70cr      = 0;
        $n80dr      = 0;
        $n80cr      = 0;
        $n90dr      = 0;
        $n90cr      = 0;
        $n100dr     = 0;
        $n100cr     = 0;
        $n110dr     = 0;
        $n110cr     = 0;
        $n120dr     = 0;
        $n120cr     = 0;
        $final_data = [];
        $data       = [];

        $branch = LBBranch::select('Company', 'mydb')
            ->where('BrCode', $request->brcode)->first();
        $acctCodes1 = [];
        $acctCodes2 = [];

        $getDv = DVBody::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                    ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tDvHead.brcode', $request->brcode)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('acctcode')
            ->get();

        array_push($acctCodes1, $getDv);
        array_push($acctCodes2, $getDv);

        $getDvDetail = DVBodyDetail::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tDvBodyDetail.brcode', '=', 'tDvHead.brcode')
                    ->on('tDvBodyDetail.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tDvHead.brcode', $request->brcode)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('acctcode')
            ->get();

        array_push($acctCodes1, $getDvDetail);
        array_push($acctCodes2, $getDvDetail);

        $getJvDvBody = tJvDvBody::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tJvDvBody.brcode', '=', 'tDvHead.brcode')
                    ->on('tJvDvBody.jvnumber', '=', 'tDvHead.jvnumber');
            })
            ->where('tDvHead.brcode', $request->brcode)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('acctcode')
            ->get();

        array_push($acctCodes1, $getJvDvBody);
        array_push($acctCodes2, $getJvDvBody);

        $getJvDvDetail = tJvDvBodyDetail::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tjvdvbodydetail.brcode', '=', 'tDvHead.brcode')
                    ->on('tjvdvbodydetail.jvnumber', '=', 'tDvHead.jvnumber');
            })
            ->where('tDvHead.brcode', $request->brcode)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('acctcode')
            ->get();

        array_push($acctCodes1, $getJvDvDetail);
        array_push($acctCodes2, $getJvDvDetail);

        $acctCodes1 = collect($acctCodes1)->flatten(1)->pluck('acctcode')->values()->toArray();
        $acctCodes2 = collect($acctCodes2)->flatten(1)->pluck('acctcode')->values()->toArray();

        if ($branch->company == "VENTURES" || $branch->company == "MORTUARY") {
            for ($i = 0; $i < count($acctCodes1); $i++) {
                $var = $acctCodes1[$i];
                if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70") {
                    $acctCodes1[$i] = "";
                }
            }
            for ($i = 0; $i < count($acctCodes2); $i++) {
                $var = $acctCodes2[$i];
                if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70") {
                } else {
                    $acctCodes2[$i] = "";
                }
            }
        } else {
            for ($i = 0; $i < count($acctCodes1); $i++) {
                $var = $acctCodes1[$i];
                if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70" || substr($var, 0, 2) == "80" || substr($var, 0, 2) == "90" || substr($var, 0, 4) == "1000" || substr($var, 0, 4) == "1100" || substr($var, 0, 4) == "1200") {
                    $acctCodes1[$i] = "";
                }
            }
            for ($i = 0; $i < count($acctCodes2); $i++) {
                $var = $acctCodes2[$i];
                if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70" || substr($var, 0, 2) == "80" || substr($var, 0, 2) == "90" || substr($var, 0, 4) == "1000" || substr($var, 0, 4) == "1100" || substr($var, 0, 4) == "1200") {
                } else {
                    $acctCodes2[$i] = "";
                }
            }
        }

        $acctCodes1 = collect($acctCodes1)
            ->filter() // removes empty values (including '')
            ->unique() // removes duplicates
            ->values() // reset indexes
            ->all();   // convert back to array

        $acctCodes2 = collect($acctCodes2)
            ->filter() // removes empty values (including '')
            ->unique() // removes duplicates
            ->values() // reset indexes
            ->all();   // convert back to array

        foreach ($acctCodes1 as $acct) {
            $getAcctName = LBCoa::select('acctname')
                ->where('acctcode', $acct)
                ->first();

            $getDv = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                ->join('tDvHead', function ($join) {
                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                ->where('acctcode', $acct)
                ->where('cancelled', 0)
                ->first();
            $debit  = ! $getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
            $credit = ! $getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

            $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                ->join('tDvHead', function ($join) {
                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                ->where('acctcode', $acct)
                ->where('cancelled', 1)
                ->where('canceldate', '>', $request->dateFrom)
                ->whereNotNull('jvnumber')
                ->where('jvnumber', '!=', '')
                ->where('jvnumber', '!=', '0')
                ->first();

            $debit  += ! $getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
            $credit += ! $getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;

            $data[] = [
                'AcctCode' => $acct,
                'AcctName' => $getAcctName->acctname,
                'Debit'    => $debit,
                'Credit'   => $credit,
            ];
            // ['AcctCode'] = $acct;
            // $final_data['AcctName'] = $getAcctName->acctname;
            // $final_data['Debit'] = $debit;
            // $final_data['Credit'] = $credit;

        }

        foreach ($acctCodes2 as $acct) {
            $lef2acde = substr($acct, 0, 2);
            $getDv    = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                ->join('tDvHead', function ($join) {
                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                ->where('acctcode', $acct)
                ->where('cancelled', 0)
                ->first();

            $debit  = ! $getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
            $credit = ! $getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

            $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                ->join('tDvHead', function ($join) {
                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                ->where('acctcode', $acct)
                ->where('cancelled', 1)
                ->where('canceldate', '>', $request->dateFrom)
                ->whereNotNull('jvnumber')
                ->where('jvnumber', '!=', '')
                ->where('jvnumber', '!=', '0')
                ->first();

            $debit  += ! $getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
            $credit += ! $getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;

            if ($branch->company == 'VENTURES' || $branch->company == 'MORTUARY') {
                switch ($lef2acde) {
                    case "50":
                        $n50dr += $debit;
                        $n50cr += $credit;
                        break;
                    case "60":
                        $n60dr += $debit;
                        $n60cr += $credit;
                        break;
                    case "70":
                        $n70dr += $debit;
                        $n70cr += $credit;
                        break;
                }
            } else {
                switch ($lef2acde) {
                    case "50":
                        $n50dr += $debit;
                        $n50cr += $credit;
                        break;
                    case "60":
                        $n60dr += $debit;
                        $n60cr += $credit;
                        break;
                    case "70":
                        $n70dr += $debit;
                        $n70cr += $credit;
                        break;
                    case "80":
                        $n80dr += $debit;
                        $n80cr += $credit;
                        break;
                    case "90":
                        $n90dr += $debit;
                        $n90cr += $credit;
                        break;
                    case "10":
                        $n100dr += $debit;
                        $n100cr += $credit;
                        break;
                    case "11":
                        $n110dr += $debit;
                        $n110cr += $credit;
                        break;
                    case "12":
                        $n120dr += $debit;
                        $n120cr += $credit;
                        break;
                }
            }
        }

        for ($x = 1; $x <= 8; $x++) {
            $acct    = "";
            $lenacde = "";
            if ($branch->company == 'VENTURES' || $branch->company == 'MORTUARY') {
                switch ($x) {
                    case 1:
                        $acct    = "500 ";
                        $lenacde = 4;
                        $debit   = $n50dr;
                        $credit  = $n50cr;
                        break;
                    case 2:
                        $acct    = "600 ";
                        $lenacde = 4;
                        $debit   = $n60dr;
                        $credit  = $n60cr;
                        break;
                    case 3:
                        $acct    = "700 ";
                        $lenacde = 4;
                        $debit   = $n70dr;
                        $credit  = $n70cr;
                        break;
                }
                $getAcctName = LBCoa::select('acctname')
                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                    ->orderBy('acctcode')
                    ->first();

                $data[] = [
                    'AcctCode' => $acct,
                    'AcctName' => $getAcctName->acctname,
                    'Debit'    => $debit,
                    'Credit'   => $credit,
                ];
            } else {
                switch ($x) {
                    case 1:
                        $acct    = "500 ";
                        $lenacde = 4;
                        $debit   = $n50dr;
                        $credit  = $n50cr;
                        break;
                    case 2:
                        $acct    = "600 ";
                        $lenacde = 4;
                        $debit   = $n60dr;
                        $credit  = $n60cr;
                        break;
                    case 3:
                        $acct    = "700 ";
                        $lenacde = 4;
                        $debit   = $n70dr;
                        $credit  = $n70cr;
                        break;
                    case 4:
                        $acct    = "800 ";
                        $lenacde = 4;
                        $debit   = $n80dr;
                        $credit  = $n80cr;
                        break;
                    case 5:
                        $acct    = "900 ";
                        $lenacde = 4;
                        $debit   = $n90dr;
                        $credit  = $n90cr;
                        break;
                    case 6:
                        $acct    = "1000 ";
                        $lenacde = 5;
                        $debit   = $n100dr;
                        $credit  = $n100cr;
                        break;
                    case 7:
                        $acct    = "1100 ";
                        $lenacde = 5;
                        $debit   = $n110dr;
                        $credit  = $n110cr;
                        break;
                    case 8:
                        $acct    = "1200 ";
                        $lenacde = 5;
                        $debit   = $n120dr;
                        $credit  = $n120cr;
                        break;
                }
                $getAcctName = LBCoa::select('acctname')
                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                    ->orderBy('acctcode')
                    ->first();

                if ($debit != 0 || $credit != 0) {
                    $data[] = [
                        'AcctCode' => $acct,
                        'AcctName' => $getAcctName->acctname,
                        'Debit'    => $debit,
                        'Credit'   => $credit,
                    ];
                }
            }
        }

        for ($x = 1; $x <= 8; $x++) {
            $z          = 1;
            $aa         = 0;
            $acctcde    = "";
            $acctCodes1 = [];
            $acctnme    = "";
            $lencde     = "";
            if ($branch->company == 'VENTURES' || $branch->company == 'MORTUARY') {
                switch ($x) {
                    case 1:
                        $acctcde = "50";
                        $acctnme = "DIRECT COST";
                        $lencde  = 4;
                        break;
                    case 2:
                        $acctcde = "60";
                        $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                        $lencde  = 4;
                        break;
                    case 3:
                        $acctcde = "70";
                        $acctnme = "PROVISION FOR INCOME TAX";
                        $lencde  = 4;
                        break;
                }
            } else {
                switch ($x) {
                    case 1:
                        $acctcde = "50";
                        $acctnme = "DIRECT COST";
                        $lencde  = 4;
                        break;
                    case 2:
                        $acctcde = "60";
                        $acctnme = "MARKETING AND SELLING EXPENSES";
                        $lencde  = 4;
                        break;
                    case 3:
                        $acctcde = "70";
                        $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                        $lencde  = 4;
                        break;
                    case 4:
                        $acctcde = "80";
                        $acctnme = "PARK OPERATING EXPENSE";
                        $lencde  = 4;
                        break;
                    case 5:
                        $acctcde = "90";
                        $acctnme = "HEAD OFFICE EXPENSE";
                        $lencde  = 4;
                        break;
                    case 6:
                        $acctcde = "100";
                        $acctnme = "EXECUTIVE EXPENSES";
                        $lencde  = 5;
                        break;
                    case 7:
                        $acctcde = "110";
                        $acctnme = "CENTRAL DEPARTMENT EXPENSES";
                        $lencde  = 5;
                        break;
                    case 8:
                        $acctcde = "120";
                        $acctnme = "PROVISION FOR INCOME TAX";
                        $lencde  = 5;
                        break;
                }
            }

            for ($y = 0; $y <= 9; $y++) {
                $acctcode    = $acctcde . $y . " ";
                $getAcctName = LBCoa::select('acctname')
                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                    ->orderBy('acctcode')
                    ->first();

                if ($getAcctName) {
                    $getDv = DVBody::select(DB::raw('DISTINCT(acctcode) as acctcode'))
                        ->join('tDvHead', function ($join) {
                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode', $request->brcode)
                        ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                        ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                        ->where('cancelled', 0)
                        ->get();

                    $acctCodes = collect($getDv)->flatten(1)->pluck('acctcode')->values()->toArray();
                    if (count($getDv) > 0) {
                        array_push($acctCodes1, $acctCodes);
                    }
                }
            }

            if ($x == 1) {
                if (count($acctCodes1) > 0) {
                    for ($a = 0; $a <= 9; $a++) {
                        $filcde = $acctcde . $a . " ";
                        $lencde = 4;
                        foreach ($acctCodes1 as $act => $value) {
                            foreach ($value as $ct) {
                                if (substr($ct, 0, $lencde) == $filcde) {
                                    $getLbCOA = LBCoa::select('acctname')
                                        ->where('acctcode', $ct)
                                        ->orderby('acctcode')
                                        ->first();

                                    $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode', $request->brcode)
                                        ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                                        ->where('acctcode', $ct)
                                        ->where('cancelled', 0)
                                        ->first();

                                    $debit  = ! $getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                                    $credit = ! $getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                                    $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode', $request->brcode)
                                        ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                                        ->where('acctcode', $ct)
                                        ->where('cancelled', 1)
                                        ->whereNotBetween('canceldate', [$request->dateFrom, $request->dateTo])
                                        ->where('jvnumber', '!=', '')
                                        ->whereNotNull('jvnumber')
                                        ->where('jvnumber', '!=', 0)
                                        ->first();

                                    if (! $getTotalJv) {
                                        $debit  += ! $getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                        $credit += ! $getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                                    }

                                    if ($debit > 0 || $credit > 0) {
                                        $data[] = [
                                            'AcctCode' => $ct,
                                            'AcctName' => $getLbCOA->acctname,
                                            'Debit'    => $debit,
                                            'Credit'   => $credit,
                                        ];
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                foreach ($acctCodes1 as $act => $value) {
                    foreach ($value as $ct) {
                        $getLbCOA = LBCoa::select('acctname')
                            ->where('acctcode', $ct)
                            ->orderby('acctcode')
                            ->first();

                        if ($act != "") {

                            $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                                ->join('tDvHead', function ($join) {
                                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                })
                                ->where('tDvBody.brcode', $request->brcode)
                                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                                ->where('acctcode', $ct)
                                ->where('cancelled', 0)
                                ->first();

                            $debit  = ! $getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                            $credit = ! $getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                            $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                                ->join('tDvHead', function ($join) {
                                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                })
                                ->where('tDvBody.brcode', $request->brcode)
                                ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
                                ->where('acctcode', $ct)
                                ->where('cancelled', 1)
                                ->where('canceldate', '>', $request->dateFrom)
                                ->whereNotNull('jvnumber')
                                ->where('jvnumber', '!=', '')
                                ->where('jvnumber', '!=', 0)
                                ->first();

                            if (! $getTotalJv) {
                                $debit  += ! $getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                $credit += ! $getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                            }

                            if ($debit > 0 || $credit > 0) {
                                $data[] = [
                                    'AcctCode' => $ct,
                                    'AcctName' => $getLbCOA->acctname,
                                    'Debit'    => $debit,
                                    'Credit'   => $credit,
                                ];
                            }
                        }
                    }
                }
            }
        }

        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractJVRB(Request $request)
    {
        $n50dr       = 0;
        $n50cr       = 0;
        $n60dr       = 0;
        $n60cr       = 0;
        $n70dr       = 0;
        $n70cr       = 0;
        $n80dr       = 0;
        $n80cr       = 0;
        $n90dr       = 0;
        $n90cr       = 0;
        $n100dr      = 0;
        $n100cr      = 0;
        $n110dr      = 0;
        $n110cr      = 0;
        $n120dr      = 0;
        $n120cr      = 0;
        $include_jv  = "no";
        $exclude_jv  = "";
        $allAcctCode = [];
        $acctCode1   = [];
        $acctCode2   = [];
        $data        = [];
        $getBrLoc    = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();
        $arrloop = ($getBrLoc->company == "VENTURES" || $getBrLoc->company == "MORTUARY") ? 6 : 9;

        if (($request->eoy == "before" || $request->eoy == "after") && $getBrLoc->company == "EGMPC") {
            $include_jv = "yes";
        }
        $exclude_jv = "'" . Carbon::parse($request->dateFrom)->format('Y') . "-12-201','" . Carbon::parse($request->dateFrom)->format('Y') . "'-01-202,'" . Carbon::parse($request->dateFrom)->format('Y') . "'-02-203,'" . Carbon::parse($request->dateFrom)->format('Y') . "'-02-204'";

        if ($include_jv == "yes") {
            $getJvDvHead = tJvDvHead::where('brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
            if (! $getJvDvHead) {
                return response()->json(['message' => 'No data found', 'Rows' => []], 400);
            }
        } else {
            $getJvDvHead = tJvDvHead::where('brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('jvnumber', [$exclude_jv])
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
            if (! $getJvDvHead) {
                return response()->json(['message' => 'No data found', 'Rows' => []], 400);
            }
        }

        if ($include_jv == 'yes') {
            $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvBody);

            $getDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getDvBodyDetail);

            $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvAr);

            $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvGpc);
        } else {
            $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvBody);

            $getJvDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvBodyDetail);

            $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvAr);

            $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                })
                ->where('tJvDvHead.brcode', $request->brcode)
                ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                ->where('cancelled', 0)
                ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                ->orderby('acctcode')
                ->get();

            array_push($allAcctCode, $getJvDvGpc);
        }

        $acctCode1 = collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();
        $acctCode2 = collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();

        for ($i = 0; $i < count($acctCode2); $i++) {
            $var = $acctCode2[$i];
            if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70" || substr($var, 0, 2) == "80" || substr($var, 0, 2) == "90" || substr($var, 0, 4) == "1000" || substr($var, 0, 4) == "1100" || substr($var, 0, 4) == "1200") {
                $acctCode2[$i] = "";
            }
        }
        for ($i = 0; $i < count($acctCode1); $i++) {
            $var = $acctCode1[$i];
            if (substr($var, 0, 2) == "50" || substr($var, 0, 2) == "60" || substr($var, 0, 2) == "70" || substr($var, 0, 2) == "80" || substr($var, 0, 2) == "90" || substr($var, 0, 4) == "1000" || substr($var, 0, 4) == "1100" || substr($var, 0, 4) == "1200") {
            } else {
                $acctCode1[$i] = "";
            }
        }

        $acctCode1 = collect($acctCode1)
            ->filter() // removes empty values (including '')
            ->unique() // removes duplicates
            ->values() // reset indexes
            ->all();   // convert back to array

        $acctCode2 = collect($acctCode2)
            ->filter() // removes empty values (including '')
            ->unique() // removes duplicates
            ->values() // reset indexes
            ->all();   // convert back to array

        if (count($acctCode2) > 0) {
            foreach ($acctCode2 as $account) {
                $getAcctName = LBCoa::select('acctname')
                    ->where('acctcode', $account)
                    ->first();

                if ($include_jv == 'yes') {

                    $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                        ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode', $request->brcode)
                        ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                        ->where('acctcode', $account)
                        ->where('cancelled', 0)
                        ->first();
                } else {
                    $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'), DB::raw('SUM(credit) as total2'))
                        ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode', $request->brcode)
                        ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                        ->where('acctcode', $account)
                        ->where('cancelled', 0)
                        ->first();
                }
                $debit  = ! $getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                $credit = ! $getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                if ($debit != 0 || $credit != 0) {
                    $data[] = [
                        'AcctCode' => $account,
                        'AcctName' => $getAcctName->acctname,
                        'Debit'    => $debit,
                        'Credit'   => $credit,
                    ];
                }
            }
        }
        foreach ($acctCode1 as $acct) {
            $lef2acde = substr($acct, 0, 2);
            if ($include_jv == 'yes') {
                $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                    ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvBody.brcode', $request->brcode)
                    ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                    ->where('cancelled', 0)
                    ->where('acctcode', $acct)
                    ->first();
            } else {
                $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                    ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvBody.brcode', $request->brcode)
                    ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                    ->whereNotIn("tJvDvHead.jvnumber", [$exclude_jv])
                    ->where('cancelled', 0)
                    ->where('acctcode', $acct)
                    ->first();
            }

            $debit  = ! $getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
            $credit = ! $getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

            if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'MORTUARY') {
                switch ($lef2acde) {
                    case "50":
                        $n50dr += $debit;
                        $n50cr += $credit;
                        break;
                    case "60":
                        $n60dr += $debit;
                        $n60cr += $credit;
                        break;
                    case "70":
                        $n70dr += $debit;
                        $n70cr += $credit;
                        break;
                    case "80":
                        $n80dr += $debit;
                        $n80cr += $credit;
                        break;
                    case "90":
                        $n90dr += $debit;
                        $n90cr += $credit;
                        break;
                    case "10":
                        $n100dr += $debit;
                        $n100cr += $credit;
                        break;
                }
            } else {
                switch ($lef2acde) {
                    case "50":
                        $n50dr += $debit;
                        $n50cr += $credit;
                        break;
                    case "60":
                        $n60dr += $debit;
                        $n60cr += $credit;
                        break;
                    case "70":
                        $n70dr += $debit;
                        $n70cr += $credit;
                        break;
                    case "80":
                        $n80dr += $debit;
                        $n80cr += $credit;
                        break;
                    case "90":
                        $n90dr += $debit;
                        $n90cr += $credit;
                        break;
                    case "10":
                        $n100dr += $debit;
                        $n100cr += $credit;
                        break;
                    case "11":
                        $n110dr += $debit;
                        $n110cr += $credit;
                        break;
                    case "12":
                        $n120dr += $debit;
                        $n120cr += $credit;
                        break;
                }
            }
        }

        for ($x = 1; $x <= $arrloop; $x++) {
            $acct    = "";
            $lenacde = "";
            if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'MORTUARY') {
                switch ($x) {
                    case 1:
                        $acct    = "500 ";
                        $lenacde = 4;
                        $debit   = $n50dr;
                        $credit  = $n50cr;
                        break;
                    case 2:
                        $acct    = "600 ";
                        $lenacde = 4;
                        $debit   = $n60dr;
                        $credit  = $n60cr;
                        break;
                    case 3:
                        $acct    = "700 ";
                        $lenacde = 4;
                        $debit   = $n70dr;
                        $credit  = $n70cr;
                        break;
                    case 4:
                        $acct    = "800 ";
                        $lenacde = 4;
                        $debit   = $n80dr;
                        $credit  = $n80cr;
                        break;
                    case 5:
                        $acct    = "900 ";
                        $lenacde = 4;
                        $debit   = $n90dr;
                        $credit  = $n90cr;
                        break;
                    case 6:
                        $acct    = "1000 ";
                        $lenacde = 5;
                        $debit   = $n100dr;
                        $credit  = $n100cr;
                        break;
                }
            } else {
                switch ($x) {
                    case 1:
                        $acct    = "500 ";
                        $lenacde = 4;
                        $debit   = $n50dr;
                        $credit  = $n50cr;
                        break;
                    case 2:
                        $acct    = "600 ";
                        $lenacde = 4;
                        $debit   = $n60dr;
                        $credit  = $n60cr;
                        break;
                    case 3:
                        $acct    = "700 ";
                        $lenacde = 4;
                        $debit   = $n70dr;
                        $credit  = $n70cr;
                        break;
                    case 4:
                        $acct    = "800 ";
                        $lenacde = 4;
                        $debit   = $n80dr;
                        $credit  = $n80cr;
                        break;
                    case 5:
                        $acct    = "900 ";
                        $lenacde = 4;
                        $debit   = $n90dr;
                        $credit  = $n90cr;
                        break;
                    case 6:
                        $acct    = "1000 ";
                        $lenacde = 5;
                        $debit   = $n100dr;
                        $credit  = $n100cr;
                        break;
                    case 7:
                        $acct    = "1100 ";
                        $lenacde = 5;
                        $debit   = $n110dr;
                        $credit  = $n110cr;
                        break;
                    case 8:
                        $acct    = "1200 ";
                        $lenacde = 5;
                        $debit   = $n120dr;
                        $credit  = $n120cr;
                        break;
                }
            }
            $getAcctName = LBCoa::select('acctname')
                ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                ->orderBy('acctcode')
                ->first();

            if ($debit != 0 || $credit != 0) {
                $data[] = [
                    'AcctCode' => $acct,
                    'AcctName' => $getAcctName->acctname,
                    'Debit'    => $debit,
                    'Credit'   => $credit,
                ];
            }
        }
        // end of first loop
        for ($x = 1; $x <= $arrloop; $x++) {
            $acctcde   = "";
            $acctnme   = "";
            $lencde    = "";
            $acctCodes = [];
            if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'MORTUARY') {
                switch ($x) {
                    case 1:
                        $acctcde = "50";
                        $acctnme = "DIRECT COST";
                        $lencde  = 4;
                        break;
                    case 2:
                        $acctcde = "60";
                        $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                        $lencde  = 4;
                        break;
                    case 3:
                        $acctcde = "70";
                        $acctnme = "PROVISION FOR INCOME TAX";
                        $lencde  = 4;
                        break;
                    case 4:
                        $acctcde = "80";
                        $acctnme = "PARK OPERATING EXPENSE";
                        $lencde  = 4;
                        break;
                    case 5:
                        $acctcde = "90";
                        $acctnme = "HEAD OFFICE EXPENSE";
                        $lencde  = 4;
                        break;
                    case 6:
                        $acctcde = "100";
                        $acctnme = "EXECUTIVE EXPENSES";
                        $lencde  = 5;
                        break;
                }
            } else {
                switch ($x) {
                    case 1:
                        $acctcde = "50";
                        $acctnme = "DIRECT COST";
                        $lencde  = 4;
                        break;
                    case 2:
                        $acctcde = "60";
                        $acctnme = "MARKETING AND SELLING EXPENSES";
                        $lencde  = 4;
                        break;
                    case 3:
                        $acctcde = "70";
                        $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                        $lencde  = 4;
                        break;
                    case 4:
                        $acctcde = "80";
                        $acctnme = "PARK OPERATING EXPENSE";
                        $lencde  = 4;
                        break;
                    case 5:
                        $acctcde = "90";
                        $acctnme = "HEAD OFFICE EXPENSE";
                        $lencde  = 4;
                        break;
                    case 6:
                        $acctcde = "100";
                        $acctnme = "EXECUTIVE EXPENSES";
                        $lencde  = 5;
                        break;
                    case 7:
                        $acctcde = "110";
                        $acctnme = "CENTRAL DEPARTMENT EXPENSES";
                        $lencde  = 5;
                        break;
                    case 8:
                        $acctcde = "120";
                        $acctnme = "PROVISION FOR INCOME TAX";
                        $lencde  = 5;
                        break;
                }
            }
            if ($x == 1) {
                for ($a = 0; $a <= $arrloop; $a++) {
                    $acctcode = $acctcde . $a . " ";
                    $getAcctC = [];

                    if ($include_jv == 'yes') {
                        $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                            ->join('tJvDvHead', function ($join) {
                                $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvHead.brcode', $request->brcode)
                            ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                            ->where('cancelled', 0)
                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                            ->get();
                    } else {
                        $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                            ->join('tJvDvHead', function ($join) {
                                $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvHead.brcode', $request->brcode)
                            ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                            ->where('cancelled', 0)
                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                            ->whereNotIn('tJvDvHead.jvnumber', [$exclude_jv])
                            ->get();
                    }
                    foreach ($getAcctC as $acct) {
                        $getAcctName = LBCoa::select('acctname')
                            ->where("acctcode", $acct->acctcode)
                            ->orderBy('acctcode')
                            ->first();
                        if ($getAcctName) {
                            if ($include_jv == 'yes') {
                                $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                                    ->join('tJvDvHead', function ($join) {
                                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                    })
                                    ->where('tJvDvBody.brcode', $request->brcode)
                                    ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                                    ->where('cancelled', 0)
                                    ->where('acctcode', $acct->acctcode)
                                    ->first();
                            } else {
                                $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                                    ->join('tJvDvHead', function ($join) {
                                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                    })
                                    ->where('tJvDvBody.brcode', $request->brcode)
                                    ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                                    ->whereNotIn("tJvDvHead.jvnumber", [$exclude_jv])
                                    ->where('cancelled', 0)
                                    ->where('acctcode', $acct->acctcode)
                                    ->first();
                            }
                        }
                        $debit  = ! $getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                        $credit = ! $getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                        if ($debit != 0 || $credit != 0) {
                            $data[] = [
                                'AcctCode' => $acct->acctcode,
                                'AcctName' => $getAcctName->acctname,
                                'Debit'    => $debit,
                                'Credit'   => $credit,
                            ];
                        }
                    }
                }
            } else {
                for ($i = 0; $i <= $arrloop; $i++) {
                    $acct        = $acctcde . $i . " ";
                    $getAcctName = LBCoa::select('acctname')
                        ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                        ->orderBy('acctcode')
                        ->first();

                    if ($getAcctName) {
                        if ($include_jv == 'yes') {
                            $getAcct = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                ->join('tJvDvHead', function ($join) {
                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                })
                                ->where('tJvDvBody.brcode', $request->brcode)
                                ->whereBetween('tJvDvHead.bookdate', [$request->dateFrom, $request->dateTo])
                                ->where('cancelled', 0)
                                ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                ->get();
                            if (count($getAcct) > 0) {
                                array_push($acctCodes, $getAcct);
                            }
                        } else {
                            $getAcct = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                ->join('tJvDvHead', function ($join) {
                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                })
                                ->where('tJvDvBody.brcode', $request->brcode)
                                ->whereBetween('tJvDvHead.bookdate', [$request->dateFrom, $request->dateTo])
                                ->whereNotIn("tJvDvHead.jvnumber", [$exclude_jv])
                                ->where('cancelled', 0)
                                ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                ->get();
                            if (count($getAcct) > 0) {
                                array_push($acctCodes, $getAcct);
                            }
                        }
                    }
                }
                if (count($acctCodes) > 0) {

                    foreach ($acctCodes as $key => $accts) {
                        foreach ($accts as $acct) {
                            $getAcctName = LBCoa::select('acctname')
                                ->where("acctcode", $acct->acctcode)
                                ->orderBy('acctcode')
                                ->first();

                            if ($getAcctName) {
                                if ($include_jv == 'yes') {
                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                                        ->join('tJvDvHead', function ($join) {
                                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                        })
                                        ->where('tJvDvBody.brcode', $request->brcode)
                                        ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                                        ->where('cancelled', 0)
                                        ->where('acctcode', $acct->acctcode)
                                        ->first();
                                } else {
                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"), DB::raw("SUM(credit) as total2"))
                                        ->join('tJvDvHead', function ($join) {
                                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                        })
                                        ->where('tJvDvBody.brcode', $request->brcode)
                                        ->whereBetween('bookdate', [$request->dateFrom, $request->dateTo])
                                        ->whereNotIn("tJvDvHead.jvnumber", [$exclude_jv])
                                        ->where('cancelled', 0)
                                        ->where('acctcode', $acct->acctcode)
                                        ->first();
                                }

                                $debit  = ! $getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                                $credit = ! $getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                                if ($debit != 0 || $credit != 0) {
                                    $data[] = [
                                        'AcctCode' => $acct->acctcode,
                                        'AcctName' => $getAcctName->acctname,
                                        'Debit'    => $debit,
                                        'Credit'   => $credit,
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractCDR(Request $request)
    {
        $brcode = "";
        if ($request->brcode == "001" || $request->brcode == "011") {
            $brcode = "'001', '011'";
        } else {
            $brcode = $request->brcode;
        }

        $data         = [];
        $getcheckData = CheckBook::selectRaw("DISTINCT bankname,acctnum")
            ->whereIn('brcode', [$brcode])
            ->orderby('bankname')
            ->get();
        if (empty($getcheckData)) {
            return response()->json(['message' => 'No Record Found', 'Row' => []], 400);
        }

        foreach ($getcheckData as $chkData) {
            $getDvChkData = DVCheckData::whereIN('brcode', [$brcode])
                ->where('bank', $chkData->bankname)
                ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                ->where('checkstatus', '<', 5)
                ->orderby('checknumber')
                ->orderby('checkdate')
                ->get();
            if (empty($getDvChkData)) {
                continue;
            }
            foreach ($getDvChkData as $dvCdata) {
                $dvCdata->cstat = "";
                switch ($dvCdata->checkstatus) {
                    case 0:
                        $dvCdata->cstat = "PREPARED";
                        break;
                    case 1:
                        $dvCdata->cstat = "RELEASED";
                        break;
                    case 2:
                        $dvCdata->cstat = "CLEARED";
                        break;
                    case 3:
                        $dvCdata->cstat = "CANCELLED";
                        break;
                    case 4:
                        $dvCdata->cstat = "CANCELLED";
                        break;
                    default:
                        $dvCdata->cstat = "";
                }
                if ($dvCdata->checkstatus == 4 && $dvCdata->cancelledfrom != 'jv') {
                    $dvCdata->cstat       = "";
                    $dvCdata->checkamount = 0;
                    $dvCdata->payee       = "";
                }
                $data[] =
                    [
                        'Date'     => $dvCdata->checkdate,
                        'Payee'    => $dvCdata->payee,
                        'RFV'      => '',
                        'DV'       => $dvCdata->dvnumber,
                        'CK'       => $dvCdata->checknumber,
                        'CheckAmt' => $dvCdata->checkamount,
                        'CStat'    => $dvCdata->cstat,
                    ];
            }
            if ($request->brcode != '001') {
                $getRfvHead = RFVHead::where('brcode', $request->brcode)
                    ->where('bankname', $chkData->bankname)
                    ->where('cancelled', 0)
                    ->where('chknumber', '<>', '')
                    ->whereNotNull('chknumber')
                    ->whereBetween('chkdate', [$request->dateFrom, $request->dateTo])
                    ->orderby('chknumber')
                    ->orderby('chkdate')
                    ->get();

                foreach ($getRfvHead as $rfvData) {
                    $prevchknum     = 0;
                    $rfvData->cstat = "RELEASED";
                    $payee          = trim(str_replace("xxx", "", $rfvData->recipient));
                    if (($pos = strpos($payee, "[")) !== false) {
                        $payee = substr($payee, 0, $pos);
                    }
                    if ($prevchknum == 0) {
                        $prevchknum = $rfvData->chknumber;
                    } else {
                        $chkNum = $prevchknum + 1;
                        $loop   = $rfvData->chknumber - $chkNum;
                        if ($loop > 0 && $loop <= 10) {
                            for ($ix = 0; $ix <= $loop; $ix++) {
                                $newchknum         = $prevchknum + $ix;
                                $getCancelledCheck = CancelledCheck::whereIn('brcode', [$brcode])
                                    ->where(DB::raw("CAST(chknum as numeric(20,0))"), $newchknum)
                                    ->where('bankname', $rfvData->bankname)
                                    ->first();
                                if ($getCancelledCheck) {
                                    $data[] =
                                        [
                                            'Date'     => $getCancelledCheck->canceldate,
                                            'Payee'    => "C A N C E L L E D",
                                            'RFV'      => '',
                                            'DV'       => '',
                                            'CK'       => $getCancelledCheck->chknum,
                                            'CheckAmt' => '',
                                            'CStat'    => 'CANCELLED',
                                        ];
                                }
                            }
                            $prevchknum = $newchknum;
                            continue;
                        }
                    }

                    $data[] =
                        [
                            'Date'     => $rfvData->chkdate,
                            'Payee'    => $payee,
                            'RFV'      => $rfvData->rfvnum,
                            'DV'       => '',
                            'CK'       => $rfvData->chknum,
                            'CheckAmt' => $rfvData->rfvamount,
                            'CStat'    => $rfvData->cstat,
                        ];
                }
            }
        }
        // return $data;
        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractSCD(Request $request)
    {
        $d1 = Carbon::parse($request->dateFrom);
        $d2 = Carbon::parse($request->dateTo);
        $dif2 = $d1->diffInDays($d2);

        $getSched = DVCheckData::select('brcode', 'dvnumber', 'checknumber', 'bank', 'releasedby', 'checkstatus')
            ->whereNOTNULL('releasedon')
            ->whereNULL('releasedon')
            ->where(function ($query) {
                $query->orwhere('releasedon', '')
                    ->orWhere('checkstatus', 0);
            })
            ->get();

        if (empty($getSched)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }

        foreach ($getSched as $scData) {
            $pos = stripos($scData->releasedby, "[");

            if ($pos > 0) {
                $nmonth = substr($scData->releasedby, $pos + 5, 2);
                $nday = substr($scData->releasedby, $pos + 7, 2);
                $nyear = substr($scData->releasedby, $pos + 1, 4);
                $mydate =  Carbon::createFromDate($nyear, $nmonth, $nday)->format('m/d/Y');
                DVCheckData::where('brcode', $scData->brcode)
                    ->where('dvnumber', $scData->dvnumber)
                    ->where('bank', $scData->bank)
                    ->where('checknumber', $scData->checknumber)
                    ->update([
                        'releasedon' => $mydate,
                    ]);
            }
            if ($scData->checkstatus == 0) {
                DVCheckData::where('brcode', $scData->brcode)
                    ->where('dvnumber', $scData->dvnumber)
                    ->where('bank', $scData->bank)
                    ->where('checknumber', $scData->checknumber)
                    ->update([
                        'checkstatus' => 1
                    ]);
            }
        }

        $getChkData = [];
        if ($request->brcode != "") {
            $getchkData = DvCheckData::where('brcode', $request->brcode)
                ->where('checkstatus', 1)
                ->whereNOTNULL('releasedon')
                ->whereBetween('releasedon', [$request->dateFrom, $request->dateTo])
                ->first();
        } else {
            $getchkData = DvCheckData::where('checkstatus', 1)
                ->whereNOTNULL('releasedon')
                ->whereBetween('releasedon', [$request->dateFrom, $request->dateTo])
                ->first();
        }
        if (empty($getchkData)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }

        $data = [];
        $final_data = [];
        for ($ix = 0; $ix <= $dif2; $ix++) {
            $startDate = Carbon::parse($request->dateFrom)->addDays($ix)->format('m/d/Y');
            // echo $startDate. "\n";

            $getDvData = [];
            if ($request->brcode != '') {
                $getsoloData = DvCheckData::select(DB::raw("checknumber"))
                    ->leftjoin('lbIAPSUsers', 'tDvChkData.brcode', '=', 'lbIAPSUsers.brcode')
                    ->where('tDvChkData.brcode', $request->brcode)
                    ->where('checkstatus', 1)
                    ->whereNOTNULL('releasedon')
                    ->where('releasedon', $startDate)
                    ->first();

                if (!empty($getsoloData)) {
                    $getDvData = DvCheckData::selectRaw("DISTINCT brloc")
                        ->leftJoin('lbIAPSUsers', 'tDvChkData.brcode', '=', 'lbIAPSUsers.brcode')
                        ->where('tDvChkData.brcode', $request->brcode)
                        ->where('checkstatus', 1)
                        ->whereNOTNULL('releasedon')
                        ->where('releasedon', $startDate)
                        ->orderby('brloc')
                        ->get();
                }
            } else {
                $getsoloData = DvCheckData::select(DB::raw("checknumber"))
                    ->leftjoin('lbIAPSUsers', 'tDvChkData.brcode', '=', 'lbIAPSUsers.brcode')
                    ->where('checkstatus', 1)
                    ->whereNOTNULL('releasedon')
                    ->where('releasedon', $startDate)
                    ->first();
                if (!empty($getsoloData)) {
                    $getDvData = DvCheckData::selectRaw("DISTINCT brloc")
                        ->leftJoin('lbIAPSUsers', 'tDvChkData.brcode', '=', 'lbIAPSUsers.brcode')
                        ->where('checkstatus', 1)
                        ->whereNOTNULL('releasedon')
                        ->where('releasedon', $startDate)
                        ->orderby('brloc')
                        ->get();
                }
            }
            if (count($getDvData) > 0) {
                foreach ($getDvData as $dvData) {
                    $getAllDvData = DvCheckData::select('tDvChkData.*', 'brloc')
                        ->leftJoin('lbIAPSUsers', 'tDvChkData.brcode', '=', 'lbIAPSUsers.brcode')
                        ->where('checkstatus', 1)
                        ->whereNOTNULL('releasedon')
                        ->where('releasedon', $startDate)
                        ->where('brloc', $dvData->brloc)
                        ->where('lbIAPSUsers.empid', 274)
                        ->orderby('bank')
                        ->orderby('checknumber')
                        ->get();
                    if (!empty($getAllDvData)) {
                        foreach ($getAllDvData as $ckData) {
                            $payee = trim(str_replace("xxx", "", $ckData->payee));
                            if (($pos = strpos($payee, "[")) !== false) {
                                $payee = substr($payee, 0, $pos);
                            }
                            $data[] =
                                [
                                    'Branch'   => $dvData->brloc,
                                    'Date'     => $ckData->checkdate,
                                    'Payee'    => $payee,
                                    'Bank'     => $ckData->bank,
                                    'DV'       => $ckData->dvnumber,
                                    'CK'       => $ckData->checknumber,
                                    'CheckAmt' => $ckData->checkamount,
                                ];
                        }
                    }
                }
            }
        }
        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractCRB5(Request $request)
    {
        $brcode = "";
        $data   = [];
        if ($request->brcode == "001" || $request->brcode == "011") {
            $brcode = "'001','011'";
        } else {
            $brcode = $request->brcode;
        }

        $getBankNames = CheckBook::selectRaw("DISTINCT bankname, acctnum")
            ->whereIN('brcode', [$brcode])
            ->orderby('bankname')
            ->get();

        if (empty($getBankNames)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }
        $pastMonth = Carbon::parse($request->dateFrom)->subMonth(6)->format('Y-m-d');


        foreach ($getBankNames as $bank) {
            $getdvCheckData = DVCheckData::whereIN('brcode', [$brcode])
                ->where('bank', $bank->bankname)
                ->where('checkdate', '<', $pastMonth)
                ->where(function ($query) use ($request) {
                    $query->orwhere('checkstatus', '<', 2)
                        ->orWhere('cancelledon', '>', $request->dateTo);
                })
                ->get();

            if (!empty($getdvCheckData)) {
                foreach ($getdvCheckData as $chkData) {
                    $payee = trim(str_replace("xxx", "", $chkData->payee));
                    if (($pos = strpos($payee, "[")) !== false) {
                        $payee = substr($payee, 0, $pos);
                    }
                    $data[] =
                        [
                            'Bank'     => $bank->bankname,
                            'Date'     => $chkData->checkdate,
                            'Payee'    => $payee,
                            'DV'       => $chkData->dvnumber,
                            'CK'       => $chkData->checknumber,
                            'CheckAmt' => $chkData->checkamount,
                        ];
                }
            }

            $getdvCheckData = DVCheckData::whereIN('brcode', [$brcode])
                ->where('bank', $bank->bankname)
                ->whereBetween('checkdate', [$pastMonth, $request->dateTo])
                ->where('checkstatus', '<=', 3)
                ->orderby('checknumber')
                ->get();

            if (!empty($getdvCheckData)) {
                foreach ($getdvCheckData as $chkData) {
                    $payee = trim(str_replace("xxx", "", $chkData->payee));
                    if (($pos = strpos($payee, "[")) !== false) {
                        $payee = substr($payee, 0, $pos);
                    }
                    if ($chkData->cancelledon > $request->dateTo || $chkData->cancelledon == '') {
                        if ($chkData->clearedon > $request->dateTo || $chkData->clearedon == '') {
                            if ($chkData->releasedon > $chkData->checkdate || $chkData->releasedon == '' || $chkData->clearedon > $request->dateTo || $chkData->clearedon == '') {
                                $data[] =
                                    [
                                        'Bank'     => $bank->bankname,
                                        'Date'     => $chkData->checkdate,
                                        'Payee'    => $payee,
                                        'DV'       => $chkData->dvnumber,
                                        'CK'       => $chkData->checknumber,
                                        'CheckAmt' => $chkData->checkamount,
                                    ];
                            }
                        }
                    }
                }
            }
        }
        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractScAdvances(Request $request)
    {
        $getData = LBCoa::select('acctcode', 'acctname')
            ->distinct()
            ->where(function ($query) {
                $query->whereRaw("LEFT(acctname, 7) = 'ADVANCE'")
                    ->orWhereIn('acctcode', [
                        '100 500-02',
                        '100 500-06',
                        '100 500-07',
                        '100 500-09'
                    ]);
            })
            ->orderBy('acctcode')
            ->orderBy('acctname')
            ->get();
        if (empty($getData)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }
        $final_data = [];

        foreach ($getData as $data) {

            $getDvData = DvBody::selectRaw("tDvHead.*,debit,credit")
                ->leftjoin('tDvHead', function ($join) {
                    $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                })
                ->where('tDvBody.acctcode', $data->acctcode)
                ->whereBetween('tDvHead.dvdate', [$request->dateFrom, $request->dateTo])
                ->where('tDvHead.brcode', $request->brcode)
                ->where(function ($query) {
                    $query->orwhere('cancelled', 0)
                        ->orwhere('jvnumber', '!=', '');
                })
                ->orderby('tDvHead.dvnumber')
                ->get();
            if (count($getDvData) > 0) {
                foreach ($getDvData as $dvData) {

                    $final_data[] = [
                        'acctname' => $data->acctname,
                        'acctcode' => $data->acctcode,
                        'dvnumber' => $dvData->dvnumber,
                        'dvdate'   => $dvData->dvdate,
                        'particulars' => $dvData->payee,
                        'debit'    => $dvData->debit,
                        'credit'   => $dvData->credit,
                    ];
                }
            }
        }

        if (count($final_data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $final_data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractDcr(Request $request)
    {
        $getOrMast = DB::connection('HO_IARS')
            ->table('tOrMast')
            ->where('brcode', $request->brcode)
            ->whereBetween('OrDate', [$request->dateFrom, $request->dateTo])
            ->orderby('brcode')
            ->orderby('OrNumber')
            ->get();


        if (empty($getOrMast)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }
        $data = [];
        foreach ($getOrMast as $orData) {
            $Cancelled = $orData->Cancelled;
            $lcPayee   = $Cancelled == 1 ? 'C A N C E L L E D' : "";

            $final_data['AcctCode'] = "";
            $final_data['cCredit']  = "";
            $final_data['cDebit']   = "";
            $final_data['Date'] = $orData->OrDate;
            $final_data['ContractNumber'] = "";
            $final_data['Buyer']  = $lcPayee;
            $final_data['ORNum'] = trim($orData->OrNumber);
            $final_data['CheckNum'] = trim($orData->CheckNumber);
            $final_data['Cash'] = 0;
            $final_data['Full'] = 0;
            $final_data['Install'] = 0;
            $final_data['Downp'] = 0;
            $final_data['Evat'] = 0;

            if ($Cancelled == 0) {
                $getOrBody = DB::connection('HO_IARS')
                    ->table('tOrDetail')
                    ->where('OrNumber', $orData->OrNumber)
                    ->orderby('GLCode')
                    ->get();
                $final_data['ContractNumber'] = trim($orData->RefNumber);
                $final_data['Buyer']  = trim($orData->RecFromName);
                $final_data['CheckNum']  = trim($orData->CheckNumber);

                if (count($getOrBody) > 0) {
                    if ($orData->VAT == '0.12') {
                        $final_data['Evat'] = $orData->Credit * 12 / 112;
                    }

                    foreach ($getOrBody as $orBodyData) {
                        $subcode1 = trim(substr($orBodyData->GLCode, 0, 10));
                        $subcode2 = trim(substr($orBodyData->GLCode, 0, 7));
                        if ($subcode1 == "100 100-02") {
                            $final_data['Cash'] += $orBodyData->Debit - $orBodyData->Credit;
                        } elseif ($subcode2 == "400 100" || $subcode2 == "100 200") {
                            $final_data['Install'] += $orBodyData->Credit - $orBodyData->Debit;
                        } else {
                            $final_data['AcctCode'] .= $orBodyData->GLCode . "<br>";
                            $final_data['cCredit']  .= number_format($orBodyData->Credit, 2) . "<br>";
                            $final_data['cDebit']   .= number_format($orBodyData->Debit, 2) . "<br>";
                        }
                    }
                }
            }
            array_push($data, $final_data);
        }

        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractJvm(Request $request)
    {
        $getJV = tJvDvHead::select('jvdate', 'jvnumber', 'particulars', 'bookdate', 'encoded')
            ->where('brcode', $request->brcode)
            ->whereBetween(DB::raw("CAST(jvdate as DATE)"), [$request->dateFrom, $request->dateTo])
            ->get();

        if (empty($getJV)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }
        $data = [];
        foreach ($getJV as $jvData) {
            $encoded = explode('-', $jvData->encoded);
            $empid = intval($encoded[0]);
            $getDivision = Employee::select('Division')
                ->where('EmpID', $empid)
                ->where('Division', '!=', "Eternal Gardens - Head Office")
                ->first();
            if ($getDivision) {
                $data[] = [
                    "JvDate" => $jvData->jvdate,
                    "JvNum" => $jvData->jvnumber,
                    "Particulars" => $jvData->particulars,
                    "BookDate" => $jvData->bookdate,
                ];
            }
        }
        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractDvm(Request $request)
    {
        $getDvHead = DVHead::select('dvnumber', 'dvdate', 'particulars', 'encoded', 'edited')
            ->where('brcode', $request->brcode)
            ->whereBetween('dvdate', [$request->dateFrom, $request->dateTo])
            ->orderby('dvdate')
            ->get();

        if (empty($getDvHead)) {
            return response()->json(['message' => 'No Record Found', 'Rows' => []], 400);
        }
        $data = [];
        foreach ($getDvHead as $dvData) {
            $arrEncoded = explode('-', $dvData->encoded);
            $arrEdited = explode('-', $dvData->edited);

            $edited = intval($arrEdited[0]);
            $encoded = intval($arrEncoded[0]);

            $getEmp = Employee::selectRaw("RTRIM(Fname) + ' ' + LEFT(Mname,1) + ' '+ RTRIM(Lname) + ' ' + COALESCE(RTRIM(Suffix),'') as cname")
                ->where('EmpID', $encoded)
                ->where('Division', '!=', 'Eternal Gardens - Head Office')
                ->first();

            if ($getEmp) {
                $getEdited = Employee::selectRaw("RTRIM(Fname) + ' ' + LEFT(Mname,1) + ' '+ RTRIM(Lname) + ' ' + COALESCE(RTRIM(Suffix),'') as cname")
                    ->where('EmpID', $edited)
                    ->where('Division', '=', 'Eternal Gardens - Head Office')
                    ->first();
                if ($getEdited) {
                    $data[] = [
                        "DvDate" => $dvData->dvdate,
                        "DvNum" => $dvData->dvnumber,
                        "Particulars" => $dvData->particulars,
                        "Encoded" => $getEmp->cname,
                        "Edited" => $getEdited->cname,
                    ];
                }
            }
        }
        if (count($data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }
    public function extractDrSi(Request $request)
    {
        $getInvoice = InvoiceEntry::select('transdate', 'referencedoc', 'referencenum', 'supplier', 'particulars', 'jvnumber', 'dvnumber')
            ->where('brcode', $request->brcode)
            ->whereBetween(DB::raw("CAST(transdate as DATE)"), [$request->dateFrom, $request->dateTo])
            ->orderby('transdate')
            ->get();

        if (count($getInvoice) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $getInvoice]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }

    public function extractCFR(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '10G');
        $looping  = new ForLooping();
        $getBrLoc   = LBBranch::select('company')
            ->where('brcode', $request->brcode)
            ->first();
        $accts = array();
        $dvnums = $looping->checkingForCashFlow($request);

        $vp_code = "200 100";
        $withholding = "200 500-04";
        $nothinclude = "";
        if ($getBrLoc->company == "CREMATORY" || $getBrLoc->company == "KIA") {
            $vp_code = "200 200";
            $withholding = "200 400-04";
        } elseif ($getBrLoc->company == "VENTURES") {
            $vp_code = "200 200";
            $nothinclude = "100 800-01";
            $withholding = "200 400-04";
        }

        $header = array();

        foreach ($dvnums['accountnumbers'] as $actData) {
            $getAcctCode = CheckBook::select('acctcode')
                ->where('bankname', $actData['bank'])
                ->where('acctnum', $actData['accountnumber'])
                ->first();
            if ($getAcctCode) {
                $header[] = [
                    "type" => "bank",
                    "acctcode" => $getAcctCode->acctcode,
                    "acctname" => $actData['bank'],
                ];
            }
        }

        foreach ($dvnums['dvnumbers'] as $dvData) {
            $getDvBody = DVHead::select('tDvBody.acctcode', 'tDvBody.acctname')
                ->leftjoin('tDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBody.brcode')
                        ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->where('tDvHead.dvnumber', $dvData->dvnumber)
                ->get();

            if (!empty($getDvBody)) {
                foreach ($getDvBody as $bodyData) {

                    if ($bodyData->acctcode != $vp_code && $bodyData->acctcode != $nothinclude) {
                        if (!in_array($bodyData->acctcode, array_column($header, 'acctcode'))) {
                            $header[] = [
                                "type" => 'coa',
                                "acctcode" => $bodyData->acctcode,
                                "acctname" => $bodyData->acctname,
                            ];
                        }
                    }
                }
            }

            $getJvbody = DVHead::select('tJvDvBody.acctcode', 'tJvDvBody.acctname')
                ->leftjoin('tJvDvBody', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })
                ->where('tDvHead.brcode', $request->brcode)
                ->where('tDvHead.jvnumber', $dvData->dvnumber)
                ->get();

            if (!empty($getDvBody)) {
                foreach ($getJvbody as $jvBody) {
                    if ($jvBody->acctcode != $vp_code && $jvBody->acctcode != $nothinclude) {
                        if (!in_array($jvBody->acctcode, array_column($header, 'acctcode'))) {
                            $header[] = [
                                "type" => 'coa',
                                "acctcode" => $jvBody->acctcode,
                                "acctname" => $jvBody->acctname,
                            ];
                        }
                    }
                }
            }
        }

        if (!empty($dvnums['dvheads'])) {
            foreach ($dvnums['dvheads'] as $dvHead) {
                $getDvBody = DVHead::select('tDvBody.acctcode', 'tDvBody.acctname')
                    ->leftjoin('tDvBody', function ($join) {
                        $join->on('tDvHead.brcode', '=', 'tDvBody.brcode
                    ')
                            ->on('tDvHead.dvnumber', '=', 'tDvBody.dvnumber');
                    })
                    ->where('tDvHead.brcode', $request->brcode)
                    ->where('tDvHead.dvnumber', $dvHead->dvnumber)
                    ->get();

                if (!empty($getDvBody)) {
                    foreach ($getDvBody as $bodyData) {
                        if ($bodyData->acctcode != $vp_code && $bodyData->acctcode != $nothinclude) {
                            if (!in_array($jvBody->acctcode, array_column($header, 'acctcode'))) {
                                $header[] = [
                                    "type" => 'ca',
                                    "acctcode" => $bodyData->acctcode,
                                    "acctname" => $bodyData->acctname,
                                ];
                            }
                        }
                    }
                }

                $getJvBody = DVHead::select('tJvDvBody.acctcode', 'tJvDvBody.acctname')
                    ->leftjoin('tJvDvBody', function ($join) {
                        $join->on('tDvHead.brcode', '=', 'tJvDvBody.brcode')
                            ->on('tDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                    })
                    ->where('tDvHead.brcode', $request->brcode)
                    ->where('tDvHead.jvnumber', $dvHead->dvnumber)
                    ->get();

                if (!empty($getJvBody)) {
                    foreach ($getJvBody as $jvBody) {
                        if ($jvBody->acctcode != $vp_code && $jvBody->acctcode != $nothinclude) {
                            if (!in_array($jvBody->acctcode, array_column($header, 'acctcode'))) {
                                $header[] = [
                                    "type" => 'coa',
                                    "acctcode" => $jvBody->acctcode,
                                    "acctname" => $jvBody->acctname,
                                ];
                            }
                        }
                    }
                }
            }
        }

        $final_data = array();
        $crArray = array();

        for ($ix = 0; $ix <= 13; $ix++) {
            $srcac = "";
            $lenme = "";
            if ($ix >= 1 && $ix <= 12) {
                $srcac = $ix . "00";
                if ($ix >= 1 && $ix <= 9) {
                    $lenme = 2;
                } else {
                    $lenme = 3;
                }
                for ($iy = 0; $iy <= 9; $iy++) {
                    $tmpac = substr($srcac, 0, $lenme) . $iy . " ";
                    $lentmp = strlen($tmpac);

                    foreach ($header as $headData) {
                        $totalDr = 0;
                        $totalCr = 0;
                        $ac = substr(trim($headData['acctcode']), 0, $lentmp);
                        if ($ac == $tmpac) {

                            if ($headData['type'] == 'bank') {
                                $getDvNumbers = DvCheckData::select(DB::raw('DISTINCT dvnumber'))
                                    ->where('brcode', $request->brcode)
                                    ->where('bank', $headData['acctname'])
                                    ->where(function ($query) use ($request) {
                                        $query->orwhere('checkstatus', '!=', 4)
                                            ->orWhere(function ($query) use ($request) {
                                                $query->where('cancelledfrom', 'JV')
                                                    ->where('cancelledon', '<=', $request->dateTo);
                                            });
                                    })
                                    ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                    ->get();
                                if (count($getDvNumbers) > 0) {
                                    foreach ($getDvNumbers as $dvnum) {
                                        $getDvDate = DvHead::select('dvdate')
                                            ->where('brcode', $request->brcode)
                                            ->where('dvnumber', $dvnum->dvnumber)
                                            ->first();
                                        // $final_data['DvDate'] = $getDvDate ? $getDvDate->dvdate : "";
                                        $countDvNumb = DvCheckData::selectRaw("COUNT(dvnumber) as ctr")
                                            ->where('brcode', $request->brcode)
                                            ->where('dvnumber', $dvnum->dvnumber)
                                            ->where('bank', $headData['acctname'])
                                            ->where('checkstatus', '<', 4)
                                            ->first();

                                        if ($countDvNumb->ctr > 1) {
                                            $sumCheckAmount = DvCheckData::selectRaw("SUM(checkamount) as total")
                                                ->where('checkstatus', '<', 4)
                                                ->where('brcode', $request->brcode)
                                                ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                                ->where('dvnumber', $dvnum->dvnumber)
                                                ->where('bank', $headData['acctname'])
                                                ->first();
                                        } else {
                                            $sumCheckAmount = DvCheckData::selectRaw("checkamount as total")
                                                ->where('brcode', $request->brcode)
                                                ->where('dvnumber', $dvnum->dvnumber)
                                                ->where(function ($query) use ($request) {
                                                    $query->where('checkstatus', '!=', 4)
                                                        ->orWhere(function ($query) use ($request) {
                                                            $query->where('cancelledfrom', 'JV')
                                                                ->where('cancelledon', '<=', $request->dateTo);
                                                        });
                                                })
                                                ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                                ->where('bank', $headData['acctname'])
                                                ->orderby('checkdate', 'desc')
                                                ->first();
                                        }
                                        if ($sumCheckAmount) {
                                            $totalCr += $sumCheckAmount->total;

                                            $final_data[] = [
                                                "AcctCode" => $headData['acctcode'],
                                                "AcctTitle" => $headData['acctname'],
                                                "DvNumber" => $dvnum->dvnumber,
                                                "DvDate" => $getDvDate ? $getDvDate->dvdate : "",
                                                "Debit" => 0,
                                                "Credit" => $sumCheckAmount->total
                                            ];
                                            $crArray[] = [
                                                "dvno" => $dvnum->dvnumber,
                                                "cr" => $sumCheckAmount->total,
                                            ];
                                        }
                                    }
                                }

                                foreach ($dvnums['dvnumbers'] as $dvData) {

                                    $getDvHead = DVHead::select('dvdate', 'jvnumber')
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    if (!$getDvHead) {
                                        $jvnochk = 0;
                                    } else {
                                        $jvnochk =  $getDvHead->jvnumber;
                                    }

                                    $getDebitTotal = DVBody::select(DB::raw("SUM(debit) as total1"))
                                        ->where('brcode', $request->brcode)
                                        ->where('acctcode', $headData['acctcode'])
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    $rate_cr = 1;
                                    $debit = !$getDebitTotal || is_null($getDebitTotal->total1) ? 0 : $getDebitTotal->total1;
                                    foreach ($crArray as $rec) {
                                        $tmp_dvno = trim($rec["dvno"]);
                                        $tmp_cr = round(floatval($rec["cr"]), 2);
                                        if ($dvData['dvnumber'] == $tmp_dvno) {
                                            if ($tmp_cr < $debit) {
                                                $rate_cr = round($tmp_cr / $debit, 12);
                                                break;
                                            }
                                        }
                                    }
                                    if ($debit != 0) {

                                        $final_data[] = [
                                            "AcctCode" => $headData['acctcode'],
                                            "AcctTitle" => $headData['acctname'],
                                            "DvNumber" => $dvnum->dvnumber,
                                            "DvDate" => $getDvHead->dvdate,
                                            "Debit" => 0,
                                            "Credit" => $sumCheckAmount->total
                                        ];
                                    }
                                }
                            } else {
                                foreach ($dvnums['dvnumbers'] as $dvData) {
                                    $getDvHead = DVHead::select('dvdate', 'jvnumber')
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    if (!$getDvHead) {
                                        $jvnochk = 0;
                                    } else {
                                        $jvnochk =  $getDvHead->jvnumber;
                                    }

                                    $getDebitCreditTotal = DVBody::select(DB::raw("SUM(debit) as total1,SUM(credit) as total2"))
                                        ->where('brcode', $request->brcode)
                                        ->where('acctcode', $headData['acctcode'])
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    $rate_cr = 1;
                                    $debit = !$getDebitCreditTotal || is_null($getDebitCreditTotal->total1) ? 0 : $getDebitCreditTotal->total1;
                                    $credit = !$getDebitCreditTotal || is_null($getDebitCreditTotal->total2) ? 0 : $getDebitCreditTotal->total2;

                                    $getCheckAmt = DVCheckData::select(DB::raw("SUM(checkamount) as total"))
                                        ->where('brcode', $request->brcode)
                                        ->where('checkstatus', '<=', 2)
                                        ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();

                                    $ncr1 = !$getCheckAmt || is_null($getCheckAmt->total) ? 0 : $getCheckAmt->total;
                                    $getTotal = DVBody::select(DB::raw("SUM(credit) as total"))
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->where('acctcode', $vp_code)
                                        ->first();
                                    $ndr1 = !$getTotal || is_null($getTotal->total) ? 0 : $getTotal->total;
                                    $rate_cr = 0;
                                    if ($ncr1 == 0 && $ndr1 == 0) {
                                        $rate_cr = 0;
                                    } elseif ($ncr1 > 0 && $ndr1 > 0) {
                                        $rate_cr = round($ncr1 / $ndr1, 12);
                                    } else {
                                        $rate_cr = $ncr1;
                                    }
                                    $debit = round($debit * $rate_cr, 2);
                                    $withTax = round($debit * 0.1, 2);
                                    $tendwndr = $debit - $withTax;

                                    if ($headData['acctcode'] == $withholding) {
                                        $getDvChkData = DVCheckData::where('brcode', $request->brcode)
                                            ->where('dvnumber', $dvData['dvnumber'])
                                            ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                            ->first();
                                        if ($getDvChkData->checkstatus != 4) {
                                            $Dvbody = DVBody::where('brcode', $request->brcode)
                                                ->where('dvnumber', $dvData['dvnumber'])
                                                ->get();
                                            if (count($Dvbody) > 0) {
                                                foreach ($Dvbody as $dData) {
                                                    $withTax = round(round($dData->debit, 2) * 0.1, 2);
                                                    $tendwndr = round($dData->debit, 2) - $withTax;
                                                    $DvChk = DVCheckData::where('brcode', $request->brcode)
                                                        ->where('dvnumber', $dvData['dvnumber'])
                                                        ->where('checkamount', $tendwndr)
                                                        ->where('checkdate', '<', $request->dateFrom)
                                                        ->where(function ($query) use ($request) {
                                                            $query->where('checkstatus', '<=', 2)
                                                                ->orwhere(function ($query) use ($request) {
                                                                    $query->where('cancelledfrom', 'JV')
                                                                        ->where('cancelledon', '<=', $request->dateTo);
                                                                });
                                                        })
                                                        ->first();
                                                    if ($DvChk) {
                                                        $credit -= $withTax;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                    $dvChkData = DVCheckData::where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->where('checkamount', $tendwndr)
                                        ->where('checkdate', '<=', $request->dateFrom)
                                        ->where(function ($query) use ($request) {
                                            $query->where('checkstatus', '<=', 2)
                                                ->orwhere(function ($query) use ($request) {
                                                    $query->where('cancelledfrom', 'JV')
                                                        ->where('cancelledon', '<=', $request->dateTo);
                                                });
                                        })
                                        ->first();
                                    if ($dvChkData) {
                                        $debit = 0;
                                    }
                                    if ($debit != 0 || $credit != 0) {
                                        $final_data[] = [
                                            "AcctCode" => $headData['acctcode'],
                                            "AcctTitle" => $headData['acctname'],
                                            "DvNumber" => $dvData['dvnumber'],
                                            "DvDate" => $getDvHead->dvdate,
                                            "Debit" => $debit,
                                            "Credit" => $credit
                                        ];
                                    }
                                }
                            }
                            if (count($dvnums['dvheads']) > 0) {
                                foreach ($dvnums['dvheads'] as $dvheadData) {
                                    $getDvDate = DVHead::select('dvdate')
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvheadData['dvnumber'])
                                        ->first();

                                    $getDvBody = DVBody::selectRaw("SUM(debit) as total1,SUM(credit) as total2")
                                        ->where('brcode', $request->brcode)
                                        ->where('acctcode', $headData['acctcode'])
                                        ->where('dvnumber', $dvheadData['dvnumber'])
                                        ->first();

                                    $debit = !$getDvBody || is_null($getDvBody->total1) ? 0 : $getDvBody->total1;
                                    $credit = !$getDvBody || is_null($getDvBody->total2) ? 0 : $getDvBody->total2;

                                    if ($debit != 0 || $credit != 0) {

                                        $final_data[] = [
                                            "AcctCode" => $headData['acctcode'],
                                            "AcctTitle" => $headData['acctname'],
                                            "DvNumber" => $dvheadData['dvnumber'],
                                            "DvDate" => $getDvDate->dvdate,
                                            "Debit" => $debit,
                                            "Credit" => $credit
                                        ];
                                    }
                                }
                            }

                            //  here
                        }
                    }
                }
            } else {
                if (count($header) > 0) {
                    foreach ($header as $headData) {
                        $ac = substr(trim($headData['acctcode']), 0, 1);
                        if ($ac == 0) {
                            $acde = trim($headData["acctcode"]);
                            if ($acde == "") {
                                continue;
                            }
                            if ($headData['type'] == 'bank') {
                                $getDvNumbers = DvCheckData::select(DB::raw('DISTINCT dvnumber'))
                                    ->where('brcode', $request->brcode)
                                    ->where('bank', $headData['acctname'])
                                    ->where(function ($query) use ($request) {
                                        $query->orwhere('checkstatus', '!=', 4)
                                            ->orWhere(function ($query) use ($request) {
                                                $query->where('cancelledfrom', 'JV')
                                                    ->where('cancelledon', '<=', $request->dateTo);
                                            });
                                    })
                                    ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                    ->get();
                                if (count($getDvNumbers) > 0) {
                                    foreach ($getDvNumbers as $dvnum) {
                                        $getDvDate = DvHead::select('dvdate')
                                            ->where('brcode', $request->brcode)
                                            ->where('dvnumber', $dvnum->dvnumber)
                                            ->first();
                                        $sumCheckAmount = DvCheckData::selectRaw("checkamount as total")
                                            ->where('brcode', $request->brcode)
                                            ->where('dvnumber', $dvnum->dvnumber)
                                            ->where(function ($query) use ($request) {
                                                $query->where('checkstatus', '!=', 4)
                                                    ->orWhere(function ($query) use ($request) {
                                                        $query->where('cancelledfrom', 'JV')
                                                            ->where('cancelledon', '<=', $request->dateTo);
                                                    });
                                            })
                                            ->whereBetween('checkdate', [$request->dateFrom, $request->dateTo])
                                            ->where('bank', $headData['acctname'])
                                            ->orderby('checkdate', 'desc')
                                            ->first();
                                        $credit = !$sumCheckAmount || is_null($sumCheckAmount->total) ? 0 : $sumCheckAmount->total;
                                        if ($credit > 0) {

                                            $final_data[] = [
                                                "AcctCode" => $headData['acctcode'],
                                                "AcctTitle" => $headData['acctname'],
                                                "DvNumber" => $dvnum->dvnumber,
                                                "DvDate" => $getDvDate ? $getDvDate->dvdate : "",
                                                "Debit" => 0,
                                                "Credit" => $sumCheckAmount->total
                                            ];
                                        }
                                    }
                                }
                            } else {

                                foreach ($dvnums['dvnumbers'] as $dvData) {
                                    $getDvHead = DVHead::select('dvdate', 'jvnumber')
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    if (!$getDvHead) {
                                        $jvnochk = 0;
                                    } else {
                                        $jvnochk =  $getDvHead->jvnumber;
                                    }
                                    $getDebitCreditTotal = DVBody::select(DB::raw("SUM(debit) as total1,SUM(credit) as total2"))
                                        ->where('brcode', $request->brcode)
                                        ->where('acctcode', $headData['acctcode'])
                                        ->where('dvnumber', $dvData['dvnumber'])
                                        ->first();
                                    $debit = !$getDebitCreditTotal || is_null($getDebitCreditTotal->total1) ? 0 : $getDebitCreditTotal->total1;
                                    $credit = !$getDebitCreditTotal || is_null($getDebitCreditTotal->total2) ? 0 : $getDebitCreditTotal->total2;
                                    if ($debit != 0 || $credit != 0) {

                                        $final_data[] = [
                                            "AcctCode" => $headData['acctcode'],
                                            "AcctTitle" => $headData['acctname'],
                                            "DvNumber" => $dvData['dvnumber'],
                                            "DvDate" => $getDvHead->dvdate,
                                            "Debit" => $debit,
                                            "Credit" => $credit
                                        ];
                                    }
                                }
                            }
                            if (count($dvnums['dvheads']) > 0) {
                                foreach ($dvnums['dvheads'] as $dvheadData) {
                                    $getDvDate = DVHead::select('dvdate')
                                        ->where('brcode', $request->brcode)
                                        ->where('dvnumber', $dvheadData['dvnumber'])
                                        ->first();

                                    $getDvBody = DVBody::selectRaw("SUM(debit) as total1,SUM(credit) as total2")
                                        ->where('brcode', $request->brcode)
                                        ->where('acctcode', $headData['acctcode'])
                                        ->where('dvnumber', $dvheadData['dvnumber'])
                                        ->first();

                                    $debit = !$getDvBody || is_null($getDvBody->total1) ? 0 : $getDvBody->total1;
                                    $credit = !$getDvBody || is_null($getDvBody->total2) ? 0 : $getDvBody->total2;

                                    if ($debit != 0 || $credit != 0) {

                                        $final_data[] = [
                                            "AcctCode" => $headData['acctcode'],
                                            "AcctTitle" => $headData['acctname'],
                                            "DvNumber" => $dvheadData['dvnumber'],
                                            "DvDate" => $getDvDate->dvdate,
                                            "Debit" => $debit,
                                            "Credit" => $credit
                                        ];
                                    }
                                }
                            }
                            //here

                        }
                    }
                }
            }
        }
        if (count($final_data) > 0) {
            return response()->json(['message' => 'Record Found', 'Rows' => $final_data]);
        } else {
            return response()->json(['message' => 'No data found', 'Rows' => []], 400);
        }
    }
}
