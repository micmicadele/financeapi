<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\SIDRMonitoring;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Finance\HistoryAction;
use App\Models\Finance\InvoiceEntry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SIDRMonitoringController extends Controller
{
    private $auth;
    private $dateHelper;

    public function __construct()
    {
        $this->auth = new UsersController();
        $this->dateHelper = new DateHelperCtrl();
    }

    // Get the SIDR rows the user is allowed to see.
    public function fetch(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $query = $this->invoiceQuery();

        $this->applyVisibleRowsFilter($query);
        $this->applyBranchFilter($query, $request);
        $this->applyDateFilter($query, $request);

        $data = $query->orderBy('entrydate', 'desc')
            ->orderBy('transdate', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    // Get one SIDR row for the edit form.
    public function show(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
                'brcode' => 'required',
                'transnum' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
                'brcode.required' => 'Branch is required.',
                'transnum.required' => 'Transaction number is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        if (!$this->hasBranchAccess($request->empid, $request->brcode)) {
            return response()->json(['message' => 'You do not have access to this branch.'], 403);
        }

        $entry = $this->invoiceQuery()
            ->where('tinvoiceentry.status', '=', 0)
            ->where('tinvoiceentry.brcode', '=', trim($request->brcode))
            ->where('tinvoiceentry.transnum', '=', trim($request->transnum))
            ->first();

        if (!$entry) {
            return response()->json(['message' => 'SIDR entry was not found.'], 404);
        }

        return response()->json($entry, 200);
    }

    // Add or update a SIDR row, then save what happened in history.
    public function save(Request $request)
    {
        if ($request->has('amount')) {
            $request->merge([
                'amount' => $this->normalizeAmount($request->amount),
            ]);
        }

        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
                'brcode' => 'required',
                'transdate' => 'required|date',
                'referencedoc' => 'required|in:Sales Invoice,Charge Invoice,Delivery Receipt',
                'referencenum' => 'required',
                'supplier' => 'required',
                'tin' => 'required',
                'amount' => 'required|numeric|min:0.01',
                'particulars' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
                'brcode.required' => 'Branch is required.',
                'transdate.required' => 'SI/DR Date is required.',
                'referencedoc.required' => 'Reference Type is required.',
                'referencenum.required' => 'Reference Number is required.',
                'supplier.required' => 'Supplier is required.',
                'tin.required' => 'TIN is required.',
                'amount.required' => 'Amount is required.',
                'particulars.required' => 'Particulars is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $brcode = trim($request->brcode);
        $transnum = trim((string) $request->transnum);

        if (!$this->hasBranchAccess($request->empid, $brcode)) {
            return response()->json(['message' => 'You do not have access to this branch.'], 403);
        }

        $payload = [
            'brcode' => $brcode,
            'transdate' => Carbon::parse($this->dateHelper->fixDateFormat($request->transdate))->format('Y-m-d'),
            'referencedoc' => trim($request->referencedoc),
            'referencenum' => strtoupper(trim($request->referencenum)),
            'supplier' => trim($request->supplier),
            'tin' => trim($request->tin),
            'amount' => round($this->normalizeAmount($request->amount), 2),
            'particulars' => trim($request->particulars),
            'potype' => trim((string) $request->potype),
            'ponumber' => trim((string) $request->ponumber),
            'jonumber' => trim((string) $request->jonumber),
        ];

        $connection = DB::connection('tfinance');

        $savedTransnum = $connection->transaction(function () use ($connection, $payload, $brcode, $transnum, $request) {
            if ($transnum === '') {
                $nextTransnum = intval($connection->table('tinvoiceentry')
                    ->where('brcode', '=', $brcode)
                    ->lockForUpdate()
                    ->max('transnum')) + 1;

                $connection->table('tinvoiceentry')->insert(array_merge($payload, [
                    'transnum' => $nextTransnum,
                    'jvnumber' => '',
                    'dvnumber' => '',
                    'status' => 0,
                    'entrydate' => Carbon::now()->format('Y-m-d'),
                ]));

                // Save history after the new transaction number is created.
                $this->saveHistoryAction($request, 'add', $brcode, $nextTransnum, $payload);

                return $nextTransnum;
            }

            $updated = $connection->table('tinvoiceentry')
                ->where('brcode', '=', $brcode)
                ->where('transnum', '=', $transnum)
                ->where('status', '=', 0)
                ->where(function ($query) {
                    $query->where('dvnumber', '=', '')
                        ->orWhereNull('dvnumber');
                })
                ->update($payload);

            if (!$updated) {
                abort(response()->json(['message' => 'SIDR entry was not found or can no longer be edited.'], 404));
            }

            // Save history using the same transaction number that was edited.
            $this->saveHistoryAction($request, 'edit', $brcode, $transnum, $payload);

            return $transnum;
        });

        $entry = $this->invoiceQuery()
            ->where('tinvoiceentry.brcode', '=', $brcode)
            ->where('tinvoiceentry.transnum', '=', $savedTransnum)
            ->first();

        return response()->json([
            'message' => $transnum === '' ? 'SIDR entry saved successfully.' : 'SIDR entry updated successfully.',
            'data' => $entry,
        ], 200);
    }

    // Hide a SIDR row, then save the delete action in history.
    public function delete(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
                'brcode' => 'required',
                'transnum' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
                'brcode.required' => 'Branch is required.',
                'transnum.required' => 'Transaction number is required.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        if (!$this->hasBranchAccess($request->empid, $request->brcode)) {
            return response()->json(['message' => 'You do not have access to this branch.'], 403);
        }

        $brcode = trim($request->brcode);
        $transnum = trim($request->transnum);

        $updated = DB::connection('tfinance')->transaction(function () use ($request, $brcode, $transnum) {
            $entry = InvoiceEntry::where('brcode', '=', $brcode)
                ->where('transnum', '=', $transnum)
                ->where('status', '=', 0)
                ->first();

            if (!$entry) {
                return 0;
            }

            $updated = InvoiceEntry::where('brcode', '=', $brcode)
                ->where('transnum', '=', $transnum)
                ->where('status', '=', 0)
                ->update(['status' => 1]);

            if ($updated) {
                // Keep the old details before the row is hidden.
                $this->saveHistoryAction($request, 'delete', $brcode, $transnum, (array) $entry->getAttributes());
            }

            return $updated;
        });

        if (!$updated) {
            return response()->json(['message' => 'SIDR entry was not found.'], 404);
        }

        return response()->json(['message' => 'SIDR entry deleted successfully.'], 200);
    }

    // Get supplier choices for the SIDR form.
    public function taxpayers(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $query = TaxPayers::selectRaw("RTRIM(RegName) as RegName, RTRIM(TIN) as TIN, vat")
            ->where('Individual', '<=', 1)
            ->where('status', '=', 0);

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('RegName', 'like', '%' . $search . '%')
                    ->orWhere('TIN', 'like', '%' . $search . '%');
            });
        }

        $taxpayers = $query->orderBy('RegName')
            ->limit(50)
            ->get();

        return response()->json($taxpayers, 200);
    }

    // Get P.O choices for the selected branch and type.
    public function poNumbers(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'brcode' => 'required',
            'potype' => 'required|in:RPGAS,RPRM,RPMS,RPTE,RPOTS',
        ]);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $tableMap = [
            'RPGAS' => ['table' => 'tPOGasHead', 'branchColumn' => 'BrCode'],
            'RPRM' => ['table' => 'tPoRmHead', 'branchColumn' => 'RpBrCode'],
            'RPMS' => ['table' => 'tPurchaseHead', 'branchColumn' => 'RpBrCode'],
            'RPTE' => ['table' => 'tPurchaseHead', 'branchColumn' => 'RpBrCode'],
            'RPOTS' => ['table' => 'tPurchaseHead', 'branchColumn' => 'RpBrCode'],
        ];

        $config = $tableMap[$request->potype];
        $brcode = trim($request->brcode);

        $poNumbers = DB::connection('iams')
            ->table($config['table'])
            ->selectRaw('RTRIM(PoNumber) as ponumber')
            ->whereRaw("LTRIM(RTRIM({$config['branchColumn']})) = ?", [$brcode])
            ->orderBy('PoNumber', 'desc')
            ->limit(100)
            ->get();

        return response()->json($poNumbers, 200);
    }

    // Get J.O choices for the selected branch.
    public function joNumbers(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $joNumbers = DB::connection('iams')
            ->table('tJoHead')
            ->selectRaw('RTRIM(JoNumber) as jonumber')
            ->whereRaw('LTRIM(RTRIM(BrCode)) = ?', [trim($request->brcode)])
            ->orderBy('JoNumber', 'desc')
            ->limit(100)
            ->get();

        return response()->json($joNumbers, 200);
    }

    // Common SIDR list used by the dashboard and edit form.
    private function invoiceQuery()
    {
        return InvoiceEntry::select(
            'tinvoiceentry.transnum',
            'tinvoiceentry.brcode',
            'lbBranch.BrLoc',
            DB::raw('CAST(tinvoiceentry.entrydate AS DATE) as entrydate'),
            DB::raw('CAST(tinvoiceentry.transdate AS DATE) as transdate'),
            'tinvoiceentry.referencedoc',
            'tinvoiceentry.referencenum',
            'tinvoiceentry.tin',
            'tinvoiceentry.supplier',
            DB::raw("REPLACE(tinvoiceentry.particulars, CHAR(209), 'N') as particulars"),
            DB::raw('CAST(ROUND(tinvoiceentry.amount, 2) AS DECIMAL(18, 2)) as amount'),
            'tinvoiceentry.potype',
            'tinvoiceentry.ponumber',
            'tinvoiceentry.jonumber',
            'tinvoiceentry.jvnumber',
            'tinvoiceentry.dvnumber'
        )
            ->leftJoin('PIS.dbo.lbBranch', 'lbBranch.BrCode', '=', 'tinvoiceentry.brcode');
    }

    // Hide deleted rows and rows already made into a DV.
    private function applyVisibleRowsFilter($query): void
    {
        $query->where('tinvoiceentry.status', '=', 0)
            ->where(function ($query) {
                $query->where('tinvoiceentry.dvnumber', '=', '')
                    ->orWhereNull('tinvoiceentry.dvnumber');
            });
    }

    // Show only branches the user can access.
    private function applyBranchFilter($query, Request $request): void
    {
        if (!empty($request->brcode)) {
            if (!$this->hasBranchAccess($request->empid, trim($request->brcode))) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where('tinvoiceentry.brcode', '=', trim($request->brcode));
        } else {
            $branchAccess = $this->auth->getBranches($request->empid)->getData();
            $branchCodes = array_map(function ($item) {
                return $item->branch_code;
            }, $branchAccess);

            $query->whereIn('tinvoiceentry.brcode', $branchCodes);
        }
    }

    // Filter by SI/DR date when dates are selected.
    private function applyDateFilter($query, Request $request): void
    {
        if (!empty($request->fromDate) && !empty($request->toDate)) {
            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));
            $toDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereBetween(DB::raw('CAST(tinvoiceentry.transdate AS DATE)'), [$fromDate, $toDate]);
        } elseif (!empty($request->fromDate)) {
            $fromDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->fromDate)));

            $query->whereDate('tinvoiceentry.transdate', '=', $fromDate);
        } elseif (!empty($request->toDate)) {
            $toDate = date('Y-m-d', strtotime($this->dateHelper->fixDateFormat($request->toDate)));

            $query->whereDate('tinvoiceentry.transdate', '=', $toDate);
        }
    }

    // Check if the user can access this branch.
    private function hasBranchAccess($empid, string $brcode): bool
    {
        $branchAccess = $this->auth->getBranches($empid)->getData();

        foreach ($branchAccess as $branch) {
            if (trim($branch->branch_code) === trim($brcode)) {
                return true;
            }
        }

        return false;
    }

    // Remove commas from amounts before saving.
    private function normalizeAmount($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        $normalized = str_replace(',', '', (string) $value);

        return is_numeric($normalized) ? (float) $normalized : 0.0;
    }

    // Save a clear history row for the SIDR action.
    private function saveHistoryAction(Request $request, string $defaultAction, string $brcode, string $transnum, array $entry = []): void
    {
        $history = is_array($request->input('history')) ? $request->input('history') : [];
        $actionType = trim((string) ($history['action'] ?? $defaultAction));
        $empid = trim((string) ($history['empid'] ?? $request->empid));

        HistoryAction::create([
            'brcode' => $brcode,
            'program_name' => $history['module'] ?? 'SIDR Monitoring',
            'transaction_number' => $transnum,
            'transaction_date' => now(),
            'action_type' => $actionType,
            'particulars' => $entry['particulars'] ?? null,
            'empid' => $this->generateEncodedEdited($empid),
            'reason' => $history['reason'] ?? null,
        ]);
    }

    // Store who did it, plus the exact date and time.
    private function generateEncodedEdited(string $empid): string
    {
        return trim($empid) . '-' . now()->format('YmdHis');
    }

}
