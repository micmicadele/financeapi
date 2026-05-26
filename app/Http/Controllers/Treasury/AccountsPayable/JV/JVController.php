<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Libraries\Finance\TFINGLTrans;
use Illuminate\Support\Facades\Validator;


class JVController extends Controller
{
    // private $dateToday;
    // private $dateHelper;
    // private $jvHelper;
    // private $auth;

    // public function __construct()
    // {
    //     $this->dateToday = date('Y-m-d');
    //     $this->dateHelper = new DateHelperCtrl();
    //     // $this->jvHelper = new DVHelperCtrl();
    //     $this->auth = new UsersController();
    // }

    public function getAllJV()
    {

        $allJvData = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.jvnumber',
                'jvhead.brcode',
                'jvhead.jvdate',
                'jvhead.particulars',
                'jvhead.posted',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation'
            )
            ->get();

        if ($allJvData->isEmpty()) {
            return response()->json([
                'message' => 'No JVs found',
                'data' => []
            ]);
        }
        return response()->json($allJvData);
    }


    public function searchJV($jvNumber, $brcode)
    {
        $jvData = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.jvnumber',
                'jvhead.brcode',
                'jvhead.jvdate',
                'jvhead.particulars',
                'jvhead.posted',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation'
            )
            ->where('jvhead.jvnumber', $jvNumber)
            ->where('jvhead.brcode', $brcode)
            ->first();

        if (!$jvData) {
            return response()->json([
                'message' => 'JV not found',
                'data' => null
            ], 404);
        }

        return response()->json($jvData);
    }

    public function saveJvData(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'brcode' => 'required|string',
            'jvnumber' => 'required|string',
            'jvdate' => 'required|date_format:m/d/Y',
            'particulars' => 'required|string',
            'bookdate' => 'required|date_format:m/d/Y',

            'preparedby' => 'required|string',
            'approvedby' => 'required|string',
            'checkedby' => 'required|string',

            'entryAccounts' => 'required|array|min:1',

            'entryAccounts.*.acctcode' => 'required|string',
            'entryAccounts.*.acctname' => 'required|string',
            'entryAccounts.*.debit' => 'required|numeric',
            'entryAccounts.*.credit' => 'required|numeric',

        ], [

            'brcode.required' => 'Branch code is required.',
            'jvdate.date_format' => 'JV Date must be YYYY/MM/DD format.',

            'particulars.required' => 'Particulars is required.',
            'preparedby.required' => 'Prepared By is required.',
            'approvedby.required' => 'Approved By is required.',
            'checkedby.required' => 'Checked By is required.',
            'entryAccounts.required' => 'Please add at least one account entry.',
            'entryAccounts.min' => 'Please add account entry.',
            'entryAccounts.*.acctcode.required' => 'Account code is required.',
            'entryAccounts.*.acctname.required' => 'Account name is required.',

        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'debug' => [
                    'received_payload' => $request->all(),
                ]
            ], 422);
        }

        $brcode = $request->brcode;

        $branch = LBBranch::where('BrLoc', $brcode)
            ->select('BrCode')
            ->first();

        $brcode = $branch->BrCode ?? $brcode;

        $jvnumber = $request->jvnumber;
        $entryAccounts = $request->entryAccounts;

        $existingJV = JvDvHead::where('jvnumber', $jvnumber)
            ->where('brcode', $brcode)
            ->first();

        if ($existingJV) {
            return response()->json([
                'success' => false,
                'message' => 'JV already exist.'
            ], 409);
        }

        DB::connection('tfinance')->beginTransaction();

        try {

            $jvdvhead = [
                'brcode' => $brcode,
                'jvnumber' => $jvnumber,
                'jvdate' => $request->jvdate,
                'particulars' => $request->particulars,
                'bookdate' => $request->bookdate,

                'dvnumber' => $request->dvnumber,
                'dvamount' => $request->dvamount,
                'rrfnumber' => $request->rrfnumber,
                'dmnumber' => $request->dmnumber,

                'posted' => 0,
                'cancelled' => 0,
                'canceldate' => null,

                'bank' => $request->bank,
                'acctno' => $request->acctno,
                'checkno' => $request->checkno,

                'preparedby' => $request->preparedby,
                'approvedby' => $request->approvedby,
                'checkedby' => $request->checkedby,

                'encoded' => $request->encoded,
                'edited' => $request->edited,

                'dvbrcode' => $request->dvbrcode,
                'transtype' => $request->transtype,
                'canceldv' => $request->canceldv,
                'prevjv' => $request->prevjv,
                'temporaryjv' => $request->temporaryjv,

                'referenceDoc' => $request->referenceDoc,
                'referenceNo' => $request->referenceNo,
                'supplier' => $request->supplier,
            ];
            DB::connection('tfinance')
                ->table('tJvDvHead')
                ->insert($jvdvhead);

            foreach ($entryAccounts as $account) {

                if (
                    ($account['debit'] ?? 0) <= 0 &&
                    ($account['credit'] ?? 0) <= 0
                ) {
                    throw new \Exception(
                        'Debit and Credit cannot both be zero.'
                    );
                }

                DB::connection('tfinance')
                    ->table('tJvDvBody')
                    ->insert([
                        'brcode' => $brcode,
                        'jvnumber' => $jvnumber,

                        'acctcode' => $account['acctcode'],
                        'acctname' => $account['acctname'],

                        'debit' => $account['debit'] ?? 0,
                        'credit' => $account['credit'] ?? 0,

                        'remarks' => $account['remarks'] ?? null,
                    ]);
            }

            DB::connection('tfinance')->commit();

            return response()->json([
                'success' => true,
                'message' => 'JV data saved successfully.',
                'jvnumber' => $jvnumber
            ]);
        } catch (\Exception $e) {

            DB::connection('tfinance')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to save JV data.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    // Detailed entry, save in JvDvAr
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

    public function fetchJvData(Request $request)
    {
        $jvnumber = $request->input('jvnumber');

        $validator = Validator::make([
            'jvnumber' => $jvnumber,
        ], [
            'jvnumber' => 'required|string',
        ], [
            'jvnumber.required' => 'JV Number is required.',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
                'debug' => [
                    'received_payload' => $request->all(),
                ]
            ], 422);
        }

        $jvHead = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin(
                'PIS.dbo.lbBranch as branch',
                'jvhead.brcode',
                '=',
                'branch.BrCode'
            )
            ->where('jvhead.jvnumber', $jvnumber)
            ->select(
                'jvhead.*',
                'branch.BrLoc as branchLocation'
            )
            ->first();

        if (empty($jvHead)) {

            return response()->json([
                'success' => false,
                'message' => "No JV data found for JV Number: {$jvnumber}.",
            ], 404);
        }

        $jvBody = JvDvBody::where('jvnumber', $jvnumber)
            ->get();

        $jvBodyDetail = JvDvBodyDetail::where('jvnumber', $jvnumber)
            ->get();

        return response()->json([
            'head' => $jvHead,
            'body' => $jvBody,
            'bodyDetail' => $jvBodyDetail,
        ]);
    }

    public function fetchJvAccount($jvNumber, $brcode)
    {
        $entryAccounts = JvDvBody::where('jvnumber', $jvNumber)
            ->where('brcode', $brcode)
            ->get();

        return response()->json($entryAccounts);
    }

    public function cancelJV(Request $request)
    {
        $brcode = $request->brcode;
        $jvnumber = $request->jvnumber;

        $cutoffdate = date('Y-m-d');
        $cancelon = now();
        $rem = 'Cancelled';

        $posted = TFINGLTrans::where('brcode', $brcode)
            ->where('cutoffdate', $cutoffdate)
            ->where('posted', 1)
            ->first();

        if ($posted) {
            return response()->json([
                'message' => 'Book entries already posted!'
            ], 422);
        }

        $updated = JvDvHead::where('brcode', $brcode)
            ->where('jvnumber', $jvnumber)
            ->update([
                'cancelled' => 1,
                'posted' => 0,
                'canceldate' => $cancelon,
                'remarks' => $rem,
            ]);

        if (!$updated) {
            return response()->json([
                'message' => 'An unknown error occurred!'
            ], 500);
        }

        return response()->json([
            'message' => "JV#{$jvnumber} has been cancelled!"
        ]);
    }
}
