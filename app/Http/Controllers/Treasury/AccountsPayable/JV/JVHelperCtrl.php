<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvsharing;
use App\Models\Finance\JvDvDetail;
use App\Models\Finance\JvDvAr;
use App\Models\Finance\JvDefaultSign;
use App\Models\Finance\HistoryAction;
use App\Models\Finance\fin_gltrans;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Traits\JV\GeneratesEncodedEdited;

use App\Models\Treasury\DVCheckData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Treasury\CheckBook;
use App\Models\Finance\areaGPR;

class JVHelperCtrl extends Controller
{

    use GeneratesEncodedEdited;

    private function activeJvHeadQuery($brcode, $jvnumber)
    {
        return JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->where(function ($query) {
                $query->whereNull('cancelled')
                    ->orWhere('cancelled', '<>', 1);
            });
    }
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

            if (intval($jv->temporaryjv) !== 1 || intval($jv->posted) !== 0 || intval($jv->cancelled) !== 0) {
                throw new \Exception('Only pending temporary JV records can be posted.');
            }

            app(\App\Services\Treasury\AccountsPayable\JV\CancelJvChecksService::class)
                ->cancel($brcode, $jv->bank, $jv->checkno, $jv->bookdate, $jvnumber);

            $updated = $this->activeJvHeadQuery($brcode, $jvnumber)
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

