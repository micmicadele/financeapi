<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvHead;
use App\Models\Finance\JvDvBody;
use App\Models\Finance\JvDvBodyDetail;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;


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
        $request->validate([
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
        ]);

        $brcode = $request->brcode;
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

            JvDvHead::create($jvdvhead);

            foreach ($entryAccounts as $account) {

                if (
                    ($account['debit'] ?? 0) <= 0 &&
                    ($account['credit'] ?? 0) <= 0
                ) {
                    throw new \Exception(
                        'Debit and Credit cannot both be zero.'
                    );
                }

                $hasDetailedEntryFields =
                    !empty($account['gross']) ||
                    !empty($account['tin']) ||
                    !empty($account['taxpayer']) ||
                    !empty($account['details']) ||
                    !empty($account['atc_code']);

                $entryData = [
                    'brcode' => $brcode,
                    'jvnumber' => $jvnumber,

                    'acctcode' => $account['acctcode'],
                    'acctname' => $account['acctname'],

                    'debit' => $account['debit'] ?? 0,
                    'credit' => $account['credit'] ?? 0,

                    'remarks' => $account['remarks'] ?? null,
                ];

                if ($hasDetailedEntryFields) {

                    $detailData = array_merge($entryData, [
                        'gross' => $account['gross'] ?? 0,
                        'tin' => $account['tin'] ?? null,
                        'taxpayer' => $account['taxpayer'] ?? null,
                        'details' => $account['details'] ?? null,
                        'atc_code' => $account['atc_code'] ?? null,
                    ]);

                    JvDvBodyDetail::create($detailData);
                } else {

                    JvDvBody::create($entryData);
                }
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
}
