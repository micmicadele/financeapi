<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\UsersController;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Admin\CertificationBody;
use App\Models\Admin\CertificationHead;
use App\Models\Admin\PurchaseHead;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DVChkVarious;
use App\Models\Finance\DVDetail;
use App\Models\Finance\DVHead;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\DVUtility;
use App\Models\Libraries\Finance\DVUtilitySignatories;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\LBCashAccounts;
use App\Models\Treasury\CashAccounts;
use App\Models\Treasury\PCVHead;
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

    public function saveDVAccountDetails(Request $request)
    {
        $validate = $this->validateForm(
            $request,
            [
                'dvnumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
                'accounts' => 'required|array|min:1',
            ],
            [
                'dvnumber.required' => 'Please indicate DV number.',
                'brcode.required' => 'Please indicate branch code.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'accounts.required' => 'At least one entry is required.',
                'accounts.array' => 'Invalid entries format.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        DB::connection('tfinance')->beginTransaction();
        try {
            //remove old data
            DVDetail::where('brcode', $request->brcode)
                ->where('dvnumber', $request->dvnumber)
                ->delete();

            //new entry
            $arr = [];
            foreach ($request->accounts as $acct) {
                DVDetail::create([
                    'brcode' => $request->brcode,
                    'dvnumber' => $request->dvnumber,
                    'acctcode' => $acct['acctcode'],
                    'acctname' => $acct['acctname'],
                    'taxpayer' => $acct['taxpayer'],
                    'tin' => $acct['tin'] ?? 'xxx',
                    'gross' => $acct['gross'] ?? 0,
                    'dp' => $acct['dp'] ?? 0,
                    'debit' => $acct['debit'] ?? 0,
                    'credit' => $acct['credit'] ?? 0,
                    'details' => $acct['details'] ?? ' ',
                    'atc_code' => $acct['atc_code'] ?? ' ',
                    'projectname' => $acct['projectname'] ?? ' ',
                    'projectid' => $acct['projectid'] ?? 0,
                ]);

                //
                $arr[] = [
                    'acctcode' => $acct['acctcode'],
                    'acctname' => $acct['acctname'],
                    'debit' => $acct['debit'] ?? 0,
                    'credit' => $acct['credit'] ?? 0
                ];
            }

            DB::connection('tfinance')->commit();
            return response()->json($arr, 200);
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

    public function fetchDetails(Request $request)
    {
        //pcv, rrf, cfp
        $validate = $this->validateForm(
            $request,
            [
                'type' => 'required',
                'refnumber' => 'required',
                'empid' => 'required'
            ],
            [
                'type.required' => 'Please indicate type.',
                'refnumber.required' => 'Please indicate reference numbers.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        try {
            //
            switch (strtolower($request->type)) {
                case 'rrf':
                    return $this->fetchRRFDetails($request);
                case 'rpcf':
                    return $this->fetchRPCFDetails($request);
                case 'cfp':
                    return $this->fetchCFPDetails($request);
                default:
                    return response()->json([], 200);
            }
            //
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function fetchRRFDetails($details)
    {
        $referenceNumbers = explode(',', $details->refnumber);

        //remove 0 and trim all rrfnumbers
        $references = array_values(array_filter(array_map(function ($value) {
            return (trim($value)) ? intval(trim($value)) : null;
        }, $referenceNumbers)));

        //check if rrf exists
        $exists = RFVHead::select('rfvnum')
            ->where('brcode', $details->brcode)
            ->where('rrfnum', '>', 0)
            ->where('cancelled', '=', 0)
            ->whereIn('rrfnum', $references)
            ->first();

        if (empty($exists)) {
            return response()->json(['message' => 'No data found, please try again.'], 404);
        }

        $previouslyExtrcted = [];

        $withDV = DVHead::select('rrfnumber', 'dvnumber')
            ->where('brcode', $details->brcode)
            ->where('dvnumber', '!=', $details->dvnumber)
            ->where('cancelled', 0)
            ->where('rrfnumber', '<>', '')
            ->whereNotNull('rrfnumber')
            ->get();

        foreach ($withDV as $item) {
            $dvnum   = intval($item->dvnumber);
            $rrfnos2 = array_map('trim', explode(',', $item->rrfnumber));
            $rrfnos1 = array_map('trim', explode(',', $details->refnumber));

            $matches = []; // store matched RRF numbers for this DV

            foreach ($rrfnos2 as $chkrrfno) {
                foreach ($rrfnos1 as $comprrfno) {
                    if ($chkrrfno == $comprrfno) {
                        $matches[] = $comprrfno;
                    }
                }
            }

            if (!empty($matches)) {
                $previouslyExtrcted[] = "{DV #$dvnum - " . implode(",", $matches) . "}";
            }
        }

        if (count($previouslyExtrcted) > 0) {
            return response()->json(['message' => 'RRF already extracted in ' . implode(" , ", $previouslyExtrcted) . '.'], 409);
        }

        $data = RFVHead::selectRaw("rrfnum,rfvdate,rfvnum,recipient,rfvamount")
            ->where('brcode', $details->brcode)
            ->where('rrfnum', '>', 0)
            ->where('cancelled', 0)
            ->whereIn('rrfnum', $references)
            ->orderBy('rrfnum')
            ->orderBy('rfvnum')
            ->get();

        return response()->json($data, 200);
    }

    private function fetchRPCFDetails($details)
    {
        $referenceNumbers = explode(',', $details->refnumber);

        //remove 0 and trim all rrfnumbers
        $references = array_values(array_filter(array_map(function ($value) {
            return (trim($value)) ? intval(trim($value)) : null;
        }, $referenceNumbers)));


        //check if rrf exists
        $exists = RFVHead::select('rrfnum')
            ->where('brcode', $details->brcode)
            ->where('rrfnum', '>', 0)
            ->where('cancelled', '=', 0)
            ->whereIn('rrfnum', $references)
            ->first();

        // if (empty($exists)) {
        //     return response()->json(['message' => 'No data found, please try again.'], 404);
        // }

        $previouslyExtrcted = [];

        $withDV = DVHead::select('rpcfnumber', 'dvnumber')
            ->where('brcode', $details->brcode)
            ->where('dvnumber', '!=', $details->dvnumber)
            ->where('cancelled', 0)
            ->where('rpcfnumber', '<>', '')
            ->whereNotNull('rpcfnumber')
            ->get();

        foreach ($withDV as $item) {
            $dvnum   = intval($item->dvnumber);
            $rpcfnos2 = array_map('trim', explode(',', $item->rpcfnumber));
            $rpcfnos1 = array_map('trim', explode(',', $details->refnumber));

            $matches = []; // store matched RRF numbers for this DV

            foreach ($rpcfnos2 as $chkrpcfno) {
                foreach ($rpcfnos1 as $comprpcfno) {
                    if ($chkrpcfno == $comprpcfno) {
                        $matches[] = $comprpcfno;
                    }
                }
            }

            if (!empty($matches)) {
                $previouslyExtrcted[] = "{DV #$dvnum - " . implode(",", $matches) . "}";
            }
        }

        if (count($previouslyExtrcted) > 0) {
            return response()->json(['message' => 'RPCF already extracted in ' . implode(" , ", $previouslyExtrcted) . '.'], 409);
        }

        $data = PCVHead::selectRaw("rrfnum,pcvdate,pcvnum,recipient,pcvamount")
            ->where('brcode', $details->brcode)
            ->where('rrfnum', '>', 0)
            ->where('cancelled', 0)
            ->whereIn('rrfnum', $references)
            ->orderBy('rrfnum')
            ->orderBy('pcvnum')
            ->get();

        return response()->json($data, 200);
    }

    private function fetchCFPDetails($details)
    {
        $referenceNumbers = explode(',', $details->refnumber);

        //remove 0 and trim all rrfnumbers
        $references = array_values(array_filter(array_map(function ($value) {
            return (trim($value)) ? intval(trim($value)) : null;
        }, $referenceNumbers)));

        $previouslyExtrcted = [];

        $query = DVHead::select('certno', 'dvnumber')
            ->where('dvnumber', '!=', $details->dvnumber)
            ->where('cancelled', 0)
            ->where('certno', '<>', '');

        if (substr($details->brcode, 0, 1) == 7) {
            $query->whereYear('dvdate', '>', 2022);
        }

        if ($details->brcode == '001') {
            $query->whereIn('brcode', ['011', '400']);
        } else if ($details->brcode == '700') {
            $query->whereIn('brcode', ['700', '705']);
        } else {
            $query->where('brcode', $details->brcode);
        }

        $withDV = $query->whereNotNull('certno')
            ->get();

        foreach ($withDV as $item) {
            $dvnum   = intval($item->dvnumber);
            $certNos2 = array_map('trim', explode(',', $item->certno));
            $certNos1 = array_map('trim', explode(',', $details->refnumber));

            $matches = []; // store matched RRF numbers for this DV

            foreach ($certNos2 as $chkcertno) {
                foreach ($certNos1 as $compcertno) {
                    if ($chkcertno == $compcertno) {
                        $matches[] = $compcertno;
                    }
                }
            }

            if (!empty($matches)) {
                $previouslyExtrcted[] = "{DV #$dvnum - " . implode(",", $matches) . "}";
            }
        }

        if (count($previouslyExtrcted) > 0) {
            return response()->json(['message' => 'CERTIFICATION No. already extracted in ' . implode(" , ", $previouslyExtrcted) . '.'], 409);
        }

        $mainDataQuery = CertificationHead::selectRaw("CertNumber, CertDate, Supplier, TIN")
            ->whereRaw("(CAST(SUBSTRING(CertNumber, 5, 8) AS numeric) IN (" . implode(',', $references) . "))");

        if ($details->brcode == '001') {
            $mainDataQuery->whereIn('brcode', ['011', '400'])
                ->whereRaw('YEAR(CertDate) Between ? and ?', [date('Y') - 1, date('Y')])
                ->whereRaw("LEFT(LTRIM(CertNumber),3) = ? ", ['011', '400']);
        } else if ($details->brcode == '700') {
            $mainDataQuery->whereIn('brcode', ['700', '705'])
                ->whereRaw('YEAR(CertDate) Between ? and ?', [date('Y') - 1, date('Y')])
                ->whereRaw("LEFT(LTRIM(CertNumber),3) = ? ", ['700', '705']);
        } else {
            $mainDataQuery->where('brcode', $details->brcode)
                ->whereRaw("LEFT(LTRIM(CertNumber),3) = ? ", [$details->brcode]);
        }

        $data = $mainDataQuery->orderBy('CertNumber')
            ->get();

        return response()->json($data, 200);
    }

    public function extractDocumentDetails(Request $request)
    {
        //pcv, rrf, cfp
        $validate = $this->validateForm(
            $request,
            [
                'type' => 'required',
                'refnumber' => 'required',
                'empid' => 'required',
                'brcode' => 'required',
            ],
            [
                'type.required' => 'Please indicate type.',
                'refnumber.required' => 'Please indicate reference numbers.',
                'empid.required' => 'You are not authenticated, please re-login.',
                'brcode.required' => 'Please indicate branch code.',
            ]
        );

        if ($validate) {
            return $validate;
        }

        try {
            $companyDetails = LBBranch::select('company')
                ->where('brcode', $request->brcode)
                ->first();

            $request['company'] = $companyDetails->company ?? '';
            //
            switch (strtolower($request->type)) {
                case 'rrf':
                    //done
                    return $this->fetchRRF($request);
                case 'rpcf':
                    //done
                    return $this->fetchRPCF($request);
                case 'cfp':
                    //done
                    return $this->fetchCert($request);
                default:
                    return response()->json([], 200);
            }
            //
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while processing your request.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function fetchRRF(object $details)
    {
        $referenceNumbers = explode(',', $details->refnumber);
        $particulars = "REPLENISHMENT OF REVOLVING FUND #" . implode(", ", $referenceNumbers);

        //remove 0 and trim all rrfnumbers
        $references = array_values(array_filter(array_map(function ($value) {
            return (trim($value)) ? (trim($value)) : null;
        }, $referenceNumbers)));

        //check if rrf exists
        $rfvMain = RFVHead::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
            ->leftJoin('tRfvBody', function ($join) {
                $join->on('tRfvHead.brcode', '=', 'tRfvBody.brcode')
                    ->on('tRfvHead.rfvnum', '=', 'tRfvBody.rfvnum');
            })
            ->where('tRfvHead.brcode', $details->brcode)
            ->where('tRfvHead.cancelled', '=', 0)
            ->where('tRfvHead.jvnum', '=', 0)
            ->whereIn('tRfvHead.rrfnum', $references)
            ->groupBy('acctcode')
            ->get()
            ->toArray();

        $rfvJV = RFVHead::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
            ->leftJoin('tJvBody', function ($join) {
                $join->on('tRfvHead.brcode', '=', 'tJvBody.brcode')
                    ->on('tRfvHead.jvnum', '=', 'tJvBody.jvnum');
            })
            ->where('tRfvHead.brcode', $details->brcode)
            ->where('tRfvHead.cancelled', '=', 0)
            ->where('tRfvHead.jvnum', '>', 0)
            ->whereIn('tRfvHead.rrfnum', $references)
            ->groupBy('acctcode')
            ->get()
            ->toArray();

        $combined = [];

        foreach (array_merge($rfvMain, $rfvJV) as $entry) {
            $acctcode = $entry['acctcode'];
            if (!isset($combined[$acctcode])) {
                $combined[$acctcode] = ['acctcode' => $acctcode, 'debit' => 0, 'credit' => 0];
            }


            $combined[$acctcode]['debit'] += $entry['debit'];
            $combined[$acctcode]['credit'] += $entry['credit'];
        }

        if (count($combined) == 0) {
            return response()->json(['message' => 'No accounting entries found for the provided RRF No.'], 404);
        }

        $result = array_values($combined);

        $vouchersPayable = 0;
        $totalDebit = 0;
        $totalCredit = 0;

        $finalResult = [];

        foreach ($result as &$acc) {
            $accountDetails = CentralCOA::select('acctname')
                ->where('acctcode', '=', $acc['acctcode'])
                ->where('eg_group', '=', $details->company == 'EGMPC' ? 'GARDENS' : $details->company)
                ->first();

            $acc['acctname'] = $accountDetails->acctname ?? 'NOT DEFINED';

            $valid_entry = false;

            if ((float) $acc['debit'] > 0) {
                $totalDebit += (float) $acc['debit'];
                $valid_entry = true;
            }

            //if cash account add to vouchers payable
            if ((float) $acc['credit'] > 0) {

                $isCashAcc = CashAccounts::where('acctcode', $acc['acctcode'])
                    ->first();

                if (empty($isCashAcc)) {
                    //lib
                    $checkLbCashAcc = LBCashAccounts::where('acctcode', $acc['acctcode'])
                        ->first();

                    if (!empty($checkLbCashAcc)) {
                        $vouchersPayable += (float) $acc['credit'];
                    } else {
                        $totalCredit += (float) $acc['credit'];
                        $valid_entry = true;
                    }
                } else {
                    $vouchersPayable += (float) $acc['credit'];
                }
            }

            if ($valid_entry) {
                $finalResult[] = $acc;
            }
        }

        $acctcode = '200 100'; //default

        if ($vouchersPayable > 0) {
            $vouchersPayable = (float) $totalDebit - (float) $totalCredit;
        }

        if ($details->company == "CREMATORY" || $details->company == "KIA" || $details->company == "VENTURES" || $details->company == 'GARDEN PAWS') {
            $acctcode = '200 200';
        }

        $payableEntry = [
            'acctcode' => $acctcode,
            'debit' => 0,
            'credit' => $vouchersPayable,
            'acctname' => 'VOUCHERS PAYABLE',
        ];

        $finalResult[] = $payableEntry;

        $payees = [];

        //check if rrf exists
        $rfvNonJV = RFVHead::selectRaw("recipient, rfvamount")
            ->where('tRfvHead.brcode', $details->brcode)
            ->where('tRfvHead.cancelled', '=', 0)
            ->where('tRfvHead.jvnum', '=', 0)
            ->whereIn('tRfvHead.rrfnum', $references)
            ->get()
            ->toArray();

        $rfvWithJV = RFVHead::selectRaw("recipient, rfvamount")
            ->where('tRfvHead.brcode', $details->brcode)
            ->where('tRfvHead.cancelled', '=', 0)
            ->where('tRfvHead.jvnum', '>', 0)
            ->whereIn('tRfvHead.rrfnum', $references)
            ->get()
            ->toArray();

        foreach (array_merge($rfvNonJV, $rfvWithJV) as $entry) {
            $recipient = trim($entry['recipient']);
            $amount = (float) $entry['rfvamount'];

            if (!in_array($recipient, $payees)) {
                //check if in ttaxpayer

                $details = TaxPayers::select('TIN')
                    ->where('RegName', $recipient)
                    ->first();

                if (empty($details)) {
                    continue;
                }

                $payees[] = [
                    'payee' => $recipient,
                    'tin' => $details->TIN ?? 'xxx',
                    'amount' => $amount,
                ];
            }
        }

        return response()->json([
            'entries' => $finalResult,
            'payees' => $payees,
            'particulars' => $particulars,
        ], 200);
    }

    private function fetchCert(object $details)
    {
        $referenceNumbers = explode(',', $details->refnumber);

        $references = array_values(array_filter(array_map(function ($value) {
            return trim($value);
        }, $referenceNumbers)));

        $certQuery = CertificationHead::select(
            'CertNumber',
            'description',
            'remarks',
            'supplier',
            'tin'
        )
            ->whereIn(
                DB::raw('CAST(SUBSTRING(CertNumber, 5, 8) AS numeric)'),
                $references
            )
            ->whereRaw("LEFT(LTRIM(CertNumber), 3) <> ?", ['tmp']);

        if ($details->brcode == '003') {
            $certQuery->whereIn('brcode', ['003', '400', '001']);
        } elseif ($details->brcode == '700') {
            $certQuery->whereIn('brcode', ['705', '700']);
        } else {
            $certQuery->where('brcode', $details->brcode);
        }

        $certHead = $certQuery->get();


        $particulars = '';

        // Get actual certificate numbers from CertificationHead
        $certNumbers = $certHead->pluck('CertNumber')->toArray();

        // Query CertificationBody using actual CertNumbers
        $poRefQuery = CertificationBody::select('PoNumber')
            ->whereIn('CertNumber', $certNumbers)
            ->where('PoNumber', '!=', '');

        if ($details->brcode == '003') {
            $poRefQuery->whereIn('brcode', ['003', '400', '001']);
        } elseif ($details->brcode == '700') {
            $poRefQuery->whereIn('brcode', ['705', '700']);
        } else {
            $poRefQuery->where('brcode', $details->brcode);
        }

        $certBody = $poRefQuery->distinct()->get();

        $POReferences = [];

        foreach ($certBody as $item) {
            $POReferences[] = $item->PoNumber;
        }

        $particulars = $certHead->map(function ($cert) use ($POReferences) {
            return ($cert->description ?: ($cert->remarks ?? ''))
                . (count($POReferences) > 0
                    ? ' (PO Ref#: ' . implode(',', $POReferences) . ')'
                    : '');
        });

        $poQuery = PurchaseHead::select('Terms')
            ->whereIn('PONumber', $POReferences);

        if ($details->brcode == '003') {
            $poQuery->whereIn('brcode', ['003', '400', '001']);
        } else if ($details->brcode == '700') {
            $poQuery->whereIn('brcode', ['705', '700']);
        } else {
            $poQuery->where('brcode', $details->brcode);
        }

        $termsData = $poQuery->distinct()
            ->get();

        $terms = [];
        foreach ($termsData as $item) {
            if (trim($item->Terms) != '') {
                $terms[] = trim($item->Terms);
            }
        }

        $particulars .= (count($terms) > 0 ? ' (Terms: ' . implode(',', $terms) . ')' : '');

        $joRefQuery = CertificationBody::select('JoNumber')
            ->whereIn('CertNumber', $certNumbers)
            ->whereRaw("LEFT(LTRIM(CertNumber),3) <> ? ", ['tmp'])
            ->where('JoNumber', '!=', '');

        if ($details->brcode == '011') {
            $joRefQuery->whereIn('brcode', ['001']);
        } else if ($details->brcode == '700') {
            $joRefQuery->whereIn('brcode', ['705', '700']);
        } else {
            $joRefQuery->where('brcode', $details->brcode);
        }

        $JoBody = $joRefQuery
            ->distinct()
            ->get();

        $JOReferences = [];

        foreach ($JoBody as $item) {
            $JOReferences[] = $item->JoNumber;
        }

        $particulars .= (count($JOReferences) > 0 ? ' (JO Ref#: ' . implode(',', $JOReferences) . ')' : '');

        $certMain = CertificationAcctEntry::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
            ->whereIn('CertNumber', $certNumbers)
            ->whereRaw("LEFT(LTRIM(CertNumber),3) <> ? ", ['tmp']);

        if ($details->brcode == '011') {
            $certMain->whereIn('brcode', ['011', '400', '001']);
        } else if ($details->brcode == '700') {
            $certMain->whereIn('brcode', ['705', '700']);
        } else {
            $certMain->where('brcode', $details->brcode);
        }

        $certMain = $certMain->groupBy('acctcode')
            ->get()
            ->toArray();

        $combined = [];

        foreach ($certMain as $entry) {
            $acctcode = $entry['acctcode'];
            if (!isset($combined[$acctcode])) {
                $combined[$acctcode] = ['acctcode' => $acctcode, 'debit' => 0, 'credit' => 0];
            }
            $combined[$acctcode]['debit'] += $entry['debit'];
            $combined[$acctcode]['credit'] += $entry['credit'];
        }

        if (count($combined) == 0) {
            return response()->json(['message' => 'No accounting entries found for the provided CERTIFICATION No.'], 404);
        }

        $result = array_values($combined);

        $vouchersPayable = 0;
        $totalDebit = 0;
        $totalCredit = 0;

        $finalResult = [];

        foreach ($result as &$acc) {
            $accountDetails = CentralCOA::select('acctname')
                ->where('acctcode', '=', $acc['acctcode'])
                ->where('eg_group', '=', $details->company == 'EGMPC' ? 'GARDENS' : $details->company)
                ->first();

            $acc['acctname'] = $accountDetails->acctname ?? 'NOT DEFINED';

            if ((float) $acc['debit'] > 0) {
                $totalDebit += (float) $acc['debit'];
                $finalResult[] = $acc;
            }

            //if cash account add to vouchers payable
            if ((float) $acc['credit'] > 0 && ($acc['acctcode'] == '200 100' || $acc['acctcode'] == '200 200' || $acc['acctcode'] == '02111')) {
                $vouchersPayable += (float) $acc['credit'];
            } else if ((float) $acc['credit'] > 0) {

                $cashAccQuery = CashAccounts::where('acctcode', $acc['acctcode']);

                if ($details->brcode == '001') {
                    $cashAccQuery->whereIn('brcode', ['011', '400', '001']);
                } else if ($details->brcode == '700') {
                    $cashAccQuery->whereIn('brcode', ['705', '700']);
                } else {
                    $cashAccQuery->where('brcode', $details->brcode);
                }

                $isCashAcc = $cashAccQuery->first();

                if (empty($isCashAcc)) {
                    //lib
                    $totalCredit += (float) $acc['credit'];
                    $finalResult[] = $acc;
                } else {
                    $vouchersPayable += (float) $acc['credit'];
                }
            }
        }

        $acctcode = '200 100'; //default

        if ($vouchersPayable > 0) {
            $vouchersPayable = (float) $totalDebit - (float) $totalCredit;
        }

        if ($details->Company == "CREMATORY" || $details->Company == "KIA" || $details->Company == "VENTURES" || $details->Company == 'GARDEN PAWS') {
            $acctcode = '200 200';
        }

        $payableEntry = [
            'acctcode' => $acctcode,
            'debit' => 0,
            'credit' => $vouchersPayable,
            'acctname' => 'VOUCHERS PAYABLE',
        ];

        $finalResult[] = $payableEntry;

        return response()->json([
            'entries' => $finalResult,
            'payees' => [
                [
                    'payee' => $certHead->first()?->supplier,
                    'tin' => $certHead->first()?->tin,
                    'amount' => $vouchersPayable,
                ]
            ],
            'particulars' => $particulars,
        ], 200);
    }

    private function fetchRPCF(object $details)
    {
        $referenceNumbers = explode(',', $details->refnumber);

        //remove 0 and trim all rrfnumbers
        $references = array_values(array_filter(array_map(function ($value) {
            return (trim($value)) ? intval(trim($value)) : null;
        }, $referenceNumbers)));

        //check if data exists
        $pcvMain = PCVHead::selectRaw("acctcode, SUM(debit) as debit, SUM(credit) as credit")
            ->leftJoin('tpcvbody', function ($join) {
                $join->on('tpcvhead.brcode', '=', 'tpcvbody.brcode')
                    ->on('tpcvhead.pcvnum', '=', 'tpcvbody.pcvnum');
            })
            ->where('tpcvhead.brcode', $details->brcode)
            ->where('tpcvhead.cancelled', '=', 0)
            ->whereIn('tpcvhead.rrfnum', $references)
            ->groupBy('acctcode')
            ->get()
            ->toArray();

        $combined = [];

        foreach ($pcvMain as $entry) {
            $acctcode = $entry['acctcode'];
            if (!isset($combined[$acctcode])) {
                $combined[$acctcode] = ['acctcode' => $acctcode, 'debit' => 0, 'credit' => 0];
            }
            $combined[$acctcode]['debit'] += $entry['debit'];
            $combined[$acctcode]['credit'] += $entry['credit'];
        }

        if (count($combined) == 0) {
            return response()->json(['message' => 'No accounting entries found for the provided RPCF No.'], 404);
        }

        $result = array_values($combined);

        $vouchersPayable = 0;
        $totalDebit = 0;
        $totalCredit = 0;

        $finalResult = [];

        foreach ($result as &$acc) {
            $accountDetails = CentralCOA::select('acctname')
                ->where('acctcode', '=', $acc['acctcode'])
                ->where('eg_group', '=', $details->company == 'EGMPC' ? 'GARDENS' : $details->company)
                ->first();

            $acc['acctname'] = $accountDetails->acctname ?? 'NOT DEFINED';

            if ((float) $acc['debit'] > 0) {
                $totalDebit += (float) $acc['debit'];
                $finalResult[] = $acc;
            }

            //if cash account add to vouchers payable
            if ((float) $acc['credit'] > 0) {

                $isCashAcc = CashAccounts::where('acctcode', $acc['acctcode'])
                    ->first();

                if (empty($isCashAcc)) {
                    //lib
                    $checkLbCashAcc = LBCashAccounts::where('acctcode', $acc['acctcode'])
                        ->first();

                    if (!empty($checkLbCashAcc)) {
                        $vouchersPayable += (float) $acc['credit'];
                    } else {
                        $totalCredit += (float) $acc['credit'];
                        $finalResult[] = $acc;
                    }
                } else {
                    $vouchersPayable += (float) $acc['credit'];
                }
            }
        }

        $acctcode = '200 100'; //default

        if ($vouchersPayable > 0) {
            $vouchersPayable = (float) $totalDebit - (float) $totalCredit;
        }

        if ($details->Company == "CREMATORY" || $details->Company == "KIA" || $details->Company == "VENTURES" || $details->Company == 'GARDEN PAWS') {
            $acctcode = '200 200';
        }

        $payableEntry = [
            'acctcode' => $acctcode,
            'debit' => 0,
            'credit' => $vouchersPayable,
            'acctname' => 'VOUCHERS PAYABLE',
        ];

        $finalResult[] = $payableEntry;

        return response()->json([
            'entries' => $finalResult,
            'payees' => [],
            'particulars' => '',
        ], 200);
    }

    public function advancesFromEntries()
    {
        return (array) [
            'CREMATORY' => (array) [
                '001' => (array) ['acctcode' => '200 600', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 600-01', 'acctname' => 'ADVANCES FROM EGMPC MAIN'],
                '002' => (array) ['acctcode' => '200 600-02', 'acctname' => 'ADVANCES FROM BINAN'],
                '003' => (array) ['acctcode' => '200 600-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 600-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 600-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 600-06', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 600-07', 'acctname' => "ADVANCES FROM BLOSSOMVILLE REALTY DEV'T CORP."],
                '018' => (array) ['acctcode' => '200 600-08', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 600-09', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 600-10', 'acctname' => 'ADVANCES FROM EGMPC CABUYAO'],
                '006' => (array) ['acctcode' => '200 600-12', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 600-13', 'acctname' => 'ADVANCES FROM ECC-BINAN'],
                '008' => (array) ['acctcode' => '200 600-14', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
                '901' => (array) ['acctcode' => '200 600-15', 'acctname' => 'ADVANCES FROM ECC BALAGTAS'],
                '021' => (array) ['acctcode' => '200 600-16', 'acctname' => 'ADVANCES FROM EGMPC CDO'],
                '902' => (array) ['acctcode' => '200 600-18', 'acctname' => 'ADVANCES FROM ECC-NAGA'],
                '904' => (array) ['acctcode' => '200 600-19', 'acctname' => 'ADVANCES FROM ECC-CDO'],
                '905' => (array) ['acctcode' => '200 600-20', 'acctname' => 'ADVANCES FROM ECC-LIPA'],
                '700' => (array) ['acctcode' => '200 700-01', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CDO'],
                '702' => (array) ['acctcode' => '200 700-02', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-NAGA'],
                '703' => (array) ['acctcode' => '200 700-03', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CABUYAO'],
                '907' => (array) ['acctcode' => '200 700-05', 'acctname' => 'ADVANCES FROM ECC-STA ROSA'],
                '500' => (array) ['acctcode' => '200 700-06', 'acctname' => 'ADVANCES FROM PRIME LEGACY'],
                '701' => (array) ['acctcode' => '200 700-08', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-BATANGAS'],
                '704' => (array) ['acctcode' => '200 700-09', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CABANATUAN'],
                '906' => (array) ['acctcode' => '200 700-10', 'acctname' => 'ADVANCES FROM ECC-CABANATUAN'],
                '706' => (array) ['acctcode' => '200 700-11', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-DIVISORIA'],
            ],
            'GARDEN PAWS' => (array)  [
                '001' => (array) ['acctcode' => '200 600', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 600-01', 'acctname' => 'ADVANCES FROM EGMPC MAIN'],
                '002' => (array) ['acctcode' => '200 600-02', 'acctname' => 'ADVANCES FROM BIÑAN'],
                '003' => (array) ['acctcode' => '200 600-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 600-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 600-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 600-06', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 600-07', 'acctname' => "ADVANCES FROM BLOSSOMVILLE REALTY DEV'T CORP."],
                '018' => (array) ['acctcode' => '200 600-08', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 600-09', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 600-10', 'acctname' => 'ADVANCES FROM EGMPC CABUYAO'],
                '006' => (array) ['acctcode' => '200 600-12', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 600-13', 'acctname' => 'ADVANCES FROM ECC- BINAN'],
                '008' => (array) ['acctcode' => '200 600-14', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
                '901' => (array) ['acctcode' => '200 600-15', 'acctname' => 'ADVANCES FROM ECC BALAGTAS'],
                '021' => (array) ['acctcode' => '200 600-16', 'acctname' => 'ADVANCES FROM EGMPC CDO'],
                '200' => (array) ['acctcode' => '200 600-18', 'acctname' => 'ADVANCES FROM BATANGAS VENTURES PROPERTIES AND MANAGEMENT CORP.'],
                '902' => (array) ['acctcode' => '200 600-19', 'acctname' => 'ADVANCES FROM ECC-NAGA'],
                '904' => (array) ['acctcode' => '200 600-20', 'acctname' => 'ADVANCES FROM ECC-CDO'],
                '905' => (array) ['acctcode' => '200 600-21', 'acctname' => 'ADVANCES FROM ECC-LIPA'],
                '907' => (array) ['acctcode' => '200 600-23', 'acctname' => 'ADVANCES FROM ECC-STA ROSA'],
                '906' => (array) ['acctcode' => '200 600-24', 'acctname' => 'ADVANCES FROM ECC-CABANATUAN'],
                '500' => (array) ['acctcode' => '200 600-25', 'acctname' => 'ADVANCES FROM PRIME LEGACY'],
                '700' => (array) ['acctcode' => '200 600-26', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CDO'],
                '702' => (array) ['acctcode' => '200 600-27', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-NAGA'],
                '703' => (array) ['acctcode' => '200 600-28', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CABUYAO'],
                '701' => (array) ['acctcode' => '200 600-29', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-BATANGAS'],
                '704' => (array) ['acctcode' => '200 600-30', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-CABANATUAN'],
                '706' => (array) ['acctcode' => '200 600-31', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-DIVISORIA'],
                '023' => (array) ['acctcode' => '200 600-32', 'acctname' => 'ADVANCES FROM ETERNAL PARK GROUP-LIPA'],
                '600' => (array) ['acctcode' => '200 600-33', 'acctname' => 'ADVANCES FROM GARDEN PAWS CORPORATION - STA ROSA'],
                '000' => (array) ['acctcode' => '200 600-34', 'acctname' => 'ADVANCES FROM EGMPC OPOL'],
                '022' => (array) ['acctcode' => '200 600-35', 'acctname' => 'ADVANCES FROM EGMPC - PACOL NAGA CITY'],
                '601' => (array) ['acctcode' => '200 600-36', 'acctname' => 'ADVANCES FROM GARDEN PAWS CORPORATION - BAESA'],
                '604' => (array) ['acctcode' => '200 600-37', 'acctname' => 'ADVANCES FROM GARDEN PAWS-CONCEPCION'],
                '707' => (array) ['acctcode' => '200 600-39', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP.-BINAN'],
                '603' => (array) ['acctcode' => '202 600-38', 'acctname' => 'ADVANCES FROM GARDEN PAWS-BIÑAN'],
                '606' => (array) ['acctcode' => '202 600-39', 'acctname' => 'ADVANCES FROM GARDEN PAWS-CABANATUAN'],
            ],
            'EGMPC' => (array) [
                '001' => (array) ['acctcode' => '200 1000', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 1000-01', 'acctname' => 'ADVANCES FROM EGMPC BAESA'],
                '002' => (array) ['acctcode' => '200 1000-02', 'acctname' => 'ADVANCES FROM BINAN'],
                '003' => (array) ['acctcode' => '200 1000-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 1000-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 1000-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '006' => (array) ['acctcode' => '200 1000-06', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 1000-07', 'acctname' => 'ADVANCES FROM ECC- BINAN'],
                '008' => (array) ['acctcode' => '200 1000-08', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 1000-09', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 1000-10', 'acctname' => "ADVANCES FROM BLOSSOMVILLE REALTY DEV'T CORP."],
                '018' => (array) ['acctcode' => '200 1000-11', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 1000-12', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 1000-13', 'acctname' => 'ADVANCES FROM CABUYAO VENTURES'],
                '021' => (array) ['acctcode' => '200 1000-14', 'acctname' => 'ADVANCES FROM EGMPC-CDO INC.'],
                '901' => (array) ['acctcode' => '200 1000-15', 'acctname' => 'ADVANCES FROM ECC-BATANGAS'],
                '902' => (array) ['acctcode' => '200 1000-16', 'acctname' => 'ADVANCES FROM ECC-NAGA'],
                '905' => (array) ['acctcode' => '200 1000-17', 'acctname' => 'ADVANCES FROM ECC LIPA'],
                '907' => (array) ['acctcode' => '200 1000-18', 'acctname' => 'ADVANCES FROM ECC STA ROSA'],
                '000' => (array) ['acctcode' => '200 1000-20', 'acctname' => 'ADVANCES FROM EGMPC OPOL'],
                '023' => (array) ['acctcode' => '200 1000-21', 'acctname' => 'ADVANCES FROM ETERNAL PARK GROUP-LIPA'],
                '600' => (array) ['acctcode' => '200 1000-24', 'acctname' => 'ADVANCES FROM GARDEN PAWS CORP-STA ROSA'],
                '601' => (array) ['acctcode' => '200 1000-25', 'acctname' => 'ADVANCES FROM GARDEN PAWS CORP-BAESA'],
                '606' => (array) ['acctcode' => '200 1000-27', 'acctname' => 'ADVANCES FROM GARDEN PAWS CORP-CABANATUAN'],
                '024' => (array) ['acctcode' => '200 1000-28', 'acctname' => 'ADVANCES FROM ETERNAL PARK GROUP-TINGGA ITAAS'],
                '706' => (array) ['acctcode' => '200 1100-55', 'acctname' => 'ADVANCES FROM ECMC DIVISORIA'],
            ],
            'KIA' => (array) [
                '001' => (array) ['acctcode' => '200 600', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 600-01', 'acctname' => 'ADVANCES FROM EGMPC MAIN'],
                '002' => (array) ['acctcode' => '200 600-02', 'acctname' => 'ADVANCES FROM BIÑAN'],
                '003' => (array) ['acctcode' => '200 600-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 600-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 600-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 600-06', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 600-07', 'acctname' => 'ADVANCES FROM BLOSSOMVILLE REALTY DEV'],
                '018' => (array) ['acctcode' => '200 600-08', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 600-09', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 600-10', 'acctname' => 'ADVANCES FROM EGMPC CABUYAO'],
                '006' => (array) ['acctcode' => '200 600-12', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 600-13', 'acctname' => 'ADVANCES FROM ECC- BINAN'],
                '008' => (array) ['acctcode' => '200 600-14', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
                '021' => (array) ['acctcode' => '200 600-16', 'acctname' => 'ADVANCES FROM EGMPC CDO'],
                '902' => (array) ['acctcode' => '200 600-18', 'acctname' => 'ADVANCES FROM ECC-NAGA'],
                '700' => (array) ['acctcode' => '200 700', 'acctname' => 'ADVANCES FROM ECMC - CDO'],
                '702' => (array) ['acctcode' => '200 700-01', 'acctname' => 'ADVANCES FROM ECMC - NAGA'],
                '703' => (array) ['acctcode' => '200 700-02', 'acctname' => 'ADVANCES FROM ECMC - CABUYAO'],
                '905' => (array) ['acctcode' => '201 700-03', 'acctname' => 'ADVANCES FROM ECC-LIPA'],
                '704' => (array) ['acctcode' => '201 700-06', 'acctname' => 'ADVANCES FROM ECMC-CABANATUAN'],
            ],
            'MORTUARY' => (array) [
                '001' => (array) ['acctcode' => '200 600', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 600-01', 'acctname' => 'ADVANCES FROM EGMPC BAESA'],
                '002' => (array) ['acctcode' => '200 600-02', 'acctname' => 'ADVANCES FROM BINAN'],
                '003' => (array) ['acctcode' => '200 600-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 600-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 600-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '006' => (array) ['acctcode' => '200 600-06', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 600-07', 'acctname' => 'ADVANCES FROM ECC- BINAN'],
                '008' => (array) ['acctcode' => '200 600-08', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 600-09', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 600-10', 'acctname' => 'ADVANCES FROM BLOSSOMVILLE REALTY DEV'],
                '018' => (array) ['acctcode' => '200 600-11', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 600-12', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 600-13', 'acctname' => 'ADVANCES FROM EGMPC CABUYAO'],
                '021' => (array) ['acctcode' => '200 600-14', 'acctname' => 'ADVANCES FROM EGMP CDO INC.'],
                '702' => (array) ['acctcode' => '200 600-15', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY - NAGA CITY'],
                '700' => (array) ['acctcode' => '200 600-16', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP. - CDO'],
                '703' => (array) ['acctcode' => '200 600-17', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP. - CABUYAO'],
                '701' => (array) ['acctcode' => '200 600-18', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP. - BATANGAS'],
                '902' => (array) ['acctcode' => '200 600-19', 'acctname' => 'ADVANCES FROM ECC NAGA'],
                '704' => (array) ['acctcode' => '200 600-20', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP - CABANATUAN'],
                '706' => (array) ['acctcode' => '200 600-21', 'acctname' => 'ADVANCES FROM ETERNAL CHAPEL AND MORTUARY CORP. - DIVISORIA'],
                '901' => (array) ['acctcode' => '200 600-22', 'acctname' => 'ADVANCES FROM ECC BALAGTAS'],
                '904' => (array) ['acctcode' => '200 600-23', 'acctname' => 'ADVANCES FROM ECC CDO'],
                '500' => (array) ['acctcode' => '200 600-25', 'acctname' => 'ADVANCES FROM PRIME LEGACY'],
                '000' => (array) ['acctcode' => '200 600-26', 'acctname' => 'ADVANCES FROM EGMPC OPOL'],
                '022' =>  (array) ['acctcode' => '200 600-27', 'acctname' => 'ADVANCES FROM EGMPC PACOL'],

            ],
            'VENTURES' => (array) [
                '001' => (array) ['acctcode' => '200 600', 'acctname' => 'ADVANCES FROM HO/BRANCHES'],
                '011' => (array) ['acctcode' => '200 600-01', 'acctname' => 'ADVANCES FROM EGMPC MAIN'],
                '002' => (array) ['acctcode' => '200 600-02', 'acctname' => 'ADVANCES FROM BINAN'],
                '003' => (array) ['acctcode' => '200 600-03', 'acctname' => 'ADVANCES FROM LIPA CITY EGMPC'],
                '004' => (array) ['acctcode' => '200 600-04', 'acctname' => 'ADVANCES FROM BATANGAS'],
                '005' => (array) ['acctcode' => '200 600-05', 'acctname' => 'ADVANCES FROM EGMPC DAGUPAN'],
                '009' => (array) ['acctcode' => '200 600-06', 'acctname' => 'ADVANCES FROM PENAFRANCIA'],
                '010' => (array) ['acctcode' => '200 600-07', 'acctname' => 'ADVANCES FROM BLOSSOMVILLE REALTY DEVT CORP.'],
                '018' => (array) ['acctcode' => '200 600-08', 'acctname' => 'ADVANCES FROM EGMPC STA ROSA'],
                '019' => (array) ['acctcode' => '200 600-09', 'acctname' => 'ADVANCES FROM EGMPC CONCEPCION'],
                '020' => (array) ['acctcode' => '200 600-10', 'acctname' => 'ADVANCES FROM EGMPC CABUYAO'],
                '021' => (array) ['acctcode' => '200 600-11', 'acctname' => 'ADVANCES FROM EGMPC-CDO'],
                '006' => (array) ['acctcode' => '200 600-12', 'acctname' => 'ADVANCES FROM ECC-BAESA'],
                '007' => (array) ['acctcode' => '200 600-13', 'acctname' => 'ADVANCES FROM ECC- BINAN'],
                '008' => (array) ['acctcode' => '200 600-14', 'acctname' => 'ADVANCES FROM ECC DAGUPAN'],
            ],
        ];
    }
}
