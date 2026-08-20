<?php
namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Models\Finance\CRM;
use App\Models\Finance\Fin_Contrec;
use App\Models\Finance\Fin_Tbl_Areagpr;
use App\Models\Libraries\PIS\LBBranch;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class UGPController extends Controller
{
 public function getUGP($brcode, $month, $year)
 {
  set_time_limit(0);
  $helper         = new DateHelperCtrl();
  $date           = $helper->dateRangeHandler((object) ['yr' => $year, 'mnth' => $month]);
  $nextcutoffdate = Carbon::parse($date->start_period)->addMonth(1)->toDateString();
  $nextyear       = Carbon::parse($date->end_period)->addYear(1)->toDateString();
  $lastyear       = Carbon::parse($date->start_period)->subYear(1)->format('Y');
  $comparative    = Carbon::create($lastyear, 12, 1)->format('Y-m-d');
  $disarray       = [];

  $extractme = 'No';

  $BrCode     = $brcode;
  $getbusName = LBBranch::select(DB::raw('RTRIM(BusName) AS BusName'))
   ->where('brcode', '=', $BrCode)
   ->first();
  $BusName = $getbusName->BusName;

  $getTCHK = CRM::selectRaw("SUM(EndBal+TrivEndBal+EpiEndBal) as TCHK, Posted")
   ->where('BookCode', '=', $BrCode)
   ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
   ->where('Posted', '=', 1)
   ->groupby('Posted')
   ->first();

  $TCHK   = ! $getTCHK || is_null($getTCHK->TCHK) ? 0.00 : floatval($getTCHK->TCHK);
  $Posted = ! $getTCHK || is_null($getTCHK->Posted) ? 0 : $getTCHK->Posted;

  try {
   if ($Posted > 0) {
    // CRM::where('BookCode', '=', $BrCode)
    //  ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
    //  ->delete();
   }
   if ($Posted == 0) {
    // Fin_Contrec::where('brcode', '=', $brcode)
    //  ->where('cutoffdate', '=', $date->start_period)
    //  ->delete();
    $extractme = 'Yes';
   }

   $getUid = Fin_Contrec::select('uid')
    ->where('brcode', '=', $BrCode)
    ->where(DB::raw('CAST(cutoffdate as DATE)'), '=', $date->start_period)
    ->first();
   $UID = ! $getUid || is_null($getUid->uid) ? 0 : $getUid->uid;

   if ($UID == 0) {
    $extractme = 'Yes';
   }

   if ($extractme == 'Yes') {

    $this->extractYes($BrCode, $date, $comparative, $disarray, $nextyear);

   }

   return $disarray;
  } catch (QueryException $e) {

   DB::rollback();
   return response()->json([
    'success' => false,
    'message' => 'Error: ' . $e->getMessage(),
   ], 400);
  }
 }

 public function extractYes($brcode, $date, $comparative, $disarray, $nextyear)
 {
  $getAreas = Fin_Tbl_Areagpr::selectRaw("(AreaId) as AI, (AreaName) as An,(nyear) as Yr")
   ->where('bookcode', $brcode)
   ->whereIn('AreaId', [DB::raw("SELECT AreaId from tcrm where BookCode ='" . $brcode . "' and CAST(DateFrom as Date) >='" . $comparative . "' and CAST(DateTo as DATE) <='" . $date->end_period . "'")])
   ->get();

  foreach ($getAreas as $areaData) {
   $mtotal = $mtotal1 = $mtotal2 = $total_plan = $total_plan_plus = $total_plan_gold = $total_epi = 0;

   $getTCM = CRM::select(DB::raw('RTRIM(BrCode) as BrCode'), DB::raw('RTRIM(ContNumber) as ContNumber'), DB::raw('RTRIM(Others) as Others'))
    ->where('BookCode', '=', $brcode)
    ->where(DB::raw('CAST(DateFrom as DATE)'), '>=', $date->start_period)
    ->where(DB::raw('CAST(DateTo as DATE)'), '<=', $date->end_period)
    ->where('AreaId', '=', $areaData->AI)
    ->where('Others', '=', $areaData->Yr)
    ->orderby('ContNumber')
    ->get();
   if (count($getTCM) > 0) {
    foreach ($getTCM as $tcmData) {
     $getMI = DB::connection($brcode)
      ->table('tSlHead')
      ->where('ContractNumber', $tcmData->ContNumber)
      ->select('mi')
      ->first();

     $mi = ! $getMI || is_null($getMI->mi) ? 0 : $getMI->mi;

     $getBalance = DB::connection($brcode)
      ->table('tArMaster')
      ->crossJoin('tPNPA')
      ->where('tPNPA.ContractNumber', $tcmData->ContNumber)
      ->where('tArMaster.ContractNumber', 'tPNPA.ContractNumber')
      ->where(DB::raw("CAST(DueDate as date)"), '>=', $date->end_period)
      ->where(DB::raw("CAST(DueDate as date)"), '<=', $nextyear)
      ->selectRaw("COUNT(balance) as ctrbal")
      ->first();

     $mimonth  = ! $getBalance || is_null($getBalance->ctrbal) ? 0 : $getBalance->ctrbal;
     $mtotal  += $mimonth == 0 ? 0 : $mimonth * $mi;

     if ($mimonth == 0) {
      $getPrevBal = DB::connection($brcode)
       ->table('tArMaster')
       ->crossJoin('tPNPA')
       ->where('tPNPA.ContractNumber', $tcmData->ContNumber)
       ->where('tPNPA.ContractNumber', $tcmData->ContNumber)
       ->where('tArMaster.ContractNumber', 'tPNPA.ContractNumber')
       ->where(DB::raw("CAST(DueDate as date)"), '>=', $date->end_period)
       ->where('Balance', '>', 0)
       ->selectRaw("COUNT(balance) as prevbal")
       ->first();

      $mtotal += ! $getPrevBal || is_null($getPrevBal->prevbal) ? 0 : $getPrevBal->prevbal;
     }
     $subquery  = DB::connection($brcode)
      ->table('tTrivPlan')
      ->where('TrivType', 'TRIVANTAGE')
      ->orWhere('TrivType', 'TRIVANTAGE PLUS')
      ->orWhere('TrivType', 'TRIVANTAGE GOLD')
      ->selectRaw("DISTINCT(ContractNumber)")
      ->get();

     $collectTriv = collect($subquery)
      ->where('TrivType', 'TRIVANTAGE')
      ->values();
     $collectTrivPlus = collect($subquery)
      ->where('TrivType', 'TRIVANTAGE PLUS')
      ->values();
     $collectTrivGold = collect($subquery)
      ->where('TrivType', 'TRIVANTAGE GOLD')
      ->values();
     $getTriv = CRM::select('TrivEndBal')
      ->where('BookCode', $brcode)
      ->where('DateFrom', $date->start_period)
      ->where('ContNumber', $tcmData->ContNumber)
      ->whereIN('ContNumber', [$collectTriv])
      ->orderby('uniqueid')
      ->first();
     $total_plan += ! $getTriv || is_null($getTriv->TrivEndBal) ? 0 : $getTriv->TrivEndBal;

     $getTrivPlus  = CRM::select('TrivEndBal')
      ->where('BookCode', $brcode)
      ->where('DateFrom', $date->start_period)
      ->where('ContNumber', $tcmData->ContNumber)
      ->whereIN('ContNumber', [$collectTrivPlus])
      ->orderby('uniqueid')
      ->first();

     $total_plan_plus += ! $getTrivPlus || is_null($getTrivPlus->TrivEndBal) ? 0 : $getTrivPlus->TrivEndBal;

     $getTrivGold  = CRM::select('TrivEndBal')
      ->where('BookCode', $brcode)
      ->where('DateFrom', $date->start_period)
      ->where('ContNumber', $tcmData->ContNumber)
      ->whereIN('ContNumber', [$collectTrivGold])
      ->orderby('uniqueid')
      ->first();

     $total_plan_gold += ! $getTrivGold || is_null($getTrivGold->TrivEndBal) ? 0 : $getTrivGold->TrivEndBal;

     $getEpiEndBal  = CRM::select('EpiEndBal')
      ->where('BookCode', $brcode)
      ->where('DateFrom', $date->start_period)
      ->where('ContNumber', $tcmData->ContNumber)
      ->orderby('uniqueid')
      ->first();

     $total_epi += ! $getEpiEndBal || is_null($getEpiEndBal->EpiEndBal) ? 0 : $getEpiEndBal->EpiEndBal;

    }
   }

   $getSumCrm = CRM::selectRaw("SUM(EndBal) as total_lot,Others")
    ->where('BookCode', $brcode)
    ->where('EndBal', '>', 0)
    ->where(DB::raw("CAST(DateFrom as DATE)"), '>=', $date->start_period)
    ->where(DB::raw("CAST(DateTo as DATE)"), '<=', $date->end_period)
    ->where('AreaID', $areaData->AI)
    ->where('Others', $areaData->Yr)
    ->groupby('Others')
    ->first();

   $mtotal2 += ! $getSumCrm || is_null($getSumCrm->total_lot) ? 0 : $getSumCrm->total_lot;

   if ($mtotal2 > 0) {
    if ($mtotal2 < $mtotal || $mtotal == 0) {
     $mtotal = $mtotal2;
    }
    $mtotal1 = $mtotal2 - $mtotal;
   }

   if ($mtotal !== 0 || $mtotal1 !== 0 || $mtotal2 !== 0 || $total_epi != 0) {
    $disarray[] = [
     "AreaId"        => $areaData->AI,
     "AreaName"      => $areaData->An,
     "ContYr"        => $areaData->Yr,
     "Total"         => $mtotal,
     "Total1"        => $mtotal1,
     "Total2"        => $mtotal2,
     "TotalPlan"     => $total_plan,
     "TotalPlanPlus" => $total_plan_plus,
     "TotalPlanGold" => $total_plan_gold,
     "TotalEpi"      => $total_epi,
    ];
   }
  }

  if (count($disarray) > 0) {
   foreach ($disarray as $arrData) {
    $checkData = Fin_Contrec::select("areaid")
     ->where('brcode', $brcode)
     ->where('cutoffdate', $date->start_period)
     ->where('areaid', $arrData->AreaId)
     ->where('contyr', $arrData->ContYr)
     ->first();

    if (! $checkData) {
     Fin_Contrec::create([
      "brcode"   => $brcode,
      "areaid"   => $arrData->AreaId,
      "areaname" => $arrData->AreaName,
      "contyr"   => $arrData->ContYr,
      "v_current",
     ]);
    }
   }
  }

 }
}
