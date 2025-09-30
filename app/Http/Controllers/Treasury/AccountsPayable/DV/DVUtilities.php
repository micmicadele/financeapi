<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Admin\CertificationBody;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\DVUtility;
use App\Models\Libraries\Finance\DVUtilitySignatories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVUtilities extends Controller
{
    //
    private $dateToday;
    private $dateHelper;
    private $dvHelper;
    private $auth;

    public function __construct()
    {
        $this->dateToday = date('Y-m-d');
        $this->dateHelper = new DateHelperCtrl();
        $this->dvHelper = new DVHelperCtrl();
        $this->auth = new UsersController();
    }

    private $proFormaRules = [
        'brcode' => 'required',
        'empid' => 'required',
        'datefrom' => 'required',
        'dateto' => 'required',
    ];

    private $proFormaMessages = [
        'empid.required' => 'You are not authenticated, please re-login.',
        'brcode.required' => 'Branch Code is required.',
        'datefrom.required' => 'Please provide complete details.',
        'dateto.required' => 'Please provide complete details.',
    ];

    private $dvDetailsRules = [
        'brcode' => 'required',
        'empid' => 'required',
        'payee' => 'required',
        'tin' => 'required',
        'particulars' => 'required',
        'date1' => 'required',
        'date2' => 'required',
        'entries' => 'required|array|min:1',
        'entries.*.acctcode' => 'required',
    ];

    private $dvDetailsMessages = [
        'empid.required' => 'You are not authenticated, please re-login.',
        'brcode.required' => 'Branch Code is required.',
        'payee.required' => 'Please provide complete details.',
        'tin.required' => 'Please provide complete details.',
        'particulars.required' => 'Please provide complete details.',
        'entries.required' => 'At least one entry is required.',
        'entries.array' => 'Invalid entries format.',
        'entries.min' => 'At least one entry is required.',
        'entries.*.acctcode.required' => 'Account code is required for each entry.',
    ];

    private function validateForm($request, $rules, $messages)
    {
        $validation = Validator::make($request->all(), $rules, $messages);

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 400);
        }
    }

    public function getSuppliers(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        try {
            // Fetch pro-forma entries based on the provided criteria
            //check
            $suppliers = DVUtility::selectRaw("CONCAT(supplier, ' [', tin , ']') as supplier, tin")
                ->where('paybrcode', $request->brcode)
                ->where('uname', $request->type)
                ->orderBy('supplier')
                ->orderBy('tin')
                ->distinct()
                ->get();


            return response()->json($suppliers, 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getVar(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        try {


            $supplierDetails = explode(' [', $request->supplier);
            $supplierName = trim($supplierDetails[0]);
            $supplierTIN = isset($supplierDetails[1]) ? rtrim($supplierDetails[1], ']') : '';

            // Fetch pro-forma entries based on the provided criteria
            //check
            $var = DVUtility::select('remarks')
                ->where('paybrcode', $request->brcode)
                ->where('supplier', $supplierName)
                ->where('tin', $supplierTIN)
                ->orderBy('remarks')
                ->distinct()
                ->get();

            return response()->json($var, 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getProFormaEntries(Request $request)
    {
        $validate = $this->validateForm($request, $this->proFormaRules, $this->proFormaMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->datefrom) > strtotime($request->dateto)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        try {
            // Fetch pro-forma entries based on the provided criteria
            //check

            $supplierDetails = explode(' [', $request->supplier);
            $supplierName = trim($supplierDetails[0]);
            $supplierTIN = isset($supplierDetails[1]) ? rtrim($supplierDetails[1], ']') : '';


            $entries = DVUtility::select('*')
                ->where('paybrcode', $request->brcode)
                ->where('uname', $request->type)
                ->where('supplier', $supplierName)
                ->where('tin', $supplierTIN)
                ->where('remarks', $request->var)
                ->orderBy('ordinal')
                ->get();

            if (count($entries) == 0) {
                return response()->json([
                    'message' => 'No pro-forma entries found for the given criteria.'
                ], 404);
            }

            //check if duplicate
            $is_existing = $this->checkIfDuplicate($request);

            if ($is_existing) {
                return response()->json([
                    'message' => 'Duplicate entry found for the given criteria within the specified date range.'
                ], 409);
            }

            $signatories = DVUtilitySignatories::select('prep as preparedby', 'chk as checkedby', 'recapp as recommendapp', 'app as approvedby')
                ->where('brcode', $request->brcode)
                ->first();

            $formData = (object) [
                'payee' => $supplierName,
                'tin' => $supplierTIN,
                'particulars' => 'FOR THE PERIOD ' . date('d-F Y', strtotime($request->datefrom)) . ' TO ' . date('d-F Y', strtotime($request->dateto)) . ' [ ' . $request->var . ' ]',
            ];

            return response()->json(['entries' => $entries, 'formData' => $formData, 'signatories' => $signatories ?? (object) ['preparedby' => '', 'checkedby' => '', 'recommendapp' => '', 'approvedby' => '']], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getInfoFromCertificate(Request $request)
    {
        $validate = $this->validateForm(
            $request,
            [
                'empid' => 'required',
                'brcode' => 'required',
                'certno' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
                'brcode.required' => 'Please indicate branch code.',
                'certno.required' => 'Please indicate certificate number.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        // format cert no if not correct format
        if (!str_contains($request->certno, '-')) {
            $request['certno'] = $request->brcode . '-' . str_pad($request->certno, 8, '0', STR_PAD_LEFT);
        }

        try {
            // check if cert number exist
            $checkDV = DVHead::select('dvnumber', 'certno')
                ->where('brcode', $request->brcode)
                ->whereNotNull('certno')
                ->where('certno', '<>', '')
                ->get();

            $arrcert = explode("-", $request->certno);
            $certnum = intval($arrcert[1]);

            foreach ($checkDV as $dv) {
                $certNumbers = explode(',', $dv->certno);
                $certNumbers = array_map('trim', $certNumbers);

                if (in_array($certnum, $certNumbers)) {
                    return response()->json([
                        'message' => 'Certificate number already used in DV No. ' . $dv->dvnumber . '.'
                    ], 400);
                }
            }

            $certAmount = CertificationBody::selectRaw("SUM(TotalAmount) as totalamount")
                ->where('CertNumber', $request->certno)
                ->where('BrCode', $request->brcode)
                ->first();

            return response()->json([
                'certamount' => round($certAmount->totalamount, 2) ?? 0
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function saveDVDetails(Request $request)
    {
        $validate = $this->validateForm($request, $this->dvDetailsRules, $this->dvDetailsMessages);

        if ($validate) {
            return $validate;
        }

        if (strtotime($request->date1) > strtotime($request->date2)) {
            return response()->json([
                'message' => 'Invalid date range.'
            ], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            //fetch dv number
            $checkDVNum = DVHead::where('brcode', $request->brcode)
                ->max('dvnumber');

            $dvNumber = str_pad(intval($checkDVNum) + 1, 8, '0', STR_PAD_LEFT);
            if (!$checkDVNum) {
                $dvNumber = str_pad(1, 8, '0', STR_PAD_LEFT);
            }

            //check certification account entry
            $certEntry = CertificationAcctEntry::select('acctcode', 'acctname')
                ->where('brcode', $request->brcode)
                ->where('certnumber', $request->certno)
                ->first();

            $request['dvnumber'] = $dvNumber;
            $request['dvdate'] = $this->dateToday;
            $request['terms'] = ' ';

            DVHead::create($request->except('entries'));

            foreach ($request->entries as $entry) {
                DVBody::create([
                    'brcode' => $request->brcode,
                    'dvnumber' => $dvNumber,
                    'acctcode' => $entry['acctcode'],
                    'acctname' => $entry['acctname'],
                    'debit' => $entry['debit'] ?? 0,
                    'credit' => $entry['credit'] ?? 0,
                ]);

                DVBodyDetail::create([
                    'brcode' => $request->brcode,
                    'dvnumber' => $dvNumber,
                    'taxpayer' => $request->payee,
                    'tin' => $request->tin,
                    'gross' => $request->gross ?? 0,
                    'acctcode' => $entry['acctcode'],
                    'acctname' => $entry['acctname'],
                    'debit' => $entry['debit'] ?? 0,
                    'credit' => $entry['credit'] ?? 0,
                    'amtpaid' => 0,
                    'checknumber' => '',
                    'details' => 'SERVICES'
                ]);

                if (empty($certEntry)) {
                    //create cert entry if not exist
                    CertificationAcctEntry::create([
                        'BrCode' => $request->brcode,
                        'CertNumber' => $request->certno,
                        'AcctCode' => $entry['acctcode'],
                        'AcctName' => $entry['acctname'],
                        'Debit' => $entry['debit'] ?? 0,
                        'Credit' => $entry['credit'] ?? 0,
                        'taxpayer' => $request->payee,
                        'tin' => $request->tin,
                        'gross' => $request->gross ?? 0,
                        'details' => 'SERVICES',
                    ]);
                }
            }

            DB::connection('tfinance')->commit();
            return response()->json([
                'message' => 'DV details saved successfully.',
                'dvnumber' => $dvNumber
            ], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function saveVariousPayee(Request $request)
    {
        $validate = $this->validateForm(
            $request,
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
                'payees' => 'required|array|min:1',
            ],
            [
                'dvnumber.required' => 'Please indicate DV number.',
                'brcode.required' => 'Please indicate branch code.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'payees.required' => 'At least one entry is required.',
                'payees.array' => 'Invalid entries format.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        DB::connection('tfinance')->beginTransaction();
        try {
            //remove old data
            DVChkVarious::where('brcode', $request->brcode)
                ->where('dvnumber', $request->dvnumber)
                ->delete();

            //new entry
            foreach ($request->payees as $payee) {
                DVChkVarious::create([
                    'brcode' => $request->brcode,
                    'dvnumber' => $request->dvnumber,
                    'payee' => $payee['payee'],
                    'amount' => $payee['amount'] ?? 0,
                    'tin' => $payee['tin'] ?? 'xxx',
                ]);
            }

            DB::connection('tfinance')->commit();
            return response()->json([
                'message' => 'Various payees saved successfully.'
            ], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function checkIfDuplicate($request)
    {
        $is_existing = false;

        $head = DVHead::select('dvnumber')
            ->where('payee', $request->payee)
            ->where('tin', $request->tin)
            ->whereNotNull('date1')
            ->whereNotNull('date2')
            ->whereRaw('(? BETWEEN date1 AND date2 OR ? BETWEEN date1 AND date2)', [
                date('Y-m-d', strtotime($request->datefrom)),
                date('Y-m-d', strtotime($request->dateto))
            ])
            ->first();

        if (!empty($head)) {
            $is_existing = true;
        }

        return $is_existing;
    }

    public function fetchFormData(Request $request)
    {
        $validate = $this->validateForm($request, ['brcode' => 'required'], ['brcode.required' => 'Please indicate branch.']);

        if ($validate) {
            return $validate;
        }

        //fetch data
        $data = DVHead::select(
            'checkedby',
            'auditedby',
            'recommendapp',
            'approvedby',
        )
            ->where('brcode', $request->brcode)
            ->orderBy('dvnumber', 'desc')
            ->first();

        return response()->json($data ? $data : (object) [
            'checkedby' => '',
            'auditedby' => '',
            'recommendapp' => '',
            'approvedby' => '',
        ], 200);
    }
}
