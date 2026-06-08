<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvSharing;
use App\Models\Finance\JvDvDetail;
use App\Models\Finance\JvDvAr;

use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Finance\tFin_GlTrans;

class JVHelperCtrl extends Controller
{
    public function fetchJvAccount($jvNumber, $brcode)
    {
        $entryAccounts = JvDvBody::where('jvnumber', $jvNumber)
            ->where('brcode', $brcode)
            ->get();

        return response()->json($entryAccounts);
    }

    public function fetchJvAccountDetails($jvNumber, $brcode)
    {
        return JvDvBodyDetail::where('jvnumber', $jvNumber)
            ->where('brcode', $brcode)
            ->get();
    }

    public function processPosting($brcode, $jvnumber, $remarks = null)
    {
        DB::connection('tfinance')->beginTransaction();
        try {

            $jv = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            $checkNo = trim($jv->checkno ?? '');
            $bank = trim($jv->bank ?? '');
            $cancelDv = trim($jv->canceldv ?? '');

            if (!empty($checkNo)) {

                DVCheckData::where('brcode', $brcode)
                    ->where('bank', $bank)
                    ->where('checknumber', $checkNo)
                    ->update([
                        'cancelledfrom' => 'jv',
                        'cancelledby' => $jvnumber,
                        'cancelledon' => now(),
                    ]);
            }


            if (!empty($cancelDv)) {
            }
            JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->update([
                    'cancelled' => 0,
                    'posted' => 1,
                    'temporaryjv' => 0,
                    'remarks' => $remarks,
                ]);

            DB::connection('tfinance')->commit();

            return [
                'success' => true,
                'message' => 'JV posted successfully.',
            ];
        } catch (\Exception $e) {

            DB::connection('tfinance')->rollBack();

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function processUnposting($brcode, $jvnumber, $cutoffdate, $remarks = null)
    {
        DB::connection('tfinance')->beginTransaction();

        try {
            // Check if book entries are already posted
            $postedEntry = tFin_GlTrans::where('brcode', $brcode)
                ->where('cutoffdate', $cutoffdate)
                ->where('posted', 1)
                ->first();

            if ($postedEntry) {
                throw new \Exception('Book entries already posted!');
            }

            $jv = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            $checkNo = trim($jv->checkno ?? '');
            $bank = trim($jv->bank ?? '');

            if (!empty($checkNo)) {
                DVCheckData::where('brcode', $brcode)
                    ->where('bank', $bank)
                    ->where('checknumber', $checkNo)
                    ->update([
                        'cancelledfrom' => null,
                        'cancelledby' => null,
                        'cancelledon' => null,
                    ]);
            }

            JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->update([
                    'cancelled' => 0,
                    'posted' => 0,
                    'temporaryjv' => 0,
                    'remarks' => $remarks,
                ]);

            DB::connection('tfinance')->commit();

            return [
                'success' => true,
                'message' => 'JV unposted successfully.',
            ];
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function processCancellation($brcode, $jvnumber, $cutoffdate, $remarks = null)
    {
        DB::connection('tfinance')->beginTransaction();

        try {
            // Check if book entries are already posted
            $postedEntry = tFin_GlTrans::where('brcode', $brcode)
                ->where('cutoffdate', $cutoffdate)
                ->where('posted', 1)
                ->first();

            if ($postedEntry) {
                throw new \Exception('Book entries already posted!');
            }

            $jv = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->update([
                    'cancelled' => 1,
                    'posted' => 0,
                    'canceldate' => now(),
                    'remarks' => $remarks,
                ]);

            DB::connection('tfinance')->commit();

            return [
                'success' => true,
                'message' => 'JV cancelled successfully.',
            ];
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function processDeletion($brcode, $jvnumber, $cutoffdate)
    {
        DB::connection('tfinance')->beginTransaction();

        try {
            // Check if book entries are already posted (based from legacy)
            $postedEntry = tFin_GlTrans::where('brcode', $brcode)
                ->where('cutoffdate', $cutoffdate)
                ->where('posted', 1)
                ->first();

            if ($postedEntry) {
                throw new \Exception('Book entries already posted!');
            }

            $jv = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->delete();

            JvDvBody::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->delete();

            JvDvDetail::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->delete();

            JvDvBodyDetail::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->delete();

            JvDvAr::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->delete();

            JvDvSharing::where('source', $brcode)
                ->where('jvno', $jvnumber)
                ->delete();

            DB::connection('tfinance')->commit();

            return [
                'success' => true,
                'message' => 'JV deleted successfully.',
            ];
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function saveJvBodyDetail($entryData, $account, $brcode)
    {
        $detailData = array_merge($entryData, [
            'brcode' => $brcode,
            'gross' => $account['gross'] ?? 0,
            'tin' => $account['tin'] ?? null,
            'taxpayer' => $account['taxpayer'] ?? null,
            'details' => $account['details'] ?? null,
            'atc_code' => $account['atc_code'] ?? null,
        ]);

        return JvDvBodyDetail::create($detailData);
    }

    public function deleteJvBodyDetail($brcode, $jvnumber)
    {
        return JvDvBodyDetail::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->delete();
    }

    public function deleteJvDetail($brcode, $jvnumber)
    {
        return JvDvDetail::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->delete();
    }
}
