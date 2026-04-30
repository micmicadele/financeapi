<?php

namespace App\Http\Controllers\Finance\Gardens\ReportsMiscellaneous\IAPSReports;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\CancelledCheck;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Finance\Gardens\AccountsPayable\TagCheck;
use App\Models\Finance\JVDvAr;
use App\Models\Finance\JvDvGpc;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\JvBody;
use App\Models\Treasury\JvHead;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use LDAP\Result;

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
          return response()->json(['message'=>'No data found','Rows'=>[]],400);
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
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
            }



    }


    public function extractVrb(Request $request){
            $n50dr = 0; $n50cr = 0;
            $n60dr = 0; $n60cr = 0;
            $n70dr = 0; $n70cr = 0;
            $n80dr = 0; $n80cr = 0;
            $n90dr = 0; $n90cr = 0;
            $n100dr = 0; $n100cr = 0;
            $n110dr = 0; $n110cr = 0;
            $n120dr = 0; $n120cr = 0;
            $final_data = array();
            $data = array();

           $branch = LBBranch::select('Company','mydb')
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

           $acctCodes1=  collect($acctCodes1)->flatten(1)->pluck('acctcode')->values()->toArray();
           $acctCodes2=  collect($acctCodes2)->flatten(1)->pluck('acctcode')->values()->toArray();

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

                   }else{
                        $acctCodes2[$i] = "";
                   }
                }
            }else{
                for ($i=0; $i < count($acctCodes1) ; $i++) {
                    $var = $acctCodes1[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70" || substr($var,0,2)=="80"  || substr($var,0,2)=="90" ||substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                        $acctCodes1[$i] = "";
                   }
                }
                 for ($i=0; $i < count($acctCodes2) ; $i++) {
                    $var = $acctCodes2[$i];
                   if (substr($var,0,2)=="50" || substr($var,0,2)=="60" || substr($var,0,2)=="70" || substr($var,0,2)=="80" || substr($var,0,2)=="90" || substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {

                   }else{
                        $acctCodes2[$i] = "";
                   }
                }
            }


            $acctCodes1 = collect($acctCodes1)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

            $acctCodes2 = collect($acctCodes2)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

                foreach ($acctCodes1 as $acct) {
                        $getAcctName = LBCoa::select('acctname')
                        ->where('acctcode',$acct)
                        ->first();

                        $getDv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',0)
                        ->first();
                           $debit = !$getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
                           $credit = !$getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

                        $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',1)
                        ->where('canceldate','>',$request->dateFrom)
                        ->whereNotNull('jvnumber')
                        ->where('jvnumber','!=','')
                        ->where('jvnumber','!=','0')
                        ->first();

                       $debit += !$getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
                       $credit += !$getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;

                        $data[] = [
                            'AcctCode' => $acct,
                            'AcctName' => $getAcctName->acctname,
                            'Debit' => $debit,
                            'Credit' => $credit
                        ];
                        // ['AcctCode'] = $acct;
                        // $final_data['AcctName'] = $getAcctName->acctname;
                        // $final_data['Debit'] = $debit;
                        // $final_data['Credit'] = $credit;


                }


                foreach ($acctCodes2 as $acct) {
                        $lef2acde = substr($acct,0,2);
                        $getDv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',0)
                        ->first();

                        $debit = !$getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
                        $credit = !$getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

                        $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',1)
                        ->where('canceldate','>',$request->dateFrom)
                        ->whereNotNull('jvnumber')
                        ->where('jvnumber','!=','')
                        ->where('jvnumber','!=','0')
                        ->first();

                       $debit += !$getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
                       $credit += !$getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;


                       if ($branch->company == 'VENTURES' || $branch->company == 'MORTUARY') {
                                switch($lef2acde)
                                {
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
                       }else{
                        	    switch ($lef2acde)
		                        {
		                        	case "50":
		                        		$n50dr += $debit; $n50cr += $credit; break;
		                        	case "60":
		                        		$n60dr += $debit; $n60cr += $credit; break;
		                        	case "70":
		                        		$n70dr += $debit; $n70cr += $credit; break;
		                        	case "80":
		                        		$n80dr += $debit; $n80cr += $credit; break;
		                        	case "90":
		                        		$n90dr += $debit; $n90cr += $credit; break;
		                        	case "10":
		                        		$n100dr += $debit; $n100cr += $credit; break;
		                        	case "11":
		                        		$n110dr += $debit; $n110cr += $credit; break;
		                        	case "12":
		                        		$n120dr += $debit; $n120cr += $credit; break;
		                        }
                        }
                }


                for ($x=1; $x <= 8 ; $x++) {
                        $acct = "";
                        $lenacde = "";
                        if ($branch->company =='VENTURES' || $branch->company == 'MORTUARY') {
                            switch ($x) {
                                case 1:
                                    $acct = "500 ";
                                    $lenacde = 4;
                                    $debit = $n50dr;
                                    $credit = $n50cr;
                                    break;
                                case 2:
                                    $acct = "600 ";
                                    $lenacde = 4;
                                    $debit = $n60dr;
                                    $credit = $n60cr;
                                    break;
                                case 3:
                                    $acct = "700 ";
                                    $lenacde = 4;
                                    $debit = $n70dr;
                                    $credit = $n70cr;
                                    break;


                            }
                                $getAcctName = LBCoa::select('acctname')
                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                                    ->orderBy('acctcode')
                                    ->first();

                                $data[] = [
                                    'AcctCode' => $acct,
                                    'AcctName' => $getAcctName->acctname,
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];

                        }else{
                                switch ($x)
                                {
                                	case 1:
                                		$acct = "500 "; $lenacde = 4; $debit = $n50dr; $credit = $n50cr;
                                		break;
                                	case 2:
                                		$acct = "600 "; $lenacde = 4; $debit = $n60dr; $credit = $n60cr;
                                		break;
                                	case 3:
                                		$acct = "700 "; $lenacde = 4; $debit = $n70dr; $credit = $n70cr;
                                		break;
                                	case 4:
                                		$acct = "800 "; $lenacde = 4; $debit = $n80dr; $credit = $n80cr;
                                		break;
                                	case 5:
                                		$acct = "900 "; $lenacde = 4; $debit = $n90dr; $credit = $n90cr;
                                		break;
                                	case 6:
                                		$acct = "1000 "; $lenacde = 5; $debit = $n100dr; $credit = $n100cr;
                                		break;
                                	case 7:
                                		$acct = "1100 "; $lenacde = 5; $debit = $n110dr; $credit = $n110cr;
                                		break;
                                	case 8:
                                		$acct = "1200 "; $lenacde = 5; $debit = $n120dr; $credit = $n120cr;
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
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];
                                }

                        }

                }

             for ($x=1; $x <= 8; $x++) {
                $z = 1;
                $aa = 0;
                $acctcde = "";
                $acctCodes1 = [];
                $acctnme="";
                $lencde="";
                if ($branch->company == 'VENTURES' || $branch->company =='MORTUARY') {
                    switch ($x) {
                        case 1:
                            $acctcde = "50";
				            $acctnme = "DIRECT COST";
				            $lencde = 4;
                            break;
                        case 2:
				            $acctcde = "60";
				            $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
				            $lencde = 4;
				            break;
			            case 3:
				            $acctcde = "70";
				            $acctnme = "PROVISION FOR INCOME TAX";
				            $lencde = 4;
				            break;
                    }
                }else{
                    switch ($x) {
                            case 1:
                            	$acctcde = "50";
                            	$acctnme = "DIRECT COST";
                            	$lencde = 4;
                            	break;
                            case 2:
                            	$acctcde = "60";
                            	$acctnme = "MARKETING AND SELLING EXPENSES";
                            	$lencde = 4;
                            	break;
                            case 3:
                            	$acctcde = "70";
                            	$acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                            	$lencde = 4;
                            	break;
                            case 4:
                            	$acctcde = "80";
                            	$acctnme = "PARK OPERATING EXPENSE";
                            	$lencde = 4;
                            	break;
                            case 5:
                            	$acctcde = "90";
                            	$acctnme = "HEAD OFFICE EXPENSE";
                            	$lencde = 4;
                            	break;
                            case 6:
                            	$acctcde = "100";
                            	$acctnme = "CONFIDENTIAL EXPENSES";
                            	$lencde = 5;
                            	break;
                            case 7:
                            	$acctcde = "110";
                            	$acctnme = "CENTRAL DEPARTMENT EXPENSES";
                            	$lencde = 5;
                            	break;
                            case 8:
                            	$acctcde = "120";
                            	$acctnme = "PROVISION FOR INCOME TAX";
                            	$lencde = 5;
                            	break;
		            }
                }

                for ($y=0; $y <=9 ; $y++) {
                            $acctcode = $acctcde.$y." ";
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
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                        ->where('cancelled',0)
                        ->get();

                        $acctCodes = collect($getDv)->flatten(1)->pluck('acctcode')->values()->toArray();
                        if (count($getDv) > 0) {
                            array_push($acctCodes1,$acctCodes);
                        }
                    }
                }

                 if ($x == 1) {
                       if (count($acctCodes1) > 0) {
                            for ($a=0; $a <= 9 ; $a++) {
                                $filcde = $acctcde.$a." ";
                                $lencde = 4;
                                foreach ($acctCodes1 as $act => $value) {
                                    foreach ($value as $ct) {
                                    if (substr($ct,0,$lencde) == $filcde) {
                                        $getLbCOA = LBCoa::select('acctname')
                                        ->where('acctcode',$ct)
                                        ->orderby('acctcode')
                                        ->first();

                                        $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',0)
                                        ->first();

                                        $debit = !$getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                                        $credit = !$getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                                        $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',1)
                                        ->whereNotBetween('canceldate',[$request->dateFrom,$request->dateTo])
                                        ->where('jvnumber','!=','')
                                        ->whereNotNull('jvnumber')
                                        ->where('jvnumber','!=',0)
                                        ->first();

                                        if (!$getTotalJv) {
                                             $debit += !$getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                            $credit += !$getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                                        }

                                        if($debit  > 0 || $credit > 0)
                                            {
                                            $data[] = [
                                                    'AcctCode' => $ct,
                                                    'AcctName' => $getLbCOA->acctname,
                                                    'Debit' => $debit,
                                                    'Credit' => $credit
                                                ];
                                            }
                                        }
                                    }
                                }
                            }
                       }
                    }else{
                        foreach ($acctCodes1 as $act => $value) {
                            foreach ($value as $ct) {
                               $getLbCOA = LBCoa::select('acctname')
                                        ->where('acctcode',$ct)
                                        ->orderby('acctcode')
                                        ->first();

                                if ($act != "") {

                                        $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',0)
                                        ->first();

                                        $debit = !$getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                                        $credit = !$getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                                        $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',1)
                                        ->where('canceldate','>',$request->dateFrom)
                                        ->whereNotNull('jvnumber')
                                        ->where('jvnumber','!=','')
                                        ->where('jvnumber','!=',0)
                                        ->first();

                                         if (!$getTotalJv) {
                                             $debit += !$getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                             $credit += !$getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                                        }

                                         if($debit  > 0 || $credit > 0)
                                            {
                                                $data[] = [
                                                    'AcctCode' => $ct,
                                                    'AcctName' => $getLbCOA->acctname,
                                                    'Debit' => $debit,
                                                    'Credit' => $credit
                                                ];
                                            }
                                }
                            }
                         }
                    }
             }

             if (count($data) > 0) {
                    return response()->json(['message'=>'Record Found','Rows'=>$data]);
             }else{
                    return response()->json(['message'=>'No data found','Rows'=>[]],400);
             }

    }

    public function extractJVRB(Request $request){
            $n50dr = 0; $n50cr = 0;
            $n60dr = 0; $n60cr = 0;
            $n70dr = 0; $n70cr = 0;
            $n80dr = 0; $n80cr = 0;
            $n90dr = 0; $n90cr = 0;
            $n100dr = 0; $n100cr = 0;
            $n110dr = 0; $n110cr = 0;
            $n120dr = 0; $n120cr = 0;
           $include_jv = "no";
           $exclude_jv = "";
           $allAcctCode = array();
           $acctCode1 = array();
           $acctCode2 = array();
           $data = array();
            $getBrLoc = LBBranch::select('company')
            ->where('brcode',$request->brcode)
            ->first();
            $arrloop = ($getBrLoc->company=="VENTURES" || $getBrLoc->company=="MORTUARY")? 6 : 9 ;

            if (($request->eoy == "before"  || $request->eoy == "after") && $getBrLoc->company =="EGMPC") {
                $include_jv = "yes";
            }
            $exclude_jv = "'".Carbon::parse($request->dateFrom)->format('Y') . "-12-201','" . Carbon::parse($request->dateFrom)->format('Y') . "'-01-202,'". Carbon::parse($request->dateFrom)->format('Y') . "'-02-203,'". Carbon::parse($request->dateFrom)->format('Y'). "'-02-204'";


            if ($include_jv == "yes") {
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
              if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }
            }else{
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('jvnumber',[$exclude_jv])
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
               if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }
            }

            if ($include_jv == 'yes') {
                $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvBody);

                 $getDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                 ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getDvBodyDetail);

                $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvAr);

                  $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvGpc);

            }else{
                 $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($allAcctCode,$getJvDvBody);


                $getJvDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($allAcctCode,$getJvDvBodyDetail);

                 $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($allAcctCode,$getJvDvAr);

                   $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($allAcctCode,$getJvDvGpc);

            }



            $acctCode1 =  collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();
            $acctCode2 =  collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();



            for ($i=0; $i < count($acctCode2) ; $i++) {
                    $var = $acctCode2[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70" || substr($var,0,2)=="80"  || substr($var,0,2)=="90" ||substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                        $acctCode2[$i] = "";
                   }
            }
            for ($i=0; $i < count($acctCode1) ; $i++) {
                    $var = $acctCode1[$i];
                   if (substr($var,0,2)=="50" || substr($var,0,2)=="60" || substr($var,0,2)=="70" || substr($var,0,2)=="80" || substr($var,0,2)=="90" || substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                   }else{
                        $acctCode1[$i] = "";
                   }
            }


            $acctCode1 = collect($acctCode1)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

            $acctCode2 = collect($acctCode2)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array


                if (count($acctCode2) > 0) {
                    foreach ($acctCode2 as $account) {
                        $getAcctName = LBCoa::select('acctname')
                        ->where('acctcode',$account)
                        ->first();

                        if ($include_jv == 'yes') {

                        $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode',$request->brcode)
                        ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$account)
                        ->where('cancelled',0)
                        ->first();
                        }else {
                                $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                ->join('tJvDvHead', function ($join) {
                                $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                })
                                ->where('tJvDvHead.brcode',$request->brcode)
                                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                ->where('acctcode',$account)
                                ->where('cancelled',0)
                                ->first();


                        }
                            $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                            $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                        if ($debit != 0 || $credit != 0) {
                           $data[] = [
                            'AcctCode' => $account,
                            'AcctName' => $getAcctName->acctname,
                            'Debit' => $debit,
                            'Credit' => $credit
                            ];
                         }
                    }
                }
                foreach ($acctCode1 as $acct) {
                    $lef2acde = substr($acct,0,2);
                        if ($include_jv == 'yes') {
                            $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvBody.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('acctcode',$acct)
                            ->first();
                        }else{
                            $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvBody.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->where('cancelled',0)
                            ->where('acctcode',$acct)
                            ->first();
                        }

                        $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                        $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                        if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'MORTUARY') {
                                switch($lef2acde)
                                {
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
                       }else{
                        	    switch ($lef2acde)
		                        {
		                        	case "50":
		                        		$n50dr += $debit; $n50cr += $credit; break;
		                        	case "60":
		                        		$n60dr += $debit; $n60cr += $credit; break;
		                        	case "70":
		                        		$n70dr += $debit; $n70cr += $credit; break;
		                        	case "80":
		                        		$n80dr += $debit; $n80cr += $credit; break;
		                        	case "90":
		                        		$n90dr += $debit; $n90cr += $credit; break;
		                        	case "10":
		                        		$n100dr += $debit; $n100cr += $credit; break;
		                        	case "11":
		                        		$n110dr += $debit; $n110cr += $credit; break;
		                        	case "12":
		                        		$n120dr += $debit; $n120cr += $credit; break;
		                        }
                        }
                    }

                for ($x=1; $x <= $arrloop ; $x++) {
                        $acct = "";
                        $lenacde = "";
                        if ($getBrLoc->company =='VENTURES' || $getBrLoc->company == 'MORTUARY') {
                            switch ($x) {
                                case 1:
                                    $acct = "500 ";
                                    $lenacde = 4;
                                    $debit = $n50dr;
                                    $credit = $n50cr;
                                    break;
                                case 2:
                                    $acct = "600 ";
                                    $lenacde = 4;
                                    $debit = $n60dr;
                                    $credit = $n60cr;
                                    break;
                                case 3:
                                    $acct = "700 ";
                                    $lenacde = 4;
                                    $debit = $n70dr;
                                    $credit = $n70cr;
                                    break;
                                case 4:
                                    $acct = "800 ";
                                    $lenacde = 4;
                                    $debit = $n80dr;
                                    $credit = $n80cr;
                                    break;
                                case 5:
                                    $acct = "900 ";
                                    $lenacde = 4;
                                    $debit = $n90dr;
                                    $credit = $n90cr;
                                    break;
                                case 6:
                                    $acct = "1000 ";
                                    $lenacde = 5;
                                    $debit = $n100dr;
                                    $credit = $n100cr;
                                    break;
                            }
                        }else{
                                switch ($x)
                                {
                                	case 1:
                                		$acct = "500 "; $lenacde = 4; $debit = $n50dr; $credit = $n50cr;
                                		break;
                                	case 2:
                                		$acct = "600 "; $lenacde = 4; $debit = $n60dr; $credit = $n60cr;
                                		break;
                                	case 3:
                                		$acct = "700 "; $lenacde = 4; $debit = $n70dr; $credit = $n70cr;
                                		break;
                                	case 4:
                                		$acct = "800 "; $lenacde = 4; $debit = $n80dr; $credit = $n80cr;
                                		break;
                                	case 5:
                                		$acct = "900 "; $lenacde = 4; $debit = $n90dr; $credit = $n90cr;
                                		break;
                                	case 6:
                                		$acct = "1000 "; $lenacde = 5; $debit = $n100dr; $credit = $n100cr;
                                		break;
                                	case 7:
                                		$acct = "1100 "; $lenacde = 5; $debit = $n110dr; $credit = $n110cr;
                                		break;
                                	case 8:
                                		$acct = "1200 "; $lenacde = 5; $debit = $n120dr; $credit = $n120cr;
                                		break;
                                }
                        }
                            $getAcctName = LBCoa::select('acctname')
                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                                    ->orderBy('acctcode')
                                    ->first();


                                if ($debit!=0 || $credit!=0) {
                                     $data[] = [
                                    'AcctCode' => $acct,
                                    'AcctName' => $getAcctName->acctname,
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];
                                }
                }
                // end of first loop
                for ($x=1; $x <= $arrloop ; $x++) {
                    $acctcde = "";
                    $acctnme="";
                    $lencde="";
                    $acctCodes = array();
                       if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company =='MORTUARY') {
                            switch ($x) {
                                        case 1:
                                            $acctcde = "50";
				                            $acctnme = "DIRECT COST";
				                            $lencde = 4;
                                            break;
                                        case 2:
				                            $acctcde = "60";
				                            $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
				                            $lencde = 4;
				                            break;
			                            case 3:
				                            $acctcde = "70";
				                            $acctnme = "PROVISION FOR INCOME TAX";
				                            $lencde = 4;
				                            break;
                                        case 4:
				                            $acctcde = "80";
				                            $acctnme = "PARK OPERATING EXPENSE";
				                            $lencde = 4;
				                            break;
			                            case 5:
				                            $acctcde = "90";
				                            $acctnme = "HEAD OFFICE EXPENSE";
				                            $lencde = 4;
				                            break;
			                            case 6:
				                            $acctcde = "100";
				                            $acctnme = "CONFIDENTIAL EXPENSES";
				                            $lencde = 5;
				                            break;
                            }
                        }else{
                            switch ($x) {
                                        case 1:
                                        	$acctcde = "50";
                                        	$acctnme = "DIRECT COST";
                                        	$lencde = 4;
                                        	break;
                                        case 2:
                                        	$acctcde = "60";
                                        	$acctnme = "MARKETING AND SELLING EXPENSES";
                                        	$lencde = 4;
                                        	break;
                                        case 3:
                                        	$acctcde = "70";
                                        	$acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                                        	$lencde = 4;
                                        	break;
                                        case 4:
                                        	$acctcde = "80";
                                        	$acctnme = "PARK OPERATING EXPENSE";
                                        	$lencde = 4;
                                        	break;
                                        case 5:
                                        	$acctcde = "90";
                                        	$acctnme = "HEAD OFFICE EXPENSE";
                                        	$lencde = 4;
                                        	break;
                                        case 6:
                                        	$acctcde = "100";
                                        	$acctnme = "CONFIDENTIAL EXPENSES";
                                        	$lencde = 5;
                                        	break;
                                        case 7:
                                        	$acctcde = "110";
                                        	$acctnme = "CENTRAL DEPARTMENT EXPENSES";
                                        	$lencde = 5;
                                        	break;
                                        case 8:
                                        	$acctcde = "120";
                                        	$acctnme = "PROVISION FOR INCOME TAX";
                                        	$lencde = 5;
                                        	break;
		                    }
                        }
                        if ($x == 1) {
                                    for ($a=0; $a <= $arrloop ; $a++) {
                                        $acctcode = $acctcde.$a." ";
                                        $getAcctC = array();

                                        if ($include_jv == 'yes') {
                                            $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                            ->join('tJvDvHead', function ($join) {
                                                              $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                                 ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                              })
                                                            ->where('tJvDvHead.brcode',$request->brcode)
                                                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                            ->where('cancelled',0)
                                                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                                                            ->get();
                                        }else{
                                             $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                            ->join('tJvDvHead', function ($join) {
                                                              $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                                 ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                              })
                                                            ->where('tJvDvHead.brcode',$request->brcode)
                                                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                            ->where('cancelled',0)
                                                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                                                            ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                                                            ->get();

                                        }
                                        foreach ($getAcctC as $acct) {
                                            $getAcctName = LBCoa::select('acctname')
                                            ->where("acctcode", $acct->acctcode)
                                            ->orderBy('acctcode')
                                            ->first();
                                                if ($getAcctName) {
                                                    if ($include_jv == 'yes') {
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                                    }else{
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                                    }
                                                }
                                                    $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                                                    $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                                                     if ($debit!=0 || $credit!=0) {
                                                        $data[] = [
                                                        'AcctCode' => $acct->acctcode,
                                                        'AcctName' => $getAcctName->acctname,
                                                        'Debit' => $debit,
                                                        'Credit' => $credit
                                                        ];
                                                     }
                                        }
                                    }
                        }else{
                            for ($i=0; $i <= $arrloop ; $i++) {
                                    $acct = $acctcde.$i." ";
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
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                                    ->get();
                                                    if (count($getAcct) > 0) {
                                                     array_push($acctCodes,$getAcct);
                                                    }

                                                }else{
                                                    $getAcct = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                                    ->get();
                                                     if (count($getAcct) > 0) {
                                                        array_push($acctCodes,$getAcct);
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
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                            }else{
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                            }

                                                $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                                                $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                                                    if ($debit!=0 || $credit!=0) {
                                                        $data[] = [
                                                        'AcctCode' => $acct->acctcode,
                                                        'AcctName' => $getAcctName->acctname,
                                                        'Debit' => $debit,
                                                        'Credit' => $credit
                                                        ];
                                                    }
                                        }
                                    }
                                }
                            }

                        }
                }

             if (count($data) > 0) {
                    return response()->json(['message'=>'Record Found','Rows'=>$data]);
             }else{
                    return response()->json(['message'=>'No data found','Rows'=>[]],400);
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

            $n50dr = 0; $n50cr = 0;
            $n60dr = 0; $n60cr = 0;
            $n70dr = 0; $n70cr = 0;
            $n80dr = 0; $n80cr = 0;
            $n90dr = 0; $n90cr = 0;
            $n100dr = 0; $n100cr = 0;
            $n110dr = 0; $n110cr = 0;
            $n120dr = 0; $n120cr = 0;
            $final_data = array();
            $data = array();

           $branch = LBBranch::select('Company','mydb')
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

           $acctCodes1=  collect($acctCodes1)->flatten(1)->pluck('acctcode')->values()->toArray();
           $acctCodes2=  collect($acctCodes2)->flatten(1)->pluck('acctcode')->values()->toArray();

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

                   }else{
                        $acctCodes2[$i] = "";
                   }
                }
            }else{
                for ($i=0; $i < count($acctCodes1) ; $i++) {
                    $var = $acctCodes1[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70" || substr($var,0,2)=="80"  || substr($var,0,2)=="90" ||substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                        $acctCodes1[$i] = "";
                   }
                }
                 for ($i=0; $i < count($acctCodes2) ; $i++) {
                    $var = $acctCodes2[$i];
                   if (substr($var,0,2)=="50" || substr($var,0,2)=="60" || substr($var,0,2)=="70" || substr($var,0,2)=="80" || substr($var,0,2)=="90" || substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {

                   }else{
                        $acctCodes2[$i] = "";
                   }
                }
            }


            $acctCodes1 = collect($acctCodes1)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

            $acctCodes2 = collect($acctCodes2)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

                foreach ($acctCodes1 as $acct) {
                        $getAcctName = LBCoa::select('acctname')
                        ->where('acctcode',$acct)
                        ->first();

                        $getDv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',0)
                        ->first();
                           $debit = !$getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
                           $credit = !$getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

                        $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',1)
                        ->where('canceldate','>',$request->dateFrom)
                        ->whereNotNull('jvnumber')
                        ->where('jvnumber','!=','')
                        ->where('jvnumber','!=','0')
                        ->first();

                       $debit += !$getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
                       $credit += !$getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;


                       if ($debit != 0 || $credit !=0) {
                         $data['First'][] = [
                            'AcctCode' => $acct,
                            'AcctName' => $getAcctName->acctname,
                            'Debit' => $debit,
                            'Credit' => $credit
                        ];
                       }

                }


                foreach ($acctCodes2 as $acct) {
                        $lef2acde = substr($acct,0,2);
                        $getDv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',0)
                        ->first();

                        $debit = !$getDv || is_null($getDv->total1) ? 0 : $getDv->total1;
                        $credit = !$getDv || is_null($getDv->total2) ? 0 : $getDv->total2;

                        $getDvJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tDvHead', function ($join) {
                        $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                        ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                        })
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$acct)
                        ->where('cancelled',1)
                        ->where('canceldate','>',$request->dateFrom)
                        ->whereNotNull('jvnumber')
                        ->where('jvnumber','!=','')
                        ->where('jvnumber','!=','0')
                        ->first();

                       $debit += !$getDvJv || is_null($getDvJv->total1) ? 0 : $getDvJv->total1;
                       $credit += !$getDvJv || is_null($getDvJv->total2) ? 0 : $getDvJv->total2;


                       if ($branch->company == 'VENTURES' || $branch->company == 'MORTUARY') {
                                switch($lef2acde)
                                {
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
                       }else{
                        	    switch ($lef2acde)
		                        {
		                        	case "50":
		                        		$n50dr += $debit; $n50cr += $credit; break;
		                        	case "60":
		                        		$n60dr += $debit; $n60cr += $credit; break;
		                        	case "70":
		                        		$n70dr += $debit; $n70cr += $credit; break;
		                        	case "80":
		                        		$n80dr += $debit; $n80cr += $credit; break;
		                        	case "90":
		                        		$n90dr += $debit; $n90cr += $credit; break;
		                        	case "10":
		                        		$n100dr += $debit; $n100cr += $credit; break;
		                        	case "11":
		                        		$n110dr += $debit; $n110cr += $credit; break;
		                        	case "12":
		                        		$n120dr += $debit; $n120cr += $credit; break;
		                        }
                        }
                }


                for ($x=1; $x <= 8 ; $x++) {
                        $acct = "";
                        $lenacde = "";
                        if ($branch->company =='VENTURES' || $branch->company == 'MORTUARY') {
                            switch ($x) {
                                case 1:
                                    $acct = "500 ";
                                    $lenacde = 4;
                                    $debit = $n50dr;
                                    $credit = $n50cr;
                                    break;
                                case 2:
                                    $acct = "600 ";
                                    $lenacde = 4;
                                    $debit = $n60dr;
                                    $credit = $n60cr;
                                    break;
                                case 3:
                                    $acct = "700 ";
                                    $lenacde = 4;
                                    $debit = $n70dr;
                                    $credit = $n70cr;
                                    break;


                            }
                                $getAcctName = LBCoa::select('acctname')
                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                                    ->orderBy('acctcode')
                                    ->first();
                                if ($debit != 0 || $credit != 0) {
                                    $data['First'][] = [
                                    'AcctCode' => $acct,
                                    'AcctName' => $getAcctName->acctname,
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];
                                }


                        }else{
                                switch ($x)
                                {
                                	case 1:
                                		$acct = "500 "; $lenacde = 4; $debit = $n50dr; $credit = $n50cr;
                                		break;
                                	case 2:
                                		$acct = "600 "; $lenacde = 4; $debit = $n60dr; $credit = $n60cr;
                                		break;
                                	case 3:
                                		$acct = "700 "; $lenacde = 4; $debit = $n70dr; $credit = $n70cr;
                                		break;
                                	case 4:
                                		$acct = "800 "; $lenacde = 4; $debit = $n80dr; $credit = $n80cr;
                                		break;
                                	case 5:
                                		$acct = "900 "; $lenacde = 4; $debit = $n90dr; $credit = $n90cr;
                                		break;
                                	case 6:
                                		$acct = "1000 "; $lenacde = 5; $debit = $n100dr; $credit = $n100cr;
                                		break;
                                	case 7:
                                		$acct = "1100 "; $lenacde = 5; $debit = $n110dr; $credit = $n110cr;
                                		break;
                                	case 8:
                                		$acct = "1200 "; $lenacde = 5; $debit = $n120dr; $credit = $n120cr;
                                		break;
                                }
                               $getAcctName = LBCoa::select('acctname')
                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                                    ->orderBy('acctcode')
                                    ->first();


                                if ($debit != 0 || $credit != 0) {
                                  $data['First'][] = [
                                    'AcctCode' => $acct,
                                    'AcctName' => $getAcctName->acctname,
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];
                                }

                        }
                }

             for ($x=1; $x <= 8; $x++) {
                $z = 1;
                $aa = 0;
                $acctcde = "";
                $acctCodes1 = [];
                $acctnme="";
                $lencde="";
                if ($branch->company == 'VENTURES' || $branch->company =='MORTUARY') {
                    switch ($x) {
                        case 1:
                            $acctcde = "50";
				            $acctnme = "DIRECT COST";
				            $lencde = 4;
                            break;
                        case 2:
				            $acctcde = "60";
				            $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
				            $lencde = 4;
				            break;
			            case 3:
				            $acctcde = "70";
				            $acctnme = "PROVISION FOR INCOME TAX";
				            $lencde = 4;
				            break;
                    }
                }else{
                    switch ($x) {
                            case 1:
                            	$acctcde = "50";
                            	$acctnme = "DIRECT COST";
                            	$lencde = 4;
                            	break;
                            case 2:
                            	$acctcde = "60";
                            	$acctnme = "MARKETING AND SELLING EXPENSES";
                            	$lencde = 4;
                            	break;
                            case 3:
                            	$acctcde = "70";
                            	$acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                            	$lencde = 4;
                            	break;
                            case 4:
                            	$acctcde = "80";
                            	$acctnme = "PARK OPERATING EXPENSE";
                            	$lencde = 4;
                            	break;
                            case 5:
                            	$acctcde = "90";
                            	$acctnme = "HEAD OFFICE EXPENSE";
                            	$lencde = 4;
                            	break;
                            case 6:
                            	$acctcde = "100";
                            	$acctnme = "CONFIDENTIAL EXPENSES";
                            	$lencde = 5;
                            	break;
                            case 7:
                            	$acctcde = "110";
                            	$acctnme = "CENTRAL DEPARTMENT EXPENSES";
                            	$lencde = 5;
                            	break;
                            case 8:
                            	$acctcde = "120";
                            	$acctnme = "PROVISION FOR INCOME TAX";
                            	$lencde = 5;
                            	break;
		            }
                }

                for ($y=0; $y <=9 ; $y++) {
                            $acctcode = $acctcde.$y." ";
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
                        ->where('tDvHead.brcode',$request->brcode)
                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                        ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                        ->where('cancelled',0)
                        ->get();

                        $acctCodes = collect($getDv)->flatten(1)->pluck('acctcode')->values()->toArray();
                        if (count($getDv) > 0) {
                            array_push($acctCodes1,$acctCodes);
                        }
                    }
                }

                 if ($x == 1) {
                       if (count($acctCodes1) > 0) {
                            for ($a=0; $a <= 9 ; $a++) {
                                $filcde = $acctcde.$a." ";
                                $lencde = 4;
                                foreach ($acctCodes1 as $act => $value) {
                                    foreach ($value as $ct) {
                                    if (substr($ct,0,$lencde) == $filcde) {
                                        $getLbCOA = LBCoa::select('acctname')
                                        ->where('acctcode',$ct)
                                        ->orderby('acctcode')
                                        ->first();

                                        $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',0)
                                        ->first();

                                        $debit = !$getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                                        $credit = !$getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                                        $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',1)
                                        ->whereNotBetween('canceldate',[$request->dateFrom,$request->dateTo])
                                        ->where('jvnumber','!=','')
                                        ->whereNotNull('jvnumber')
                                        ->where('jvnumber','!=',0)
                                        ->first();

                                        if (!$getTotalJv) {
                                             $debit += !$getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                            $credit += !$getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                                        }

                                        if($debit  > 0 || $credit > 0)
                                            {
                                            $data['DETAILED REPORT FOR '.$acctnme][$filcde][] = [
                                                    'AcctCode' => $ct,
                                                    'AcctName' => $getLbCOA->acctname,
                                                    'Debit' => $debit,
                                                    'Credit' => $credit
                                                ];
                                            }
                                        }
                                    }
                                }
                            }
                       }

                    }else{
                        foreach ($acctCodes1 as $act => $value) {
                            foreach ($value as $ct) {
                               $getLbCOA = LBCoa::select('acctname')
                                        ->where('acctcode',$ct)
                                        ->orderby('acctcode')
                                        ->first();

                                if ($act != "") {

                                        $getTotalDbCd = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',0)
                                        ->first();

                                        $debit = !$getTotalDbCd || is_null($getTotalDbCd->total1) ? 0 : $getTotalDbCd->total1;
                                        $credit = !$getTotalDbCd || is_null($getTotalDbCd->total2) ? 0 : $getTotalDbCd->total2;

                                        $getTotalJv = DVBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                        ->join('tDvHead', function ($join) {
                                            $join->on('tDvBody.brcode', '=', 'tDvHead.brcode')
                                                ->on('tDvBody.dvnumber', '=', 'tDvHead.dvnumber');
                                        })
                                        ->where('tDvBody.brcode',$request->brcode)
                                        ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                                        ->where('acctcode',$ct)
                                        ->where('cancelled',1)
                                        ->where('canceldate','>',$request->dateFrom)
                                        ->whereNotNull('jvnumber')
                                        ->where('jvnumber','!=','')
                                        ->where('jvnumber','!=',0)
                                        ->first();

                                         if (!$getTotalJv) {
                                             $debit += !$getTotalJv || is_null($getTotalJv->total1) ? 0 : $getTotalJv->total1;
                                             $credit += !$getTotalJv || is_null($getTotalJv->total2) ? 0 : $getTotalJv->total2;
                                        }

                                         if($debit  > 0 || $credit > 0)
                                            {
                                                $data['DETAILED REPORT FOR '.$acctnme][] = [
                                                    'AcctCode' => $ct,
                                                    'AcctName' => $getLbCOA->acctname,
                                                    'Debit' => $debit,
                                                    'Credit' => $credit
                                                ];
                                            }
                                }
                            }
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
        $footer['print_name'] = "DISBURSEMENT VOUCHER";
        $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

              $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.VRBPrint',
            ['header' => $header, 'body' => $data, 'footer' => $footer]
        )->setPaper('letter', 'portrait');
         return $pdf->stream('vrbprint' . $request->dateFrom.' - '.$request->dateTo . ".pdf");

    }

    public function vrbPrint1(Request $request)
    {

            $vp_code = '200 100';
            $data = array();
            $final_data = array();
            $getBrLoc = LBBranch::select('company')
            ->where('brcode',$request->brcode)
            ->first();
            $getDvDetail = DVHead::select(DB::raw('SUM(debit) as dvdetaildr'),DB::raw('SUM(credit) as dvdetailcr'))
                ->join('tDvBodyDetail', function ($join) {
                  $join->on('tDvHead.brcode', '=', 'tDvBodyDetail.brcode')
                       ->on('tDvHead.dvnumber', '=', 'tDvBodyDetail.dvnumber');
                    })
                    ->where('tDvHead.brcode',$request->brcode)
                    ->where('cancelled',0)
                    ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                    ->first();


            if (!$getDvDetail) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
            }

                if ($getDvDetail->dvdetaildr != $getDvDetail->dvdetailcr) {
                    $getDvDetails = DVBodyDetail::selectRaw('DISTINCT(tDvBodyDetail.dvnumber)')
                    ->join('tDvBodyDetail', function ($join) {
                    $join->on('tDvHead.brcode', '=', 'tDvBodyDetail.brcode')
                       ->on('tDvHead.dvnumber', '=', 'tDvBodyDetail.dvnumber');
                    })
                    ->where('tDvHead.brcode',$request->brcode)
                    ->where('cancelled',0)
                    ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                    ->where('tDvBodyDetail.dvnumber','!=','')
                    ->get();

                    if(count($getDvDetails)>0){
                        foreach ($getDvDetails as $dvNumber) {
                            // DVBodyDetail::create([
                            //     'brcode' => $request->brcode,
                            //     'dvnumber' => $dvNumber->dvnumber,
                            //     'acctcode' => '99999999',
                            //     'debit' => 0,
                            //     'credit' => 0,
                            // ]);
                            DB::table('tDvBodyDetail')->insertUsing(
                            ['brcode', 'dvnumber', 'acctcode', 'debit', 'credit'],
                            DB::table('tDvBody')
                            ->select('brcode', 'dvnumber', 'acctcode', 'debit', 'credit')
                            ->where('brcode', $request->brcode)
                            ->whereNotIn('id', DB::table('tDvBodyDetail')->select('acctcode')->where('dvnumber', $dvNumber->dvnumber)->where('brcode', $request->brcode))
                            );
                        }
                    }
                }
                if ($getBrLoc->company == 'CREMATORY' || $getBrLoc->company == 'KIA' || $getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'GARDEN PAWS') {
                     $vp_code = '200 200';
                }
                $getDvHead = DvHead::select("*",DB::raw("COALESCE(canceldate,'') as canceldate"))
                ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                ->where('brcode',$request->brcode)
                ->orderby('dvdate')
                ->orderby('dvnumber')
                ->get();

                foreach ($getDvHead as $dv) {

                    $payee = trim($dv->payee);
	                $paypos = stripos($payee,"[");
	                if ($paypos>0) { $payee = substr($payee,0,$paypos); }
	                $payee = str_replace("xxx","",$payee);

                    $lcPayee = $dv->cancelled == 1 ? 'C A N C E L L E D' : $payee;
                    $final_data['Date'] = $dv->dvdate;
                    $final_data['Payee']= $lcPayee;
                    $final_data['DvNum'] = $dv->dvnumber;
                    $final_data['chkNo'] = "";
                    $final_data['chkDate']= "";
                    $final_data['AcctCode'] = array();
                    $final_data['cCredit']= array();
                    $final_data['cDebit']= array();
                    $final_data['nCredit'] = 0;
                    $final_data['nDebit'] = 0;

                    $final_data['vp'] = 0;
                    $final_data['drcost'] =0;
                    $final_data['mkt'] =0;
                    $final_data['gen']=0;
                    $final_data['park']=0;
                    $final_data['head']=0;
                    $final_data['confi']=0;
                    $final_data['central']=0;
                    $final_data['prov']=0;
                    if ($dv->cancelled == 0) {
                        $getCheck = DVCheckData::where('brcode',$request->brcode)
                        ->where('dvnumber',$dv->dvnumber)
                        ->where('checkstatus','<',5)
                        ->orderby('uid','desc')
                        ->first();
                        $dvBody =array();
                        if ($getCheck) {
                                $final_data['chkNo'] = $getCheck->checknumber;
                                $final_data['chkDate']= $getCheck->checkdate;
                        }
                        $getDvBodyDetail = DVBodyDetail::where('brcode',$request->brcode)
                        ->where('dvnumber',$dv->dvnumber)
                        ->orderby('acctcode')
                        ->get();

                        if (count($getDvBodyDetail) > 0) {

                            $dvBody = $getDvBodyDetail;
                        }else{
                            $getDvBody = DVBody::where('brcode',$request->brcode)
                            ->where('dvnumber',$dv->dvnumber)
                            ->orderby('acctcode')
                            ->get();
                            $dvBody = $getDvBody;
                        }

                        foreach ($dvBody as $dvData) {
                            if ($dvData->acctcode == $vp_code) {
                                $final_data['vp'] += $dvData->credit;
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
                                    if ($i == 1 && substr($dvData->acctcode,0,4) == $ac) {
                                      $final_data['drcost'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                    }
                                    if ($i == 2 && substr($dvData->acctcode,0,4) == $ac) {
                                      $final_data['mkt'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                    }
                                    if ($i == 3 && substr($dvData->acctcode,0,4) == $ac) {
                                      $final_data['gen'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                    }
                                    if ($i == 4 && substr($dvData->acctcode,0,4) == $ac) {
                                      $final_data['park'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                    }
                                    if ($i == 5 && substr($dvData->acctcode,0,4) == $ac) {
                                      $final_data['head'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                }
                            }
                            }elseif ($i>=6 && $i<=8) {
                             for ($x=0; $x <=9 ; $x++) {
                                $ac = $tmpac.$x." ";
                                if ($i == 6 && substr($dvData->acctcode,0,5) == $ac) {
                                      $final_data['confi'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                }
                                if ($i == 7 && substr($dvData->acctcode,0,5) == $ac) {
                                      $final_data['central'] += $dvData->credit - $dvData->debit;
                                      break 2;
                                }
                                if ($i == 8 && substr($dvData->acctcode,0,5) == $ac) {
                                      $final_data['prov'] += $dvData->debit - $dvData->credit;
                                      break 2;
                                }
                             }
                             // Search Here
                            }else{
                               array_push($final_data['AcctCode'], $dvData->acctcode);
                               array_push($final_data['cCredit'],$dvData->credit);
                               array_push($final_data['cDebit'], $dvData->debit);
                               $final_data['nCredit']+= $dvData->credit;
                               $final_data['nDebit']+= $dvData->debit;
                               break 1;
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
            $footer['print_name'] = "DISBURSEMENT VOUCHER";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

            $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.VRBPrint1',
            ['header' => $header, 'body' => $data, 'footer' => $footer]
            )->setPaper('legal', 'landscape');
            return $pdf->stream('vrbprint1' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
    }

    public function JVRBPrint(Request $request){
            $n50dr = 0; $n50cr = 0;
            $n60dr = 0; $n60cr = 0;
            $n70dr = 0; $n70cr = 0;
            $n80dr = 0; $n80cr = 0;
            $n90dr = 0; $n90cr = 0;
            $n100dr = 0; $n100cr = 0;
            $n110dr = 0; $n110cr = 0;
            $n120dr = 0; $n120cr = 0;
           $include_jv = "no";
           $exclude_jv = "";
           $allAcctCode = array();
           $acctCode1 = array();
           $acctCode2 = array();
           $data = array();
            $getBrLoc = LBBranch::select('company')
            ->where('brcode',$request->brcode)
            ->first();
            $arrloop = ($getBrLoc->company=="VENTURES" || $getBrLoc->company=="MORTUARY")? 6 : 9 ;

            if (($request->eoy == "before"  || $request->eoy == "after") && $getBrLoc->company =="EGMPC") {
                if ($request->eoy =='after') {$include_jv = "yes";}
                $exclude_jv = "'".Carbon::parse($request->dateFrom)->format('Y') . "-12-201','" . Carbon::parse($request->dateFrom)->format('Y') . "'-01-202,'". Carbon::parse($request->dateFrom)->format('Y') . "'-02-203,'". Carbon::parse($request->dateFrom)->format('Y'). "'-02-204'";

            }




            if ($include_jv == 'yes') {
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
                if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }
                $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvBody);

                 $getDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                 ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getDvBodyDetail);

                $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvAr);

                  $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->orderby('acctcode')
                    ->get();

                array_push($allAcctCode,$getJvDvGpc);

            }else{
                $getJvDvHead = tJvDvHead::where('brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('jvnumber',[$exclude_jv])
                ->orderby('jvdate')
                ->orderby('jvnumber')
                ->first();
                if (!$getJvDvHead) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }
                $getJvDvBody = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($allAcctCode,$getJvDvBody);


                $getJvDvBodyDetail = tJvDvBodyDetail::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvBodyDetail.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvBodyDetail.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

                array_push($allAcctCode,$getJvDvBodyDetail);

                 $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($allAcctCode,$getJvDvAr);

                   $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                  ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->where('cancelled',0)
                ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                ->orderby('acctcode')
                ->get();

               array_push($allAcctCode,$getJvDvGpc);

            }



            $acctCode1 =  collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();
            $acctCode2 =  collect($allAcctCode)->flatten(1)->pluck('acctcode')->values()->toArray();



            for ($i=0; $i < count($acctCode2) ; $i++) {
                    $var = $acctCode2[$i];
                   if (substr($var,0,2) == "50" || substr($var,0,2) == "60" || substr($var,0,2) == "70" || substr($var,0,2)=="80"  || substr($var,0,2)=="90" ||substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                        $acctCode2[$i] = "";
                   }
            }
            for ($i=0; $i < count($acctCode1) ; $i++) {
                    $var = $acctCode1[$i];
                   if (substr($var,0,2)=="50" || substr($var,0,2)=="60" || substr($var,0,2)=="70" || substr($var,0,2)=="80" || substr($var,0,2)=="90" || substr($var,0,4)=="1000" || substr($var,0,4)=="1100" || substr($var,0,4)=="1200") {
                   }else{
                        $acctCode1[$i] = "";
                   }
            }


            $acctCode1 = collect($acctCode1)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array

            $acctCode2 = collect($acctCode2)
                ->filter()     // removes empty values (including '')
                ->unique()     // removes duplicates
                ->values()     // reset indexes
                ->all();       // convert back to array


                if (count($acctCode2) > 0) {
                    foreach ($acctCode2 as $account) {
                        $getAcctName = LBCoa::select('acctname')
                        ->where('acctcode',$account)
                        ->first();

                        if ($include_jv == 'yes') {

                        $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                        ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                        ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode',$request->brcode)
                        ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                        ->where('acctcode',$account)
                        ->where('cancelled',0)
                        ->first();
                        }else {
                                $getJvBody = tJvDvBody::select(DB::raw('SUM(debit) as total1'),DB::raw('SUM(credit) as total2'))
                                ->join('tJvDvHead', function ($join) {
                                $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                })
                                ->where('tJvDvHead.brcode',$request->brcode)
                                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                ->where('acctcode',$account)
                                ->where('cancelled',0)
                                ->first();


                        }
                            $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                            $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                        if ($debit != 0 || $credit != 0) {
                           $data['First'][] = [
                            'AcctCode' => $account,
                            'AcctName' => $getAcctName->acctname,
                            'Debit' => $debit,
                            'Credit' => $credit
                            ];
                         }
                    }
                }
                foreach ($acctCode1 as $acct) {
                    $lef2acde = substr($acct,0,2);
                        if ($include_jv == 'yes') {
                            $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvBody.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('acctcode',$acct)
                            ->first();
                        }else{
                            $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvBody.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->where('cancelled',0)
                            ->where('acctcode',$acct)
                            ->first();
                        }

                        $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                        $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                        if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company == 'MORTUARY') {
                                switch($lef2acde)
                                {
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
                       }else{
                        	    switch ($lef2acde)
		                        {
		                        	case "50":
		                        		$n50dr += $debit; $n50cr += $credit; break;
		                        	case "60":
		                        		$n60dr += $debit; $n60cr += $credit; break;
		                        	case "70":
		                        		$n70dr += $debit; $n70cr += $credit; break;
		                        	case "80":
		                        		$n80dr += $debit; $n80cr += $credit; break;
		                        	case "90":
		                        		$n90dr += $debit; $n90cr += $credit; break;
		                        	case "10":
		                        		$n100dr += $debit; $n100cr += $credit; break;
		                        	case "11":
		                        		$n110dr += $debit; $n110cr += $credit; break;
		                        	case "12":
		                        		$n120dr += $debit; $n120cr += $credit; break;
		                        }
                        }
                    }

                for ($x=1; $x <= $arrloop ; $x++) {
                        $acct = "";
                        $lenacde = "";
                        if ($getBrLoc->company =='VENTURES' || $getBrLoc->company == 'MORTUARY') {
                            switch ($x) {
                                case 1:
                                    $acct = "500 ";
                                    $lenacde = 4;
                                    $debit = $n50dr;
                                    $credit = $n50cr;
                                    break;
                                case 2:
                                    $acct = "600 ";
                                    $lenacde = 4;
                                    $debit = $n60dr;
                                    $credit = $n60cr;
                                    break;
                                case 3:
                                    $acct = "700 ";
                                    $lenacde = 4;
                                    $debit = $n70dr;
                                    $credit = $n70cr;
                                    break;
                                case 4:
                                    $acct = "800 ";
                                    $lenacde = 4;
                                    $debit = $n80dr;
                                    $credit = $n80cr;
                                    break;
                                case 5:
                                    $acct = "900 ";
                                    $lenacde = 4;
                                    $debit = $n90dr;
                                    $credit = $n90cr;
                                    break;
                                case 6:
                                    $acct = "1000 ";
                                    $lenacde = 5;
                                    $debit = $n100dr;
                                    $credit = $n100cr;
                                    break;
                            }
                        }else{
                                switch ($x)
                                {
                                	case 1:
                                		$acct = "500 "; $lenacde = 4; $debit = $n50dr; $credit = $n50cr;
                                		break;
                                	case 2:
                                		$acct = "600 "; $lenacde = 4; $debit = $n60dr; $credit = $n60cr;
                                		break;
                                	case 3:
                                		$acct = "700 "; $lenacde = 4; $debit = $n70dr; $credit = $n70cr;
                                		break;
                                	case 4:
                                		$acct = "800 "; $lenacde = 4; $debit = $n80dr; $credit = $n80cr;
                                		break;
                                	case 5:
                                		$acct = "900 "; $lenacde = 4; $debit = $n90dr; $credit = $n90cr;
                                		break;
                                	case 6:
                                		$acct = "1000 "; $lenacde = 5; $debit = $n100dr; $credit = $n100cr;
                                		break;
                                	case 7:
                                		$acct = "1100 "; $lenacde = 5; $debit = $n110dr; $credit = $n110cr;
                                		break;
                                	case 8:
                                		$acct = "1200 "; $lenacde = 5; $debit = $n120dr; $credit = $n120cr;
                                		break;
                                }
                        }
                            $getAcctName = LBCoa::select('acctname')
                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lenacde, $acct])
                                    ->orderBy('acctcode')
                                    ->first();


                                if ($debit!=0 || $credit!=0) {
                                     $data['First'][] = [
                                    'AcctCode' => $acct,
                                    'AcctName' => $getAcctName->acctname,
                                    'Debit' => $debit,
                                    'Credit' => $credit
                                ];
                                }
                }
                // end of first loop
                for ($x=1; $x <= $arrloop ; $x++) {
                    $acctcde = "";
                    $acctnme="";
                    $lencde="";
                    $acctCodes = array();
                       if ($getBrLoc->company == 'VENTURES' || $getBrLoc->company =='MORTUARY') {
                            switch ($x) {
                                        case 1:
                                            $acctcde = "50";
				                            $acctnme = "DIRECT COST";
				                            $lencde = 4;
                                            break;
                                        case 2:
				                            $acctcde = "60";
				                            $acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
				                            $lencde = 4;
				                            break;
			                            case 3:
				                            $acctcde = "70";
				                            $acctnme = "PROVISION FOR INCOME TAX";
				                            $lencde = 4;
				                            break;
                                        case 4:
				                            $acctcde = "80";
				                            $acctnme = "PARK OPERATING EXPENSE";
				                            $lencde = 4;
				                            break;
			                            case 5:
				                            $acctcde = "90";
				                            $acctnme = "HEAD OFFICE EXPENSE";
				                            $lencde = 4;
				                            break;
			                            case 6:
				                            $acctcde = "100";
				                            $acctnme = "CONFIDENTIAL EXPENSES";
				                            $lencde = 5;
				                            break;
                            }
                        }else{
                            switch ($x) {
                                        case 1:
                                        	$acctcde = "50";
                                        	$acctnme = "DIRECT COST";
                                        	$lencde = 4;
                                        	break;
                                        case 2:
                                        	$acctcde = "60";
                                        	$acctnme = "MARKETING AND SELLING EXPENSES";
                                        	$lencde = 4;
                                        	break;
                                        case 3:
                                        	$acctcde = "70";
                                        	$acctnme = "GENERAL AND ADMINISTRATIVE EXPENSES";
                                        	$lencde = 4;
                                        	break;
                                        case 4:
                                        	$acctcde = "80";
                                        	$acctnme = "PARK OPERATING EXPENSE";
                                        	$lencde = 4;
                                        	break;
                                        case 5:
                                        	$acctcde = "90";
                                        	$acctnme = "HEAD OFFICE EXPENSE";
                                        	$lencde = 4;
                                        	break;
                                        case 6:
                                        	$acctcde = "100";
                                        	$acctnme = "CONFIDENTIAL EXPENSES";
                                        	$lencde = 5;
                                        	break;
                                        case 7:
                                        	$acctcde = "110";
                                        	$acctnme = "CENTRAL DEPARTMENT EXPENSES";
                                        	$lencde = 5;
                                        	break;
                                        case 8:
                                        	$acctcde = "120";
                                        	$acctnme = "PROVISION FOR INCOME TAX";
                                        	$lencde = 5;
                                        	break;
		                    }
                        }
                        if ($x == 1) {
                                    for ($a=0; $a <= $arrloop ; $a++) {
                                        $acctcode = $acctcde.$a." ";
                                        $getAcctC = array();

                                        if ($include_jv == 'yes') {
                                            $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                            ->join('tJvDvHead', function ($join) {
                                                              $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                                 ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                              })
                                                            ->where('tJvDvHead.brcode',$request->brcode)
                                                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                            ->where('cancelled',0)
                                                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                                                            ->get();
                                        }else{
                                             $getAcctC = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                            ->join('tJvDvHead', function ($join) {
                                                              $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                                 ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                              })
                                                            ->where('tJvDvHead.brcode',$request->brcode)
                                                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                            ->where('cancelled',0)
                                                            ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acctcode])
                                                            ->whereNotIn('tJvDvHead.jvnumber',[$exclude_jv])
                                                            ->get();

                                        }
                                        foreach ($getAcctC as $acct) {
                                            $getAcctName = LBCoa::select('acctname')
                                            ->where("acctcode", $acct->acctcode)
                                            ->orderBy('acctcode')
                                            ->first();
                                                if ($getAcctName) {
                                                    if ($include_jv == 'yes') {
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                                    }else{
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                                    }
                                                }
                                                    $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                                                    $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                                                     if ($debit!=0 || $credit!=0) {
                                                        $data[$acctnme]['DETAILED REPORT '. $acctnme. " [ ".$acctcode."]"][] = [
                                                        'AcctCode' => $acct->acctcode,
                                                        'AcctName' => $getAcctName->acctname,
                                                        'Debit' => $debit,
                                                        'Credit' => $credit
                                                        ];
                                                     }
                                        }
                                    }
                        }else{
                            for ($i=0; $i <= $arrloop ; $i++) {
                                    $acct = $acctcde.$i." ";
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
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                                    ->get();
                                                    if (count($getAcct) > 0) {
                                                     array_push($acctCodes,$getAcct);
                                                    }

                                                }else{
                                                    $getAcct = tJvDvBody::select(DB::raw("DISTINCT(acctcode) as acctcode"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('tJvDvHead.bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->whereRaw("LEFT(acctcode, ?) = ?", [$lencde, $acct])
                                                    ->get();
                                                     if (count($getAcct) > 0) {
                                                        array_push($acctCodes,$getAcct);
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
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                            }else{
                                                    $getJvBody = tJvDvBody::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                                                    ->join('tJvDvHead', function ($join) {
                                                    $join->on('tJvDvBody.brcode', '=', 'tJvDvHead.brcode')
                                                    ->on('tJvDvBody.jvnumber', '=', 'tJvDvHead.jvnumber');
                                                    })
                                                    ->where('tJvDvBody.brcode',$request->brcode)
                                                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                                                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                                                    ->where('cancelled',0)
                                                    ->where('acctcode',$acct->acctcode)
                                                    ->first();
                                            }

                                                $debit = !$getJvBody || is_null($getJvBody->total1) ? 0 : $getJvBody->total1;
                                                $credit = !$getJvBody || is_null($getJvBody->total2) ? 0 : $getJvBody->total2;

                                                    if ($debit!=0 || $credit!=0) {
                                                        $data['DETAILED REPORT '.$acctnme][] = [
                                                        'AcctCode' => $acct->acctcode,
                                                        'AcctName' => $getAcctName->acctname,
                                                        'Debit' => $debit,
                                                        'Credit' => $credit
                                                        ];
                                                    }
                                        }
                                    }
                                }
                            }

                        }
                }
             $data2 = array();
             $data3 = array();
            $yearArr = array();
            for ($ix=1; $ix <= 6 ; $ix++) {
                switch ($ix) {
                    case 1:
                        $acctcode = "100 200";
                        $acctname = "UNREALIZED GROSS PROFIT";
                        break;
                    case 2:
                        $acctcode = "100 200-01";
                        $acctname = "UNREALIZED GROSS PROFIT LOT";
                        break;
                    case 3:
                        $acctcode = "100 200-02";
                        $acctname = "UNREALIZED GROSS PROFIT PLAN";
                        break;
                    case 4:
                        $acctcode = "100 200-03";
                        $acctname = "UNREALIZED GROSS PROFIT PLUS";
                        break;
                    case 5:
                        $acctcode = "100 200-04";
                        $acctname = "UNREALIZED GROSS PROFIT CRYPT";
                        break;
                    case 6:
                        $acctcode = "100 200-05";
                        $acctname = "UNREALIZED GROSS PROFIT ENTOMBMENT";
                        break;
                }
                if ($include_jv == 'yes') {
                    $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->whereNotNull('contractyear')
                    ->where('tJvDvAr.acctcode',$acctcode)
                    ->orderby('contractyear')
                    ->get();

                    $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->whereNotNull('contractyear')
                    ->where('tJvDvGpc.acctcode',$acctcode)
                    ->orderby('contractyear')
                    ->get();

                    if (count($getJvDvAr) > 0) {
                        array_push($yearArr,$getJvDvAr);
                    }
                    if (count($getJvDvGpc) > 0) {
                       array_push($yearArr,$getJvDvGpc);
                    }
                }else{
                    $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->whereNotNull('contractyear')
                    ->where('tJvDvAr.acctcode',$acctcode)
                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                    ->orderby('contractyear')
                    ->get();

                    $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                    ->join('tJvDvHead', function ($join) {
                    $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                       ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                    })
                    ->where('tJvDvHead.brcode',$request->brcode)
                    ->whereNotNull('contractyear')
                    ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                    ->where('cancelled',0)
                    ->where('tJvDvGpc.acctcode',$acctcode)
                    ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                    ->orderby('contractyear')
                    ->get();
                    if (count($getJvDvAr) > 0) {
                        array_push($yearArr,$getJvDvAr);
                    }
                    if (count($getJvDvGpc) > 0) {
                        array_push($yearArr,$getJvDvGpc);
                    }
                }

                foreach ($yearArr as $key => $year) {
                    foreach ($year as $cYear) {
                        $debit = 0;
                        $credit = 0;
                        if ($include_jv == 'yes') {
                           $getTotalJvDvAr = JVDvAr::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvAr.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->whereNotNull('contractyear')
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvAr.contractyear',$cYear->contractyear)
                            ->first();


                            $getTotalJvDvGpc = JvDvGpc::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvGpc.brcode',$request->brcode)
                            ->whereNotNull('contractyear')
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvGpc.contractyear',$cYear->contractyear)
                            ->first();

                        }else{
                            $getTotalJvDvAr = JVDvAr::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvAr.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->whereNotNull('contractyear')
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvAr.contractyear',$cYear->contractyear)
                            ->first();


                            $getTotalJvDvGpc = JvDvGpc::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvGpc.brcode',$request->brcode)
                            ->whereNotNull('contractyear')
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvGpc.contractyear',$cYear->contractyear)
                            ->first();
                        }

                            if ($getTotalJvDvAr) {
                               $debit += $getTotalJvDvAr->total1;
                               $credit += $getTotalJvDvAr->total2;
                            }
                            if ($getTotalJvDvGpc) {
                               $debit += $getTotalJvDvGpc->total1;
                               $credit += $getTotalJvDvGpc->total2;
                            }

                                    if ($debit!=0 || $credit!=0) {
                                        $data2[$acctcode." - CONTRACT RECEIVABLES"][] = [
                                        'Year' => $cYear->contractyear,
                                        'Debit' =>  $debit,
                                        'Credit' => $credit,
                                        ];
                                    }

                    }
                }
            }

            $yearArr1 = array();
            for ($xi=1; $xi <= 6; $xi++) {
                    switch ($xi) {
                        case 1:
                        $acctcode = "200 400";
                        $acctname = "UNREALIZED GROSS PROFIT";
                        break;
                        case 2:
                        $acctcode = "200 400-01";
                        $acctname = "UNREALIZED GROSS PROFIT LOT";
                        break;
                        case 3:
                        $acctcode = "200 400-02";
                        $acctname = "UNREALIZED GROSS PROFIT PLAN";
                        break;
                        case 4:
                        $acctcode = "200 400-03";
                        $acctname = "UNREALIZED GROSS PROFIT PLUS";
                        break;
                        case 5:
                        $acctcode = "200 400-04";
                        $acctname = "UNREALIZED GROSS PROFIT CRYPT";
                        break;
                        case 6:
                        $acctcode = "200 400-05";
                        $acctname = "UNREALIZED GROSS PROFIT ENTOMBMENT";
                        break;
                    }
                    if ($include_jv == 'yes') {
                            $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                               ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvHead.brcode',$request->brcode)
                            ->whereNotNull('contractyear')
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('tJvDvAr.acctcode',$acctcode)
                            ->orderby('contractyear')
                            ->get();

                            $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                               ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvHead.brcode',$request->brcode)
                            ->whereNotNull('contractyear')
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('tJvDvGpc.acctcode',$acctcode)
                            ->orderby('contractyear')
                            ->get();

                                if (count($getJvDvAr) > 0) {
                                    array_push($yearArr1,$getJvDvAr);
                                }
                                if (count($getJvDvGpc) > 0) {
                                   array_push($yearArr1,$getJvDvGpc);
                                }
                    }else{
                        $getJvDvAr = JVDvAr::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                        ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                           ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode',$request->brcode)
                        ->whereNotNull('contractyear')
                        ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                        ->where('cancelled',0)
                        ->where('tJvDvAr.acctcode',$acctcode)
                        ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                        ->orderby('contractyear')
                        ->get();

                        $getJvDvGpc = JvDvGpc::select(DB::raw("DISTINCT(contractyear) as contractyear"))
                        ->join('tJvDvHead', function ($join) {
                        $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                           ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                        })
                        ->where('tJvDvHead.brcode',$request->brcode)
                        ->whereNotNull('contractyear')
                        ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                        ->where('cancelled',0)
                        ->where('tJvDvGpc.acctcode',$acctcode)
                        ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                        ->orderby('contractyear')
                        ->get();
                                if (count($getJvDvAr) > 0) {
                                array_push($yearArr1,$getJvDvAr);
                                }
                                if (count($getJvDvGpc) > 0) {
                                array_push($yearArr1,$getJvDvGpc);
                                }
                    }

                foreach ($yearArr1 as $key => $year) {
                    foreach ($year as $cYear) {
                        $debit = 0;
                        $credit = 0;
                        if ($include_jv == 'yes') {
                           $getTotalJvDvAr = JVDvAr::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvAr.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvAr.contractyear',$cYear->contractyear)
                            ->first();


                            $getTotalJvDvGpc = JvDvGpc::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvGpc.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvGpc.contractyear',$cYear->contractyear)
                            ->first();

                        }else{
                            $getTotalJvDvAr = JVDvAr::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvAr.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvAr.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvAr.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvAr.contractyear',$cYear->contractyear)
                            ->first();


                            $getTotalJvDvGpc = JvDvGpc::select(DB::raw("SUM(debit) as total1"),DB::raw("SUM(credit) as total2"))
                            ->join('tJvDvHead', function ($join) {
                            $join->on('tJvDvGpc.brcode', '=', 'tJvDvHead.brcode')
                            ->on('tJvDvGpc.jvnumber', '=', 'tJvDvHead.jvnumber');
                            })
                            ->where('tJvDvGpc.brcode',$request->brcode)
                            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                            ->whereNotIn("tJvDvHead.jvnumber",[$exclude_jv])
                            ->where('cancelled',0)
                            ->where('acctcode',$acctcode)
                            ->where('tJvDvGpc.contractyear',$cYear->contractyear)
                            ->first();
                        }

                            if ($getTotalJvDvAr) {
                               $debit += $getTotalJvDvAr->total1;
                               $credit += $getTotalJvDvAr->total2;
                            }
                            if ($getTotalJvDvGpc) {
                               $debit += $getTotalJvDvGpc->total1;
                               $credit += $getTotalJvDvGpc->total2;
                            }

                                    if ($debit!=0 || $credit!=0) {
                                        $data3[$acctcode." - UNREALIZED GROSS PROFIT"][] = [
                                        'Year' => $cYear->contractyear,
                                        'Debit' =>  $debit,
                                        'Credit' => $credit,
                                        ];
                                    }

                    }
                }
            }

                            // return $data2;
            $branch = LBBranch::select('paycoref')
            ->where('BrCode', $request->brcode)->first();
            $header = [
            'branch_name' => !$branch ? '' : $branch->paycoref,
            'month'=>Carbon::parse($request->dateFrom)->format("F"),
            'period' => Carbon::parse($request->dateFrom)->format('m/d/Y').' to '.Carbon::parse($request->dateTo)->format('m/d/Y'),
            ];

            $footer['draft'] = 'Run Date: ';
            $footer['print_name'] = "JOURNAL VOUCHER";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

            $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.JVRBPrint',
            ['header' => $header, 'body' => $data,'data2' =>$data2,'data3'=>$data3,  'footer' => $footer]
            )->setPaper('letter', 'portrait');
            return $pdf->stream('vrbprint1' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
    }
    public function printJVRB1(Request $request){
                $include_jv = "no";
                $exclude_jv = "";
                $looping = new ForLooping();
                $data = array();
                $final_data = array();
                $getJvDetail = tJvDvHead::select(DB::raw('SUM(debit) as jvdetaildr'),DB::raw('SUM(credit) as jvdetailcr'))
                ->join('tJvDvBodyDetail', function ($join) {
                $join->on('tJvDvHead.brcode', '=', 'tJvDvBodyDetail.brcode')
                   ->on('tJvDvHead.jvnumber', '=', 'tJvDvBodyDetail.jvnumber');
                })
                ->where('tJvDvHead.brcode',$request->brcode)
                ->where('cancelled',0)
                ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
                ->first();

                if (!$getJvDetail) {
                 return response()->json(['message'=>'No data found','Rows'=>[]],400);
                }

                if ($getJvDetail->jvdetaildr != $getJvDetail->jvdetailcr) {
                    $getJvDetails = tJvDvHead::selectRaw('DISTINCT(tJvDvBodyDetail.jvnumber)')
                    ->join('tJvDvBodyDetail', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBodyDetail.brcode')
                       ->on('tJvDvHead.dvnumber', '=', 'tJvDvBodyDetail.dvnumber');
                    })
                    ->where('tDvHead.brcode',$request->brcode)
                    ->where('cancelled',0)
                    ->whereBetween('dvdate',[$request->dateFrom,$request->dateTo])
                    ->where('tJvDvBodyDetail.jvnumber','!=','')
                    ->get();

                    if(count($getJvDetails)>0){
                        foreach ($getJvDetails as $jvNumber) {
                            DB::table('tJvDvBodyDetail')->insertUsing(
                            ['brcode', 'jvnumber', 'acctcode', 'debit', 'credit'],
                            DB::table('tJvDvBody')
                            ->select('brcode', 'jvnumber', 'acctcode', 'debit', 'credit')
                            ->where('brcode', $request->brcode)
                            ->whereNotIn('id', DB::table('tJvDvBodyDetail')->select('acctcode')->where('jvnumber', $jvNumber->jvnumber)->where('brcode', $request->brcode))
                            );
                        }
                    }
                }
            if (($request->eoy == "before"  || $request->eoy == "after") && $getBrLoc->company =="EGMPC") {
                if ($request->eoy =='after') {$include_jv = 'yes';}
                $exclude_jv = "'".Carbon::parse($request->dateFrom)->format('Y') . "-12-201','" . Carbon::parse($request->dateFrom)->format('Y') . "'-01-202,'". Carbon::parse($request->dateFrom)->format('Y') . "'-02-203,'". Carbon::parse($request->dateFrom)->format('Y'). "'-02-204'";
            }

            $JvDv = [];
          if ($include_jv == 'yes') {
            $getJvDv = tJvDvHead::where('brcode',$request->brcode)
            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
            ->where('cancelled',0)
            ->orderByRaw('RIGHT(jvnumber, 3) ASC')
            ->orderBy('jvdate', 'ASC')
            ->get();
           $JvDv = $getJvDv;
          }else{
            $getJvDv = tJvDvHead::where('brcode',$request->brcode)
            ->whereBetween('bookdate',[$request->dateFrom,$request->dateTo])
            ->where('cancelled',0)
            ->whereNotIn('jvnumber',[$exclude_jv])
            ->orderByRaw('RIGHT(jvnumber, 3) ASC')
            ->orderBy('jvdate', 'ASC')
            ->get();
           $JvDv = $getJvDv;

          }

          if (empty($JvDv)) {
             return response()->json(['message'=>'No data found','Rows'=>[]],400);
          }

          if (count($JvDv) > 0) {
                foreach ($JvDv as $jvData) {
                    $final_data['Date'] = $jvData->jvdate;
                    $final_data['JvNum'] = $jvData->jvnumber;

                    $final_data['AcctCode'] = array();
                    $final_data['cCredit']= array();
                    $final_data['cDebit']= array();
                    $final_data['nCredit'] = 0;
                    $final_data['nDebit'] = 0;

                    $final_data['drcost'] = 0;
                    $final_data['mkt'] =0;
                    $final_data['gen']=0;
                    $final_data['park']=0;
                    $final_data['head']=0;
                    $final_data['confi']=0;
                    $final_data['central']=0;
                    $final_data['prov']=0;

                    if ($jvData->cancelled == '0') {
                            $getJvDvBody = tJvDvBodyDetail::where('brcode',$request->brcode)
                            ->where('jvnumber',$jvData->jvnumber)
                            ->orderby('acctcode')
                            ->get();
                            if (count($getJvDvBody) == 0) {
                                $getJvDvBody = tJvDvBody::where('brcode',$request->brcode)
                                ->where('jvnumber',$jvData->jvnumber)
                                ->orderby('acctcode')
                                ->get();
                            }
                            if (count($getJvDvBody) > 0) {
                               foreach ($getJvDvBody as $jvBody) {
                                $debit = $jvBody->debit;
                                $credit = $jvBody->credit;
                                $arrPrefix = explode(" ", $jvBody->acctcode);
                                $prefix = intval($arrPrefix[0]);
                                    if ($prefix >= 500 && $prefix <= 599) {
                                        $final_data['drcost'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 600 && $prefix <= 699)
                                    {
                                        $final_data['mkt'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 700 && $prefix <= 799)
                                    {
                                        $final_data['gen'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 800 && $prefix <= 899)
                                    {
                                        $final_data['park'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 900 && $prefix <= 999)
                                    {
                                        $final_data['head'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 1000 && $prefix <= 1099)
                                    {
                                        $final_data['confi'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 1100 && $prefix <= 1199)
                                    {
                                        $final_data['central'] += ($debit-$credit);
                                    }
                                    elseif($prefix >= 1200 && $prefix <= 1299)
                                    {
                                        $final_data['prov'] += ($debit-$credit);
                                    }elseif($prefix >= 100 && $prefix <= 499)
                                    {
                                        array_push($final_data['AcctCode'], $jvBody->acctcode);
                                        array_push($final_data['cCredit'],$jvBody->credit);
                                        array_push($final_data['cDebit'], $jvBody->debit);
                                        $final_data['nCredit']+= $jvBody->credit;
                                        $final_data['nDebit']+= $jvBody->debit;
                                    }
                               }
                            }
                    }
                    array_push($data,$final_data);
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
            $footer['print_name'] = "JOURNAL VOUCHER";
            $footer['covered_period'] = 'Covered Period: ' . Carbon::parse($request->dateFrom)->format("m/d/Y") . ' - ' . Carbon::parse($request->dateTo)->format("m/d/Y");

            $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.ReportsMiscellaneous.IAPSReport.JVRBPrint1',
            ['header' => $header, 'body' => $data, 'footer' => $footer]
            )->setPaper('legal', 'landscape');
            return $pdf->stream('jvrbprint1' . $request->dateFrom.' - '.$request->dateTo . ".pdf");
    }



    public function checkRegisterBook1(Request $request){
        $brcode = "";
        if ($request->brcode == "001" || $request->brcode == "011") {
            $brcode = "'001', '011'";
        }else{
            $brcode = $request->brcode;
        }

        $data = array();
        $getcheckData = CheckBook::selectRaw("DISTINCT bankname,acctnum")
        ->whereIn('brcode',[$brcode])
        ->orderby('bankname')
        ->get();
            if (empty($getcheckData)) {
                return response()->json(['message'=>'No Record Found','Row'=>[]],400);
            }

        foreach ($getcheckData as $chkData) {
            $getDvChkData = DVCheckData::whereIN('brcode',[$brcode])
            ->where('bank',$chkData->bankname)
            ->whereBetween('checkdate',[$request->dateFrom,$request->dateTo])
            ->where('checkstatus','<',5)
            ->orderby('checknumber')
            ->orderby('checkdate')
            ->get();
            if (empty($getDvChkData)) {
                continue;
            }
            foreach ($getDvChkData as $dvCdata) {
                $dvCdata->cstat ="";
                switch ($dvCdata->checkstatus) {
                    case 0:
                       $dvCdata->cstat= "PREPARED";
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
                        $dvCdata->cstat="";
                }
                if ($dvCdata->checkstatus == 4 && $dvCdata->cancelledfrom!='jv') {
                        $dvCdata->cstat ="";
                        $dvCdata->checkamount = 0;
                        $dvCdata->payee = "";
                }
                $data[$chkData->bankname][]=
                [
                    'Date'=> $dvCdata->checkdate,
                    'Payee'=>$dvCdata->payee,
                    'RFV'=>'',
                    'DV'=>$dvCdata->dvnumber,
                    'CK'=>$dvCdata->checknumber,
                    'CheckAmt'=>$dvCdata->checkamount,
                    'CStat'=>$dvCdata->cstat,
                ];
            }
            if ($request->brcode !='001') {
            $getRfvHead = RFVHead::where('brcode',$request->brcode)
            ->where('bankname',$chkData->bankname)
            ->where('cancelled',0)
            ->where('chknumber','<>','')
            ->whereNotNull('chknumber')
            ->whereBetween('chkdate',[$request->dateFrom,$request->dateTo])
            ->orderby('chknumber')
            ->orderby('chkdate')
            ->get();

                foreach ($getRfvHead as $rfvData) {
                    $prevchknum = 0;
                    $rfvData->cstat = "RELEASED";
                $payee = trim(str_replace("xxx","", $rfvData->recipient));
                if (($pos = strpos($payee, "[")) !== false) {
                $payee = substr($payee, 0, $pos);
                }
                    if ($prevchknum == 0) {
                        $prevchknum = $rfvData->chknumber;
                    }else{
                        $chkNum = $prevchknum+1;
                        $loop = $rfvData->chknumber-$chkNum;
                        if ($loop > 0 && $loop<=10) {
                            for ($ix=0; $ix <= $loop ; $ix++) {
                                $newchknum = $prevchknum+$ix;
                                $getCancelledCheck = CancelledCheck::whereIn('brcode',[$brcode])
                                ->where(DB::raw("CAST(chknum as numeric(20,0))"),$newchknum)
                                ->where('bankname',$rfvData->bankname)
                                ->first();
                                if ($getCancelledCheck) {
                                     $data[$chkData->bankname][]=
                                        [
                                            'Date'=> $getCancelledCheck->canceldate,
                                            'Payee'=>"C A N C E L L E D",
                                            'RFV'=>'',
                                            'DV'=>'',
                                            'CK'=>$getCancelledCheck->chknum,
                                            'CheckAmt'=>'',
                                            'CStat'=>'CANCELLED',
                                        ];
                                }
                            }
                            $prevchknum = $newchknum;
                            continue;
                        }
                    }

                     $data[$chkData->bankname][]=
                            [
                                'Date'=> $rfvData->chkdate,
                                'Payee'=>$payee,
                                'RFV'=>$rfvData->rfvnum,
                                'DV'=>'',
                                'CK'=>$rfvData->chknum,
                                'CheckAmt'=>$rfvData->rfvamount,
                                'CStat'=>$rfvData->cstat,
                            ];
                }

            }
        }


            return $data;

    }
}
