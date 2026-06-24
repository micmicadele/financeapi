<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvSharing;
use App\Models\Finance\JvDvDetail;
use App\Models\Finance\JvDvAr;
use App\Models\Finance\HistoryAction;
use Carbon\Carbon;

use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Treasury\CheckBook;
use App\Models\Finance\tFin_GlTrans;
use Illuminate\Validation\ValidationException;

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
            $updated = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvnumber)
                ->update([
                    'cancelled' => 0,
                    'posted' => 1,
                    'temporaryjv' => 0,
                    'remarks' => $remarks,
                ]);

            if (!$updated) {
                throw new \Exception('Unable to update JV status.');
            }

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

    // public function validateBookNotPosted(
    //     string $company,
    //     string $brcode,
    //     string $bookDate
    // ): void {

    //     $jvBook = Carbon::createFromFormat(
    //         'm/d/Y',
    //         $bookDate
    //     )->format('Y-m');

    //     if ($company === 'CREMATORY') {

    //         $exists = DB::connection('crematory')
    //             ->table('fin_tbl_gltrans')
    //             ->where('brcode', $brcode)
    //             ->where('posted', 1)
    //             ->whereRaw('LEFT(refdate, 7) = ?', [$jvBook])
    //             ->exists();
    //     } elseif ($company === 'MORTUARY') {

    //         $exists = DB::connection('mortuary')
    //             ->table('fin_tbl_gltrans')
    //             ->where('brcode', $brcode)
    //             ->where('posted', 1)
    //             ->whereRaw('LEFT(refdate, 7) = ?', [$jvBook])
    //             ->exists();
    //     } else {

    //         $exists = DB::connection('tfinance')
    //             ->table('tfin_gltrans')
    //             ->where('brcode', $brcode)
    //             ->where('posted', 1)
    //             ->whereRaw('LEFT(cutoffdate, 7) = ?', [$jvBook])
    //             ->exists();
    //     }

    //     if ($exists) {
    //         throw new \Exception('Book entries already posted.');
    //     }
    // }

    public function getBanks($brcode)
    {
        return response()->json(
            CheckBook::selectRaw("
            BrCode as brcode,
            bankname as bank,
            acctnum
        ")
                ->where("brcode", $brcode)
                ->orderBy("bankname")
                ->orderBy("acctnum")
                ->get()
        );
    }

    public function getContract($brcode)
    {
        try {

            if ($brcode == '001') {
                return response()->json([
                    'success' => false,
                    'message' => 'No IARS database for Head Office.'
                ], 400);
            }

            $database = ($brcode == '018')
                ? 'IARS'
                : 'IARS_' . $brcode;

            $contracts = DB::connection('tfinance')
                ->table($database . '.dbo.tPNPA')
                ->select('ContractNumber', 'ContractYear')
                ->orderBy('ContractNumber', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'database' => $database,
                'data' => $contracts
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // gl_trans checker not done yet, post and unpost
    public function validatePostingCutoff(
        string $brcode,
        string $jvBook,
        string $company = 'TFINANCE',
        ?string $jvNumber = null,
        string $trType = 'NEW'
    ): void {

        if ($trType === 'NEW' && !empty($jvNumber)) {

            $exists = JvDvHead::where('brcode', $brcode)
                ->where('jvnumber', $jvNumber)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'jvnumber' => ['A record of the same JV number exists.']
                ]);
            }
        }

        $startDate = Carbon::createFromFormat('Y-m', $jvBook)
            ->startOfMonth()
            ->format('Y-m-d');

        $endDate = Carbon::createFromFormat('Y-m', $jvBook)
            ->endOfMonth()
            ->format('Y-m-d');

        if (
            strtoupper($company) !== 'KIA' &&
            strtoupper($company) !== 'VENTURES' &&
            strtoupper($company) !== 'TFINANCE'
        ) {

            $isPosted = tFin_GlTrans::where('brcode', $brcode)
                ->where('posted', 1)
                ->whereBetween('refdate', [$startDate, $endDate])
                ->exists();
        } else {

            if ($startDate < '2016-01-01') {
                throw ValidationException::withMessages([
                    'bookdate' => ['Already posted.']
                ]);
            }

            $isPosted = tFin_GlTrans::where('brcode', $brcode)
                ->where('posted', 1)
                ->whereBetween('cutoffdate', [$startDate, $endDate])
                ->exists();
        }

        if ($isPosted) {
            throw ValidationException::withMessages([
                'bookdate' => ['Book entries already posted.']
            ]);
        }
    }

    public function saveHistoryAction(
        string $brcode,
        string $jvnumber,
        $jvdate,
        string $actionType,
        ?string $particulars,
        ?string $empid,
        ?string $reason = null
    ) {
        HistoryAction::create([
            'brcode' => $brcode,
            'program_name' => 'JV',
            'transaction_number' => $jvnumber,
            'transaction_date' => $jvdate,
            'action_type' => $actionType,
            'particulars' => $particulars,
            'empid' => $empid,
            'reason' => $reason,
        ]);
    }
}
