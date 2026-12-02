<?php

namespace App\Http\Controllers\Treasury\Transactions;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\BankList;
use App\Models\Deposits;
use App\Models\Finance\DVBody;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\DepositHist;
use App\Models\Treasury\DVCheckData;
use App\Models\Treasury\Files;
use App\Services\Treasury\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DepositsController extends Controller
{
    //
    public function __construct(
        protected NotificationService $notificationService
    ) {}


    public function resultChecker($result)
    {

        if ($result != null) {
            if (is_object($result)) {
                if (!empty(get_object_vars($result))) {
                    return response()->json($result);
                } elseif (count($result) > 0) {
                    // If $result is an array and it's not empty, you can return it here.
                    return response()->json($result);
                } else {
                    return response()->json(["message" => "No Record Found"], 400);
                }
            }
        }
        // If $result is null, an empty array, or an empty object, return "No Record Found."
        return response()->json(["message" => "No Record Found"], 400);
    }

    public function rules()
    {
        return [
            'brcode' => 'required|max:255',
            'acctcode' => 'required|max:255',
            'amount' => 'required|max:255',
            'collectiondate' => 'required|max:255',
            'depositdate' => 'required|max:255',

        ];
    }

    public function message()
    {
        return [
            'brcode.required' => 'BrCode is requiried',
            'acctcode.required' => 'Account Code is required',
            'amount.required' => 'Amount is requiried',
            'collectiondate.required' => 'Collection Date is requiried',
            'depositdate.required' => 'Deposit Date is requiried',

        ];
    }

    public function getDeposits()
    {
        $deposits = Deposits::query()
            ->leftJoin('trea_tbl_banks', function ($join) {
                $join->on('trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
                    ->on('trea_tbl_banks.brcode', '=', 'trea_tbl_deposits.brcode');
            })
            ->where('trea_tbl_deposits.acctcode', 'NOT LIKE', '%tokwa%')
            ->select(
                'trea_tbl_deposits.*',
                'trea_tbl_banks.bankbranch',
                'trea_tbl_banks.acctname as bankname'
            )
            ->get();

        if ($deposits->isEmpty()) {
            return response()->json(['message' => 'No Record Found'], 404);
        }

        return $this->resultChecker($deposits);
    }

    public function getDeposit($id)
    {
        // $deposit = Deposits::find($id);
        $deposit = Deposits::select('trea_tbl_deposits.*', 'trea_tbl_banks.bankbranch', 'trea_lib_banks.bankname', 'trea_tbl_banks.acctnumber')
            ->join('trea_tbl_banks', 'trea_tbl_banks.acctcode', '=', 'trea_tbl_deposits.acctcode')
            ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->where('trea_tbl_deposits.uid', '=', $id)
            ->first();

        $files = Files::where('reference_id', $deposit->uid)
            ->where('deleted_by', null)
            ->get();
        $deposit->files = $files;
        return $this->resultChecker($deposit);
    }

    public function store(Request $request)
    {

        // return $request->all();
        try {
            DB::connection('tfinance')->beginTransaction();
            $rules = $this->rules();
            $rules['docs'] = 'required|array|min:1';

            $validate = Validator::make(
                $request->all(),
                $rules,
                $this->message(),
                [
                    'docs.required' => 'Documents are required',
                ]
            );


            if ($validate->fails()) {
                return response()->json(['message' => $validate->errors()->first()], 400);
            }
            $user_id = $request->uploaded_by;

            $deposit = Deposits::create([
                'brcode' => $request->brcode,
                'acctcode' => $request->acctcode,
                'amount' => $request->amount,
                'collectiondate' => $request->collectiondate,
                'depositdate' => $request->depositdate,
                'remarks' => $request->remarks,
                'status' => 'Pending',
                'created_by' => $user_id,
            ]);

            $this->imageUpload($request, $deposit);

            if ($deposit) {

                $this->notificationService->newRequest(
                    $request->merge([
                        'transaction_id' => $deposit->uid,
                        'notification_type' => 1,
                        'users' => $request->users,
                        'uploaded_by' => $user_id,

                    ])
                );
                DB::connection('tfinance')->commit();
                return response()->json(['deposit' => $deposit, 'message' => 'New Bank Saved Succesfully']);
            }
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request)
    {

        set_time_limit(0);

        $validate = Validator::make($request->all(), [$this->rules()], $this->message());


        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }
        try {
            DB::connection('tfinance')->beginTransaction();
            $deposit = Deposits::find($request->id);
            if ($deposit) {
                $updated = $deposit->update([
                    'amount' => $request->amount,

                    // 'collectiondate' => $request->collectiondate,
                    // 'depositdate' => $request->depositdate,
                    // 'remarks' => $request->remarks,
                    // 'brcode' => $request->brcode,
                    // 'acctcode' => $request->acctcode,
                ]);

                $this->imageUpload($request, $deposit);

                if ($updated) {
                    DB::connection('tfinance')->commit();
                    return response()->json(['message' => 'Bank Deposit Updated Succesfully']);
                }
                return response()->json(['message' => 'Error Updating'], 400);
            }
            return response()->json(['message' => 'Record Not Found'], 400);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage()], 500);
        }
    }

    public function getBankAccount($id)
    {
        $banks = Bank::select('trea_tbl_banks.bankbranch', 'trea_tbl_banks.acctcode', 'trea_lib_banks.bankname')
            ->join('trea_lib_banks', 'trea_lib_banks.bankid', '=', 'trea_tbl_banks.bankid')
            ->where('brcode', '=', $id)
            ->get();
        return $this->resultChecker($banks);
    }

    public function getReport($brcode, Request $request)
    {
        set_time_limit(0);
        $currentDate = Carbon::now()->format('Y-m-d');
        
        // Get date range from request, default to current month
        $dateFrom = $request->query('date_from') ? Carbon::createFromFormat('Y-m-d', $request->query('date_from'))->format('Y-m-d') : Carbon::now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->query('date_to') ? Carbon::createFromFormat('Y-m-d', $request->query('date_to'))->format('Y-m-d') : Carbon::now()->endOfMonth()->format('Y-m-d');
        
        $array = [];

        $query = Bank::select('acctcode', 'BegBal', 'acctname as BankName', 'brcode', 'acctnumber', 'bankid')
            ->groupBy('acctcode', 'BegBal', 'acctname', 'brcode', 'acctnumber', 'bankid')
            ->orderBy('BankName')
            ->whereRaw("acctcode NOT LIKE '%tokwa%'")
            ->where('brcode', '!=', '999');
        
        // Handle "ALL" branch case
        if ($brcode !== 'ALL') {
            $query->where('brcode', '=', $brcode);
        }
        
        $banks = $query->get();

        // return $banks;
        $array = [];
        foreach ($banks as $bank) {
            $brcode = $bank->brcode;
            
            // Fetch branch details for branch name display
            $branchDetails = LBBranch::select('company', 'BrLoc')
                ->where('brcode', $bank->brcode)
                ->first();
            
            $branchName = $branchDetails ? "{$branchDetails->company} - {$branchDetails->BrLoc}" : $bank->brcode;
            
            $dvTotal = DVCheckData::where('tDvChkData.checkstatus', 2)
                ->join('tDVHead', 'tDVHead.dvnumber', '=', 'tDvChkData.dvnumber')
                ->where('tDvChkData.accountnumber', $bank->acctnumber)
                ->where('tDvChkData.brcode', '=', $bank->brcode)
                ->where('tDVHead.brcode', '=', $bank->brcode)
                ->where('tDVHead.is_fundtransfer', 0)
                ->whereBetween('tDVHead.dvdate', [$dateFrom, $dateTo])
                ->sum('tDvChkData.checkamount');


            $releasedTotal = DVCheckData::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode);
            })

                ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
                ->where('tDvChkData.checkstatus', '=', 1)
                ->where('tDvChkData.brcode', '=', $brcode)
                ->where('tDvChkData.isScheduled', '=', 'true')
                ->whereBetween('tDVHead.dvdate', [$dateFrom, $dateTo])
                ->orderBy('tDvChkData.uid', 'DESC')
                ->sum('tDvChkData.checkamount');

            $forRealeaseTotal = DVCheckData::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDvChkData.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode);
            })
                ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
                ->where('tDvChkData.checkstatus', '=', 1)
                ->where('tDvChkData.brcode', '=', $brcode)
                ->whereNull('tDvChkData.isScheduled')
                ->whereBetween('tDVHead.dvdate', [$dateFrom, $dateTo])
                ->orderBy('tDvChkData.uid', 'DESC')
                ->sum('tDvChkData.checkamount');


            $intransitFunds = DVBody::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->where('tDVHead.is_fundtransfer', 1);
            })
                ->join('tDvChkData', function ($join) use ($brcode) {
                    $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                        ->where('tDvChkData.brcode', '=', $brcode);
                })

                ->where('tDvChkData.checkstatus', '=', 2)
                ->where('tDvChkData.accountnumber', '=', $bank->acctnumber)
                ->where('tDVBody.debit', '>', 0)
                ->where('tDVBody.brcode', '=', $brcode)
                ->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo])  // Use date range filter instead of hardcoded 3 days
                ->sum('tDvChkData.checkamount');

            $intransitFundsReceiver = DVBody::join('tDvHead', function ($join) use ($brcode) {
                $join->on('tDvHead.dvnumber', '=', 'tDVBody.dvnumber')
                    ->where('tDvHead.brcode', '=', $brcode)
                    ->where('tDVHead.is_fundtransfer', 1);
            })
                ->join('tDvChkData', function ($join) use ($brcode) {
                    $join->on('tDvChkData.dvnumber', '=', 'tDVBody.dvnumber')
                        ->where('tDvChkData.brcode', '=', $brcode);
                })

                ->where('tDvChkData.checkstatus', '=', 5)
                ->where('tDVBody.acctcode', '=', $bank->acctcode)
                ->where('tDVBody.debit', '>', 0)
                ->where('tDVBody.brcode', '=', $brcode)
                ->whereBetween('tDvHead.dvdate', [$dateFrom, $dateTo])
                ->sum('tDvChkData.checkamount');


            // Get deposits summary with date range filter
            $deposits = Deposits::where('acctcode', trim($bank->acctcode))
                ->where('status', 'Approved')
                ->whereBetween('collectiondate', [$dateFrom, $dateTo])
                ->selectRaw('SUM(CAST(amount AS DECIMAL(15,2))) as total_sum')
                ->first();




            $bankBanalnce =  ($deposits->total_sum  ? (float) $deposits->total_sum : 0) + (float) $bank->BegBal + (float) $intransitFundsReceiver - (float) $dvTotal;

            $array[] = [
                "bankid" => $bank->bankid,
                "Daily" => $deposits->total_sum,
                // "BankBalance" => $deposits->total_sum,
                "AcctCode" => $bank->acctcode,
                'brcode' => $bank->brcode,
                'AcctNum' => $bank->acctnumber,
                'BegBal' => $bank->BegBal,
                'BankName' => $bank->BankName,
                'BranchName' => $branchName,
                'TotalDV' => $dvTotal,
                'TotalReleasedCheck' => $releasedTotal,
                'TotalForReleaseCheck' => $forRealeaseTotal,
                'TotalIntransitFunds' => $intransitFunds,
                'TotalIntransitReceivedFunds' => $intransitFundsReceiver,
                'BankBalance' => $bankBanalnce,
                'AdjustedBalance' => $bankBanalnce - ((float) $releasedTotal),

                // (Bank bal + fund transit - checks released)
            ];
        }
        return $array;
        return $this->resultChecker($array);
    }


    public function imageUpload($request, $deposit)
    {
        try {

            // 1. Handle new uploads
            $docsMeta = json_decode($request->input('docsMeta', '[]'), true);
            $uploadedDocs = $request->file('docs', []);
            $deletedDocs = json_decode($request->removed_files, true);

            foreach ($docsMeta as $index => $meta) {

                $status = $meta['status'] ?? '';
                $fileName = $meta['name'];
                $file = $uploadedDocs[$index] ?? null;

                if ($status == 'new' && $file && $file->isValid()) {

                    $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                    $extension = $file->getClientOriginalExtension();
                    $uniqueName = $originalName . '_' . Str::random(8) . '.' . $extension;

                    $path = $file->storeAs('deposit', $uniqueName, 'public');


                    Files::create([
                        'reference_id' => $deposit->uid,
                        'file_name' => $file->getClientOriginalName(), // original name
                        'file_size' => $file->getSize(),               // in bytes
                        'path' => $path,
                        'document_type' => 'deposit',
                        'uploaded_by' => $request->uploaded_by,
                        'file_type' => $file->getClientMimeType(),
                        // 'deleted_by' => null,

                    ]);
                }
            }

            // // 2. Handle deleted files
            foreach ($deletedDocs as $file) {

                $fileName = $file['name'];
                $path = $file['path'];
                if ($fileName) {
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                    Files::where('file_id', $file['id'])->update([
                        'deleted_by' => $request->uploaded_by
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function approveDeposit(Request $request)
    {
        //
        try {
            DB::connection('tfinance')->beginTransaction();
            $notifType = 1; //deposit approval
            $deposit = Deposits::where('uid', $request->id)->first();

            if (!$deposit) {
                DB::connection('tfinance')->rollBack();
                return response()->json(['message' => 'Deposit not found'], 404);
            }


            $dateToday = Carbon::now();
            $updateData = [
                'status' => 'Approved',
                'approved_by' => $request->approved_by,
                'approved_at' => $dateToday
            ];

            if ($request->filled('amount') && $request->amount != $deposit->amount) {
                $histData = $deposit->only([
                    'brcode',
                    'acctcode',
                    'amount',
                    'collectiondate',
                    'depositdate',
                    'remarks',
                    'status',
                    'created_by',
                    'approved_by',
                    'approved_at',
                    'deposit_id' => $request->id,
                ]);

                $histData['edited_by'] = $request->approved_by;
                $histData['edit_date'] = $dateToday;

                DepositHist::create($histData);

                $updateData['amount'] = $request->amount;
            }
            $deposit->update($updateData);

            $this->notificationService->updateNotificationStatus($notifType, $request->id, $request->approved_by);

            DB::connection('tfinance')->commit();
            return response()->json(["message" => "Deposit Approved Successfully"]);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(["message" => "Transaction Error: " . $e->getMessage()], 500);
        }
    }

    public function getFiles($id)
    {
        $files = Files::where('reference_id', $id)
            ->where('deleted_by', null)
            ->where('document_type', 'deposit')
            ->get();
        return $this->resultChecker($files);
    }
}