    public function processUnposting($brcode, $jvnumber, $empid, $remarks)
    {
        DB::connection('tfinance')->beginTransaction();

        try {

            // Check if the cutoff month is already posted
            $check = $this->checkCutoffPosted($brcode, $jvnumber);

            if (!$check['success']) {
                throw new \Exception($check['message']);
            }

            $jv = $this->activeJvHeadQuery($brcode, $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            $checkNo = trim($jv->checkno ?? '');
            $bank = trim($jv->bank ?? '');

            if ($bank !== '' && $checkNo !== '') {
                DVCheckData::where('brcode', $brcode)
                    ->where('bank', $bank)
                    ->where('checknumber', $checkNo)
                    ->update([
                        'cancelledfrom' => null,
                        'cancelledby'   => null,
                        'cancelledon'   => null,
                    ]);
            }

            $this->activeJvHeadQuery($brcode, $jvnumber)
                ->update([
                    'cancelled'   => 0,
                    'posted'      => 0,
                    'temporaryjv' => 0,
                    'remarks'     => $remarks,
                ]);

            $this->saveHistoryAction(
                $brcode,
                $jvnumber,
                'UNPOST',
                $empid,
                $remarks,
            );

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

    public function processCancellation($brcode, $jvnumber, $empid,  $remarks)
    {
        DB::connection('tfinance')->beginTransaction();

        try {

            $check = $this->checkCutoffPosted($brcode, $jvnumber);

            if (!$check['success']) {
                throw new \Exception($check['message']);
            }

            $jv = $this->activeJvHeadQuery($brcode, $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            $cancelledAt = now();

            $this->activeJvHeadQuery($brcode, $jvnumber)
                ->update([
                    'cancelled' => 1,
                    'posted' => 0,
                    'canceldate' => $cancelledAt,
                    'remarks' => $remarks,
                ]);

            foreach (['tJvDvBody', 'tJvDvDetail', 'tJvDvBodyDetail', 'tJvDvAr'] as $table) {
                DB::connection('tfinance')
                    ->table($table)
                    ->where('brcode', $brcode)
                    ->where('jvnumber', $jvnumber)
                    ->update([
                        'cancelled' => 1,
                        'canceldate' => $cancelledAt,
                        'remarks' => $remarks,
                    ]);
            }

            if (JvDvsharing::hasCancelledColumn()) {
                DB::connection('tfinance')
                    ->table('tJvDvSharing')
                    ->where('source', $brcode)
                    ->where('jvno', $jvnumber)
                    ->update([
                        'cancelled' => 1,
                        'canceldate' => $cancelledAt,
                    ]);
            }

            $bank = trim((string) ($jv->bank ?? ''));
            $checkNo = trim((string) ($jv->checkno ?? ''));

            if ($bank !== '' && $checkNo !== '') {
                DVCheckData::where('brcode', $jv->brcode)
                    ->where('dvnumber', $jv->dvnumber)
                    ->where('bank', $bank)
                    ->where('checknumber', $checkNo)
                    ->update([
                        'checkstatus' => 4,
                        'prevchkstat' => DB::raw('checkstatus'),
                        'cancelledby' => $empid,
                        'cancelledon' => date('Y-m-d'),
                    ]);
            }

            $this->saveHistoryAction(
                $brcode,
                $jvnumber,
                'CANCELLED',
                $empid,
                $remarks
            );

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

    /*
     * Delete JV is disabled. Use Cancel for voiding JV transactions.

    public function processDeletion($brcode, $jvnumber, $empid)
    {
        DB::connection('tfinance')->beginTransaction();
        try {
            $check = $this->checkCutoffPosted($brcode, $jvnumber);

            if (!$check['success']) {
                throw new \Exception($check['message']);
            }

            $jv = $this->activeJvHeadQuery($brcode, $jvnumber)
                ->first();

            if (!$jv) {
                throw new \Exception('JV not found.');
            }

            $this->saveHistoryAction(
                $brcode,
                $jvnumber,
                'DELETE',
                $empid,
            );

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

            JvDvsharing::where('source', $brcode)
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

    public function saveJvBodyDetail
     */
    public function saveJvBodyDetail($entryData, $account, $brcode)
    {
        $detailData = array_merge($entryData, [
            'brcode' => $brcode,
            'gross' => $account['gross'] ?? 0,
            'tin' => $account['tin'] ?? null,
            'taxpayer' => $account['taxpayer'] ?? null,
            'details' => $account['details'] ?? null,
            'atc_code' => $account['atc_code'] ?? null,
            'cancelled' => 0,
            'canceldate' => null,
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

    // comment muna baka kailanganin
    // public function getContract($brcode)
    // {
    //     try {

    //         if ($brcode == '001') {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'No IARS database for Head Office.'
    //             ], 400);
    //         }

    //         $database = ($brcode == '018')
    //             ? 'IARS'
    //             : 'IARS_' . $brcode;

    //         $contracts = DB::connection('tfinance')
    //             ->table($database . '.dbo.tPNPA')
    //             ->select('ContractNumber', 'ContractYear')
    //             ->orderBy('ContractNumber', 'asc')
    //             ->get();

    //         return response()->json([
    //             'success' => true,
    //             'database' => $database,
    //             'data' => $contracts
    //         ]);
    //     } catch (\Exception $e) {

    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    // gl_trans checker not done yet, post and unpost
    public function checkCutoffPosted($brcode, $jvnumber)
    {
        $parts = explode('-', trim($jvnumber));

        if (count($parts) < 3) {
            return [
                'success' => false,
                'message' => 'Invalid JV Number format.'
            ];
        }

        $year = (int) $parts[0];
        $month = (int) $parts[1];

        $isPosted = fin_gltrans::where('brcode', $brcode)
            ->whereYear('cutoffdate', $year)
            ->whereMonth('cutoffdate', $month)
            ->where('posted', 1)
            ->exists();

        if ($isPosted) {
            return [
                'success' => false,
                'message' => "Transactions for {$year}-" . str_pad($month, 2, '0', STR_PAD_LEFT) . " have already been posted."
            ];
        }

        return [
            'success' => true
        ];
    }

    public function saveHistoryAction(
        string $brcode,
        string $jvnumber,
        string $actionType,
        string $empid,
        ?string $reason = null
    ): void {
        // The JV route audit records complete before/after state in the outer transaction.
        if (request()->attributes->get('jv_audit_managed')) {
            return;
        }
        $jv = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->first();

        HistoryAction::create([
            'brcode'             => $brcode,
            'program_name'       => 'Journal Voucher',
            'transaction_number' => $jvnumber,
            'transaction_date'   => now(),
            'action_type'        => $actionType,
            'particulars'        => $jv?->particulars,
            'empid'              => $this->generateEncodedEdited($empid),
            'reason'             => $reason,
        ]);
    }

    public function getDefaultSignatories($brcode)
    {
        $sign = JvDefaultSign::where('brcode', $brcode)->first();

        return response()->json([
            'preparedby' => $sign?->preparedby,
            'checkedby' => $sign?->checkedby,
            'approvedby' => $sign?->approvedby,
        ]);
    }

    public function saveDefaultSignatories(Request $request)
    {
        $request->validate([
            'brcode' => 'required|string',
            'preparedby' => 'nullable|string',
            'checkedby' => 'nullable|string',
            'approvedby' => 'nullable|string',
        ]);

        JvDefaultSign::updateOrCreate(
            [
                'brcode' => $request->brcode,
            ],
            [
                'preparedby' => $request->preparedby,
                'checkedby' => $request->checkedby,
                'approvedby' => $request->approvedby,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Default signatories saved successfully.'
        ]);
    }

    public function getAreaName(Request $request, $brcode)
    {
        $validated = $request->validate([
            'bookcode' => 'required|string',
        ]);

        $brcode = trim($brcode);
        if ($brcode === '001') {
            $brcode = $validated['bookcode'];
        }

        $areaNames = areaGPR::where('brcode', $brcode)
            ->where('bookcode', $validated['bookcode'])
            ->select('areaname')
            ->distinct()
            ->orderBy('areaname')
            ->pluck('areaname');

        return response()->json([
            'brcode' => $brcode,
            'areanames' => $areaNames,
        ]);
    }

    public function syncAr(string $branch, string $number, array $main): void
    {
        $query = DB::connection('tfinance')->table('tJvDvAr')
            ->where('brcode', $branch)->where('jvnumber', $number)
            ->where(fn ($q) => $q->whereNull('cancelled')->orWhere('cancelled', '<>', 1));
        $rows = $query->lockForUpdate()->get()->map(fn ($row) => (array) $row)->all();
        foreach ($this->matchAr($main, $rows, true) as $row) {
            $original = collect($rows)->firstWhere('uid', $row['uid']);
            if ($this->toCents($original['debit']) !== $this->toCents($row['debit']) || $this->toCents($original['credit']) !== $this->toCents($row['credit'])) {
                (clone $query)->where('uid', $row['uid'])->update([
                    'debit' => $row['debit'], 'credit' => $row['credit'],
                ]);
            }
        }
    }

    public function matchAr(array $main, array $ar, bool $allowSummaryUpdate = false, bool $allowMissingAccounts = true): array
    {
        $mainGroups = collect($main)->groupBy(fn ($row) => trim($row['acctcode']));
        $result = [];
        foreach (collect($ar)->groupBy(fn ($row) => trim($row['acctcode'])) as $code => $rows) {
            $accounts = $mainGroups->get($code, collect());
            if ($accounts->isEmpty()) {
                if ($allowMissingAccounts) {
                    array_push($result, ...$rows->all());
                    continue;
                }
                $this->arError("AR account {$code} was removed or replaced. Reconcile JV GPC Details before updating.");
            }
            $debit = $accounts->sum(fn ($row) => $this->toCents($row['debit'] ?? 0));
            $credit = $accounts->sum(fn ($row) => $this->toCents($row['credit'] ?? 0));
            $same = $debit === $rows->sum(fn ($row) => $this->toCents($row['debit'] ?? 0))
                && $credit === $rows->sum(fn ($row) => $this->toCents($row['credit'] ?? 0));
            if (!$same) {
                $summary = $allowSummaryUpdate && $rows->count() === 1 && $accounts->count() === 1;
                foreach ($rows as $row) {
                    foreach (['contractnumber', 'contractyear', 'areaid', 'plantype'] as $field) {
                        if (trim((string) ($row[$field] ?? '')) !== '') {
                            $summary = false;
                        }
                    }
                }
                if (!$summary) {
                    $this->arError("JV GPC Details for account {$code} do not match the main debit/credit. Submit a matching breakdown; amounts cannot be allocated automatically.");
                }
                $row = $rows->first();
                $row['debit'] = $debit / 100;
                $row['credit'] = $credit / 100;
                $result[] = $row;
            } else {
                array_push($result, ...$rows->all());
            }
        }
        return $result;
    }

    public function checkDetails(array $main, array $details): void
    {
        // Detail rows may split an account by taxpayer; compare account totals without changing those rows.
        try {
            $this->matchAr($main, $details, false, false);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'entryAccountDetails' => 'JV Details must match the corresponding main debit/credit amounts before updating.',
            ]);
        }
    }

    private function toCents($value): int
    {
        $value = str_replace(',', '', (string) ($value ?? 0));
        if (!is_numeric($value) || (float) $value < 0) {
            $this->arError('JV amounts must be non-negative numbers.');
        }
        return (int) round((float) $value * 100);
    }

    private function arError(string $message): void
    {
        throw ValidationException::withMessages(['entryArDetails' => $message]);
    }
}
