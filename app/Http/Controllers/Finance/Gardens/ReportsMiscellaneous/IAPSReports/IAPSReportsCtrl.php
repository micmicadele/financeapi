<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Finance\Gardens\AccountsPayable\TagCheck;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IAPSReportsCtrl extends Controller
{
  public function extractPcvReport(Request $request)
    {
       $data = array();
        $final_data = array();
        $vpcode = "200 100";
        $getBrLoc = LBBranch::select('company')
        ->where('brcode',$request->brcode)
        ->first();

        if($getBrLoc->company == 'KIA' || $getBrLoc->company == 'VENTURES'){$vpcode ='200 200';}
           $getPCV = PCVHead::where('brcode',$request->brcode)
           ->whereBetween('pcvdate',[$request->dateFrom,$request->dateTo])
           ->orderby('pcvdate')
           ->orderby('pcvnum')
           ->get();
           if (count($getPCV) < 0) {
          return response()->json(['message'=>'No data found'],400);
           }

           foreach ($getPCV as $row) {
            $payee = trim($row->payee);
	        $paypos = stripos($payee,"[");
	        if ($paypos>0) { $payee = substr($payee,0,$paypos); }
	        $payee = str_replace("xxx","",$payee);
            $Cancelled = $row['cancelled'];
            $lcPayee = $Cancelled == 1 ? 'C A N C E L L E D' : $payee;

            $final_data['AcctCode'] = "";
            $final_data['cCredit']= "";
            $final_data['cDebit']= "";
            // $final_data['nDebit']= 0;
            // $final_data['nCredit']= 0;

            $final_data['Date'] = $row->pcvdate;
            $final_data['PCVNum']=$row->pcvnum;
            $final_data['Payee']= $lcPayee;
            $final_data['VP'] = 0;
            $final_data['drcost']=0;
            $final_data['mkt']=0;
            $final_data['gen']=0;
            $final_data['park']=0;
            $final_data['head']=0;
            $final_data['confi']=0;
            $final_data['central']=0;
            $final_data['prov']=0;

            if ($Cancelled == 0) {
                    $getPCVBody = PCVBody::where('brcode',$request->brcode)
                    ->where('pcvnum',$row->pcvnum)
                    ->orderby('acctcode')
                    ->get();
                    if (count($getPCVBody) > 0) {
                        foreach ($getPCVBody as $pcvBody) {
                           $AcctCode = $pcvBody->acctcode;
                           $lnDebit = $pcvBody->debit;
                           $lnCredit = $pcvBody->credit;
                           if ($AcctCode == $vpcode || $AcctCode =='100 100-01-01') {
                            $final_data['VP'] += $lnCredit;
                           }else{
                            for ($i=1; $i <= 9; $i++) {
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

                               if ($i>=1 && $i<= 5) {
                               for ($x=0; $x <= 9; $x++) {
                                    $ac = $tmpac.$x." ";
                                    if ($i == 1 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['drcost'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 2 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['mkt'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 3 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['gen'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                     if ($i == 4 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['park'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                     if ($i == 5 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['head'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                  }
                               }elseif ($i>= 6 &&  $i <= 8) {
                                    for ($x=0; $x <= 9 ; $x++) {
                                        $ac = $tmpac.$x." ";
                                    if ($i == 6 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['confi'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 7 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['central'] += $lnCredit - $lnDebit;
                                      break 2;
                                    }
                                    if ($i == 8 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['prov'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    }
                               }else{
                                    $final_data['AcctCode'] .= $AcctCode . "<br>";
                                    $final_data['cCredit'] .= number_format($lnCredit,2) ."<br>";
                                    $final_data['cDebit'] .= number_format($lnDebit,2) ."<br>";

                                    break 1;
                               }
                            }
                           }

                        }
                    }
            }
            array_push($data,$final_data);
           }


         return response()->json(['message'=>'Record Found','Rows'=>$data]);

    }

    public function extractRrfReport(Request $request)
    {

            $disarray = array();
            $final_data= array();
            $data = array();
            $getRRFHead = RFVHead::selectRaw("rrfnum,postedby")
            ->where('brcode',$request->brcode)
            ->whereBetween('rfvdate',[$request->dateFrom,$request->dateTo])
            ->where('rrfnum','>',0)
            ->distinct('rrfnum')
            ->orderby('rrfnum')
            ->get();

            if (count($getRRFHead) > 0) {
                 $tmprrfnum = "";
                foreach ($getRRFHead as $row) {
		            $arrpostdate = explode("(", $row->postedby);
		            $rrfdate = date("Y-m-d", strtotime(substr($arrpostdate[1], 0, 10)));
		        if($row->rrfnum!=$tmprrfnum){
			        $array = array("rrfnum"=>$row->rrfnum, "rrfdate"=>$rrfdate);
                    array_push($disarray,$array);
			        $tmprrfnum=$row->rrfnum;
		            }
                continue;
                }

                foreach ($disarray as $rrData) {
                    $tmprrfnu = "";
                    $getRfvHead = RFVHead::selectRaw("rfvnum,rfvdate,rfvamount,particular,cvnumber,jvnum,rrfnum")
                    ->where('brcode',$request->brcode)
                    ->where('rrfnum',$rrData['rrfnum'])
                    ->orderby('rfvnum')
                    ->get();

                        $final_data['RrfNum'] = $rrData['rrfnum'];
                        $final_data['RrfDate'] = $rrData['rrfdate'];
                        $final_data['Particular']="";
                        $final_data['RfvNum']="";
                        $final_data['RfvDate']="";
                        $final_data['RfvAmount']="";
                        $final_data['JvNum'] = "";
                        $final_data['CvNum']="";
                    foreach ($getRfvHead as $rfv) {

                        if ($tmprrfnu == $rrData['rrfnum']) {
                        $final_data['RrfNum'] .= " <br>";
                        $final_data['RrfDate'] .= " <br>";
                        }


                        $final_data['Particular'].= $rfv->particular . " <br>";
                        $final_data['RfvNum'].= $rfv->rfvnum." <br>";
                        $final_data['RfvDate'].= $rfv->rfvdate." <br>";
                        $final_data['JvNum'].= $rfv->jvnum." <br>";
                        $final_data['RfvAmount'].= number_format($rfv->rfvamount,2)." <br>";

                        if (is_null($rfv->cvnumber) || $rfv->cvnumber != "") {
                             $cvs = explode(',',trim($rfv->cvnumber));

                        foreach ($cvs as $cvnum) {
                              $final_data['CvNum'] .= $cvnum. " <br>";
                            }
                        }


                    }
                    array_push($data,$final_data);
                    $tmprrfnu = $rrData['rrfnum'];
                }

                 return response()->json(['message'=>'Record Found','Rows'=>$data]);
            }else{
                 return response()->json(['message'=>'No data found'],400);
            }



    }





    public function printPCVReport(Request $request)
    {
        $data = array();
        $final_data = array();
        $vpcode = "200 100";
        $getBrLoc = LBBranch::select('company')
        ->where('brcode',$request->brcode)
        ->first();

        if($getBrLoc->company == 'KIA' || $getBrLoc->company == 'VENTURES'){$vpcode ='200 200';}
           $getPCV =PCVHead::where('brcode',$request->brcode)
           ->whereBetween('pcvdate',[$request->dateFrom,$request->dateTo])
           ->orderby('pcvdate')
           ->orderby('pcvnum')
           ->get();
           if (count($getPCV) < 0) {
           return response()->json(['message' => 'No Data Found','tableData'=>[], 'success' => false]);
           }

           foreach ($getPCV as $row) {
            $payee = trim($row->payee);
	        $paypos = stripos($payee,"[");
	        if ($paypos>0) { $payee = substr($payee,0,$paypos); }
	        $payee = str_replace("xxx","",$payee);
            $Cancelled = $row['cancelled'];
            $lcPayee = $Cancelled == 1 ? 'C A N C E L L E D' : $payee;

            $final_data['AcctCode'] = array();
            $final_data['cCredit']= array();
            $final_data['cDebit']= array();
            $final_data['nDebit']= 0;
            $final_data['nCredit']= 0;

            $final_data['Date'] = $row->pcvdate;
            $final_data['PCVNum']=$row->pcvnum;
            $final_data['Payee']= $lcPayee;
            $final_data['VP'] = 0;
            $final_data['drcost']=0;
            $final_data['mkt']=0;
            $final_data['gen']=0;
            $final_data['park']=0;
            $final_data['head']=0;
            $final_data['confi']=0;
            $final_data['central']=0;
            $final_data['prov']=0;

            if ($Cancelled == 0) {
                    $getPCVBody = PCVBody::where('brcode',$request->brcode)
                    ->where('pcvnum',$row->pcvnum)
                    ->orderby('acctcode')
                    ->get();
                    if (count($getPCVBody) > 0) {
                        foreach ($getPCVBody as $pcvBody) {
                           $AcctCode = $pcvBody->acctcode;
                           $lnDebit = $pcvBody->debit;
                           $lnCredit = $pcvBody->credit;
                           if ($AcctCode == $vpcode || $AcctCode =='100 100-01-01') {
                            $final_data['VP'] += $lnCredit;
                           }else{
                            for ($i=1; $i <= 9; $i++) {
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

                               if ($i>=1 && $i<= 5) {
                               for ($x=0; $x <= 9; $x++) {
                                    $ac = $tmpac.$x." ";
                                    if ($i == 1 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['drcost'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 2 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['mkt'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 3 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['gen'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                     if ($i == 4 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['park'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                     if ($i == 5 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['head'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                  }
                               }elseif ($i>= 6 &&  $i <= 8) {
                                    for ($x=0; $x <= 9 ; $x++) {
                                        $ac = $tmpac.$x." ";
                                    if ($i == 6 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['confi'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    if ($i == 7 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['central'] += $lnCredit - $lnDebit;
                                      break 2;
                                    }
                                    if ($i == 8 && substr($AcctCode,0,4) == $ac) {
                                      $final_data['prov'] += $lnDebit - $lnCredit;
                                      break 2;
                                    }
                                    }
                               }else{
                                    array_push($final_data['AcctCode'], $AcctCode);
                                    array_push($final_data['cCredit'],$lnCredit);
                                    array_push($final_data['cDebit'], $lnDebit);
                                    $final_data['nCredit']+= $lnCredit;
                                    $final_data['nDebit']+= $lnDebit;
                                    break 1;
                               }
                            }
                           }

                        }
                    }
            }
            array_push($data,$final_data);
           }

           $branch = LBBranch::select('paycoref')
           ->where('BrCode', $request->brcode)->first();
        $header = [
            'branch_name' => !$branch ? '' : $branch->paycoref,
            'month'=>Carbon::parse($request->dateFrom)->format("F"),
            'period' => Carbon::parse($request->dateFrom)->format('m/d/Y').' to '.Carbon::parse($request->dateTo)->format('m/d/Y'),
        ];

        $footer['draft'] = 'Run Date: ';
        $footer['print_name'] = "PETTY CASH VOUCHER";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

              $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.PCVReport',
            ['header' => $header, 'body' => $data, 'footer' => $footer]
        )->setPaper('legal', 'landscape');
         return $pdf->stream('rpcv' . $request->dateFrom.' - '.$request->dateTo . ".pdf");

    }

    public function printRRF(Request $request)
    {
            $disarray = array();
            $final_data= array();
            $data = array();
            $getRRFHead = RFVHead::selectRaw("rrfnum,postedby")
            ->where('brcode',$request->brcode)
            ->whereBetween('rfvdate',[$request->dateFrom,$request->dateTo])
            ->where('rrfnum','>',0)
            ->distinct('rrfnum')
            ->orderby('rrfnum')
            ->get();

            if (count($getRRFHead) > 0) {
                 $tmprrfnum = "";
                foreach ($getRRFHead as $row) {
		            $arrpostdate = explode("(", $row->postedby);
		            $rrfdate = date("Y-m-d", strtotime(substr($arrpostdate[1], 0, 10)));
		        if($row->rrfnum!=$tmprrfnum){
			        $array = array("rrfnum"=>$row->rrfnum, "rrfdate"=>$rrfdate);
                    array_push($disarray,$array);
			        $tmprrfnum=$row->rrfnum;
		            }
                continue;
                }

                foreach ($disarray as $rrData) {
                    $tmprrfnu = "";
                    $getRfvHead = RFVHead::selectRaw("rfvnum,rfvdate,rfvamount,particular,cvnumber,jvnum,rrfnum")
                    ->where('brcode',$request->brcode)
                    ->where('rrfnum',$rrData['rrfnum'])
                    ->orderby('rfvnum')
                    ->get();



                        $final_data['CvNum']= array();

                    foreach ($getRfvHead as $rfv) {
                        $final_data['RrfNum'] = $rrData['rrfnum'];
                        $final_data['RrfDate'] = $rrData['rrfdate'];
                        if ($tmprrfnu == $rrData['rrfnum']) {
                        $final_data['RrfNum'] = "";
                        $final_data['RrfDate'] = "";
                        }


                        $final_data['CvNum']= [];
                        $final_data['Particular']=$rfv->particular;
                        $final_data['RfvNum']=$rfv->rfvnum;
                        $final_data['RfvDate']=$rfv->rfvdate;
                        $final_data['JvNum']=$rfv->jvnum;

                        $final_data['RfvAmount']=$rfv->rfvamount;

                        if (is_null($rfv->cvnumber) || $rfv->cvnumber != "") {
                             $cvs = explode(',',trim($rfv->cvnumber));

                        foreach ($cvs as $cvnum) {
                               array_push($final_data['CvNum'],$cvnum);
                            }
                        }
                        array_push($data,$final_data);
                        $tmprrfnu = $rrData['rrfnum'];
                    }





                }

            $branch = LBBranch::select('paycoref')
           ->where('BrCode', $request->brcode)->first();
            $header = [
            'branch_name' => !$branch ? '' : $branch->paycoref,
            'month'=>Carbon::parse($request->dateFrom)->format("F"),
            'period' => Carbon::parse($request->dateFrom)->format('m/d/Y').' to '.Carbon::parse($request->dateTo)->format('m/d/Y'),
            ];

            $footer['draft'] = 'Run Date: ';
            $footer['print_name'] = "REPLENISHMENT OF REVOLVING FUND";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

            $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.RRFReport',
            ['header' => $header, 'body' => $data, 'footer' => $footer])->setPaper('legal', 'landscape');
            return $pdf->stream('rrfsumprint' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
            }else{
                 return response()->json(['message' => 'No Data Found','tableData'=>[], 'success' => false]);
            }
    }

    public function printRFV(Request $request)
    {
        $final_data = array();
        $data = array();
            $getRRFHead = RFVHead::select('*',DB::raw('COALESCE(jvnum,0) as jvnum'))
            ->where('brcode',$request->brcode)
            ->whereBetween('rfvdate',[$request->dateFrom,$request->dateTo])
            ->orderby('rfvdate')
            ->orderby('rfvnum')
            ->get();

            foreach ($getRRFHead as $row) {

            $payee = trim($row->recipient);
	        $paypos = stripos($payee,"[");
	        if ($paypos>0) { $payee = substr($payee,0,$paypos); }
	        $payee = str_replace("xxx","",$payee);
            $Cancelled = $row['cancelled'];
            $lcPayee = $Cancelled == 1 ? 'C A N C E L L E D' : $payee;
            $getBody = [];
            if ($row->jvnum > 0) {
                $getBody = JvBody::selectRaw('acctcode,credit,debit')
                ->where('brcode',$request->brcode)
                ->where('jvnum',$row->jvnum)
                ->orderby('acctcode')
                ->get();
            }else{
                $getBody = RFVBody::selectRaw('acctcode,credit,debit')
                ->where('brcode',$request->brcode)
                ->where('rfvnum',$row->rfvnum)
                ->orderby('acctcode')
                ->get();
            }
            $final_data['Date'] = $row->rfvdate;
            $final_data['Payee']= $lcPayee;
            $final_data['rfvnumber'] = $row->rfvnum;
            $final_data['chkNo'] = $row->chknumber;
            $final_data['chkDate']= $row->chkdate;
            $final_data['AcctCode'] = array();
            $final_data['cCredit']= array();
            $final_data['cDebit']= array();
            $final_data['nCredit'] = 0;
            $final_data['nDebit'] = 0;

            $final_data['rf'] = 0;
            $final_data['drcost'] =0;
            $final_data['mkt'] =0;
            $final_data['gen']=0;
            $final_data['park']=0;
            $final_data['head']=0;
            $final_data['confi']=0;
            $final_data['central']=0;
            $final_data['prov']=0;
            foreach ($getBody as $dataBody) {
                if ($dataBody->acctcode == '200 100' || $dataBody->acctcode == '02111' || $dataBody->acctcode == '100 100-02-54') {
                   $final_data['rf'] += $dataBody->credit;
                }else{
                    for ($i=1; $i <= 9 ; $i++) {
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
                        if ($i>=1 && $i<=5) {
                            for ($x=0; $x <=9 ; $x++) {
                                $ac = $tmpac.$x." ";
                                if ($i == 1 && substr($dataBody->acctcode,0,4) == $ac) {
                                      $final_data['drcost'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                                if ($i == 2 && substr($dataBody->acctcode,0,4) == $ac) {
                                      $final_data['mkt'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                                if ($i == 3 && substr($dataBody->acctcode,0,4) == $ac) {
                                      $final_data['gen'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                                if ($i == 4 && substr($dataBody->acctcode,0,4) == $ac) {
                                      $final_data['park'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                                if ($i == 5 && substr($dataBody->acctcode,0,4) == $ac) {
                                      $final_data['head'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                            }
                        }elseif ($i>=1 && $i<=5) {
                             for ($x=0; $x <=9 ; $x++) {
                                $ac = $tmpac.$x." ";
                                if ($i == 6 && substr($dataBody->acctcode,0,5) == $ac) {
                                      $final_data['confi'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                                if ($i == 7 && substr($dataBody->acctcode,0,5) == $ac) {
                                      $final_data['central'] += $dataBody->credit - $dataBody->debit;
                                      break 2;
                                }
                                if ($i == 8 && substr($dataBody->acctcode,0,5) == $ac) {
                                      $final_data['prov'] += $dataBody->debit - $dataBody->credit;
                                      break 2;
                                }
                             }
                        }else{
                               array_push($final_data['AcctCode'], $dataBody->acctcode);
                               array_push($final_data['cCredit'],$dataBody->credit);
                               array_push($final_data['cDebit'], $dataBody->debit);
                               $final_data['nCredit']+= $dataBody->credit;
                               $final_data['nDebit']+= $dataBody->debit;
                               break 1;
                        }
                    }
                }
            }
            array_push($data,$final_data);
        }
        $branch = LBBranch::select('paycoref')
           ->where('BrCode', $request->brcode)->first();
        $header = [
            'branch_name' => !$branch ? '' : $branch->paycoref,
            'month'=>Carbon::parse($request->dateFrom)->format("F"),
            'period' => Carbon::parse($request->dateFrom)->format('m/d/Y').' to '.Carbon::parse($request->dateTo)->format('m/d/Y'),
        ];

        $footer['draft'] = 'Run Date: ';
        $footer['print_name'] = "REVOLVING FUND VOUCHER";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

              $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.RFVSumReport',
            ['header' => $header, 'body' => $data, 'footer' => $footer]
        )->setPaper('legal', 'landscape');
         return $pdf->stream('rfvsumprint' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
    }

    public function printCrb(Request $request)
    {
        $final_data = array();
        $bankName = "";
        $data = array();
        $getCrb = CheckBook::selectRaw("DISTINCT(bankname) as bankname,acctnum")
        ->where('brcode',$request->brcode)
        ->orderby('bankname')
        ->get();

        foreach ($getCrb as $row) {
            $head1 = "no";
            $getRfvHead = RFVHead::select('*',DB::raw('COALESCE(jvnum,0) as jvnum'))
            ->where('brcode',$request->brcode)
            ->where('bankname',$row->bankname)
            ->where('cancelled',0)
            ->where('chknumber','<>','')
            ->whereNotNull('chknumber')
            ->whereBetween('chkdate',[$request->dateFrom,$request->dateTo])
            ->orderby('chknumber')
            ->orderby('chkdate')
            ->get();


            if (count($getRfvHead) > 0) {
                foreach ($getRfvHead as $rfvData) {
                if ($head1 == "no") {
                    $bankName = $row->bankname;
                    $head1= "yes";
                }
                $payee = trim(str_replace("xxx","", $rfvData->recipient));
                if (($pos = strpos($payee, "[")) !== false) {
                $payee = substr($payee, 0, $pos);
                }
                $getTag = TagCheck::selectRaw("TagId,Cancelled,releasetag")
                ->where('BrCode',$request->brcode)
                ->where('ChkNum',$rfvData->chknumber)
                ->where('BankName', $bankName)
                ->where('rfvNum',$rfvData->rfvnum)
                ->first();
                $cstat = "";
                if ($getTag->TagId <= 0) {
                   $cstat ="FOR PRINTING";
                }
                if ($getTag->TagId == 1) {
                   $cstat="PREPARED";
                }
                if ($getTag->releasetag == 1) {
                   $cstat ="RELEASED";
                }

                $final_data['ChkDate'] = $rfvData->chkdate;
                $final_data['Payee'] = "C A N C E L L E D";
                $final_data['RFVNum'] = "";
                $final_data['ChkAmount']=0;
                $final_data['ChkNum']=$rfvData->chknumber;
                $final_data['CStat']="CANCELLED";


                if ($rfvData->Cancelled == 0) {
                $final_data['Payee'] = $payee;
                $final_data['RFVNum'] = $rfvData->rfvnum;
                $final_data['ChkAmount'] += $rfvData->rfvamount;
                $final_data['CStat']=$cstat;
                }
                   array_push($data,$final_data);
                }

            }

        }
        // return $data;
        $branch = LBBranch::select('paycoref')
           ->where('BrCode', $request->brcode)->first();
        $header = [
            'branch_name' => !$branch ? '' : $branch->paycoref,
            'month'=>Carbon::parse($request->dateFrom)->format("F"),
            'period' => Carbon::parse($request->dateFrom)->format('m/d/Y').' to '.Carbon::parse($request->dateTo)->format('m/d/Y'),
        ];

        $footer['draft'] = 'Run Date: ';
        $footer['print_name'] = "CHECK REGISTER BOOK";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

              $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.RFVCDPrint',
            ['header' => $header, 'body' => $data, 'footer' => $footer,'bank'=>$bankName]
        )->setPaper('legal', 'portrait');
         return $pdf->stream('rfvcdprint' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
    }

    public function printVRB(Request $request)
    {
           $branch = LBBranch::select('Company')
           ->where('BrCode', $request->brcode)->first();
            $acctCodes1 = array();
            $acctCodes2 = array();

            $getDv = DVBody::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                    ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tDvHead.brcode',$request->brcode)
            ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
            ->orderby('acctcode')
            ->get();

           array_push($acctCodes1,$getDv);
           array_push($acctCodes2,$getDv);


           $getDvDetail = DVBodyDetail::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tDvBodyDetail.brcode', '=', 'tDvHead.brcode')
                    ->on('tDvBodyDetail.dvnumber', '=', 'tDvHead.dvnumber');
            })
            ->where('tDvHead.brcode',$request->brcode)
            ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
            ->orderby('acctcode')
            ->get();

             array_push($acctCodes1,$getDvDetail);
             array_push($acctCodes2,$getDvDetail);


            $getJvDvBody = tJvDvBody::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tJvDvBody.brcode', '=', 'tDvHead.brcode')
                    ->on('tJvDvBody.jvnumber', '=', 'tDvHead.jvnumber');
            })
            ->where('tDvHead.brcode',$request->brcode)
            ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
            ->orderby('acctcode')
            ->get();

            array_push($acctCodes1,$getJvDvBody);
            array_push($acctCodes2,$getJvDvBody);



            $getJvDvDetail = tJvDvBodyDetail::select(DB::raw('DISTINCT(acctcode) as acctcode'))
            ->join('tDvHead', function ($join) {
                $join->on('tjvdvbodydetail.brcode', '=', 'tDvHead.brcode')
                    ->on('tjvdvbodydetail.jvnumber', '=', 'tDvHead.jvnumber');
            })
            ->where('tDvHead.brcode',$request->brcode)
            ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
            ->orderby('acctcode')
            ->get();

            array_push($acctCodes1,$getJvDvDetail);
            array_push($acctCodes2,$getJvDvDetail);


            if ($branch->company=="VENTURES" || $branch->company=="MORTUARY") {
                for ($i=0; $i < count($acctCodes1) ; $i++) {
                    $var = $acctCodes1[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70") {
                        $acctCodes1[$i] = "";
                   }
                }
                for ($i=0; $i < count($acctCodes2) ; $i++) {
                    $var = $acctCodes2[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70") {
                        $acctCodes2[$i] = "";
                   }
                }
            }
    }
}
