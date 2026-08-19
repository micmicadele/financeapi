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
    CRM::where('BookCode', '=', $BrCode)
     ->where(DB::raw('CAST(DateFrom as DATE)'), '=', $date->start_period)
     ->delete();
   }
   if ($Posted == 0) {
    Fin_Contrec::where('brcode', '=', $brcode)
     ->where('cutoffdate', '=', $date->start_period)
     ->delete();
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

    $this->extractYes($BrCode, $date, $comparative, $disarray);

   }

  } catch (QueryException $e) {

   DB::rollback();
   return response()->json([
    'success' => false,
    'message' => 'Error: ' . $e->getMessage(),
   ], 400);
  }
 }

 public function extractYes($brcode, $date, $comparative, $disarray)
 {
  $getAreas = Fin_Tbl_Areagpr::selectRaw("(AreaId) as ai, (AreaName) as an,(nyear) as yr")
   ->where('bookcode', $brcode)
   ->whereIn('AreaId', [DB::raw("SELECT AreaId from tcrm where BookCode ='" . $brcode . "' and CAST(DateFrom as Date) >='" . $comparative . "' and CAST(DateTo as DATE) <='" . $date->end_period . "'")])
   ->get();

  foreach ($getAreas as $areaData) {
   #
  }

 }
}
