<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CHAPELSORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CREMORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\EGORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\PAWORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\VENTURESORCtrl;
use App\Models\Finance\Gardens\HoOrDetails;
use App\Models\Finance\Gardens\HoOrMaster;
use App\Models\Finance\Gardens\HoOrNumber;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ORController extends Controller
{
    private $rules = [
        'brCode' => 'required|string|max:10',
        'orNumber' => 'required|integer|min:1|max:9999999',
        'orDate' => 'required|date_format:Y-m-d H:i',
        'payee' => 'required|string|max:255',
        'amount' => 'required|numeric|min:0',
        // Add other validation rules as needed
    ];

    private $messages = [
        'brCode.required' => 'Branch code is required.',
        'orNumber.required' => 'OR number is required.',
        'orDate.required' => 'OR date is required.',
        'payee.required' => 'Payee name is required.',
        'amount.required' => 'Amount is required.',
        // Add other custom messages as needed
    ];

    protected $libraries;
    protected $egOR;
    private $orHelper;
    private $today;
    protected $pawOR;
    protected $cremOR;
    protected $chapelsOR;
    protected $venturesOR;

    public function __construct()
    {
        $this->orHelper = new ORHelperCtrl();
        $this->today = date("Y-m-d H:i");
        $this->libraries = new LibrariesCtrl();
        $this->egOR = new EGORCtrl();
        $this->pawOR = new PAWORCtrl();
        $this->cremOR = new CREMORCtrl();
        $this->chapelsOR = new CHAPELSORCtrl();
        $this->venturesOR = new VENTURESORCtrl();
    }

    public function getOR(Request $request)
    {
        $brCode = $request?->BrCode ? $request->BrCode : null;
        $datePeriods = $request?->DatePeriods ? $request->DatePeriods : null;

        $query = HoOrMaster::select('tOrMast.*', 'lbBranch.BrLoc')
            ->leftJoin('PIS.dbo.lbBranch', 'tOrMast.BrCode', '=', 'lbBranch.BrCode')
            ->where('Extracted', 0)
            ->where('Cancelled', 0);

        if ($brCode) {
            $query->where('tOrMast.BrCode', $brCode);
        }

        if ($datePeriods) {
            $query->whereBetween('OrDate', [$datePeriods['start'], $datePeriods['end']]);
        }

        $data = $query->orderBy('OrDate', 'desc')
            ->get();

        return response()->json($data);
    }

    public function saveOrDetails(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $checkOrNumber = $this->checkORSeries($request->OrNumber, $request->brCode);

        if ($checkOrNumber) {
            return response()->json(['message' => 'OR number already exists for this branch.'], 400);
        }

        //check if entries are equal
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($request->Accounts as $detail) {
            $totalDebit += $detail['debit'] ?? 0;
            $totalCredit += $detail['credit'] ?? 0;
        }

        if (round($totalDebit, 2) != round($totalCredit, 2)) {
            return response()->json(['message' => 'Total debit and credit amounts must be equal.'], 400);
        }

        DB::connection('tfinance')->beginTransaction();
        try {

            //save_head
            $orHead = HoOrMaster::updateOrCreate(['UniqueId' => $request->UniqueId], $request->except(['Accounts']) + ['OrSource' => '001']);

            //save_details
            HoOrDetails::where('BrCode', $request->brCode)
                ->where('OrNumber', str_pad($request->OrNumber, 7, "0", STR_PAD_LEFT))
                ->delete();

            foreach ($request->Accounts as &$detail) {

                $data_body = (array) [
                    'headuid' => $orHead->id,
                    'BrCode' => $detail['BrCode'],
                    'OrNumber' => $detail['OrNumber'],
                    'GLCode' => $detail['accountcode'],
                    'GLName' => $detail['accountname'],
                    'Debit' => $detail['debit'] ?? 0,
                    'Credit' => $detail['credit'] ?? 0,
                    'Remarks' => $detail['Remarks'] ?? '',
                    'OrSource' => '001',
                ];

                HoOrDetails::create((array) $data_body);
            }

            $status = 0;
            //check if can connect to brcode
            try {
                DB::connection($request->brcode)->getPdo();
                $status = 1;

                //insert to branch
                $branchDetails = $this->libraries->getBranchDetails($request->brcode);

                switch ($branchDetails->Company) {
                    case 'EGMPC':
                        return $this->egOR->getBranchAccounts($request);
                    case 'GARDEN PAWS':
                        return $this->pawOR->getBranchAccounts($request);
                    case 'CREMATORY':
                        return $this->cremOR->getBranchAccounts($request);
                    case 'MORTUARY':
                        return $this->chapelsOR->getBranchAccounts($request);
                    case 'VENTURES':
                        return $this->venturesOR->getBranchAccounts($request);
                    default:
                        return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
                }
            } catch (\Exception $e) {
                $status = 0;
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'OR saved successfully.', 'was_inserted' => $status], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'An error occurred: ' . $e->getMessage()], 500);
        }
    }

    private function checkORSeries($orNumber, $brCode)
    {
        $isDuplicate = false;

        $formattedOrNumber = str_pad($orNumber, 7, "0", STR_PAD_LEFT);

        $check_or = HoOrNumber::where('brcode', $brCode)
            ->where('LastNumber', $formattedOrNumber)
            ->first();

        if (!empty($check_or)) {
            $isDuplicate = true;
        }

        return $isDuplicate;
    }

    public function getCurrentORSeries()
    {
        $orseries = HoOrNumber::get();

        return response()->json($orseries);
    }

    public function updateORSeries(Request $request)
    {
        $brcode = $request->brCode;
        $last_number = intval($request->last_number);

        // Check if the latest OR number already exists
        $check_latest_or = HoOrNumber::where('LastNumber', $last_number)
            ->where('BrCode', $brcode)
            ->first();

        if (!empty($check_latest_or)) {
            return response()->json(['message' => 'Latest OR number already exists.'], 400);
        }

        DB::beginTransaction();
        try {
            HoOrNumber::updateOrCreate(['BrCode' => $brcode], ['LastNumber' => $last_number]);

            DB::commit();
            return response()->json(['message' => 'OR series updated successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update OR series: ' . $e->getMessage()], 500);
        }
    }

    public function generateDCR($start_period, $end_period, $BrCode)
    {
        $branch_details = LBBranch::where('BrCode', $BrCode)
            ->select('BusName')
            ->first();

        $reportHead = [
            'title' => ($start_period == $end_period ? 'Daily' : 'Weekly')  . ' Collection Report - Head Office Treasury',
            'date_from' => date('m/d/Y', strtotime($start_period)),
            'date_to' => date('m/d/Y', strtotime($end_period)),
            'BrLoc' => $branch_details ? $branch_details->BusName : 'All Branches',
        ];

        $query = HoOrMaster::select('tOrMast.*', 'lbBranch.BrLoc')
            ->leftJoin('PIS.dbo.lbBranch', 'tOrMast.BrCode', '=', 'lbBranch.BrCode')
            ->where('Cancelled', 0)
            ->whereBetween(DB::raw('CAST(OrDate AS DATE)'), [$start_period, $end_period]);

        if ($BrCode != 'all') {
            $query = $query->where('tOrMast.BrCode', $BrCode);
        }

        $data = $query->orderBy('OrDate', 'asc')->get();

        if (count($data) === 0) {
            return response()->json(['message' => 'No data found for the specified period.'], 404);
        }

        $final_array = [];
        $final_codes = [];

        foreach ($data as $or) {
            $orDetails = HoOrDetails::where('BrCode', $or->BrCode)
                ->where('OrNumber', intval($or->OrNumber))
                ->orderBy('GLCode', 'asc')
                ->get();

            $orArray = [
                'OrNumber' => trim($or->OrNumber),
                'BrLoc' => trim($or->BrLoc),
                'OrDate' => date('F-d-y', strtotime(str_replace([':AM', ':PM'], ['', ''], $or->OrDate))),
                'Payee' => intval($or->Cancelled) == 1 ? 'CANCELLED' : trim($or->RecFromName),
                'RefNumber' => intval($or->Cancelled) == 1 ? '' : trim($or->RefNumber),
                'RefDoc' => intval($or->Cancelled) == 1 ? '' : trim($or->RefDoc),
                'CheckNumber' => intval($or->Cancelled) == 1 ? '' : trim($or->CheckNumber),
                'CheckAmount' => intval($or->Cancelled) == 1 ? 0 : floatval($or->ChkAmount),
                'Amount' => intval($or->Cancelled) == 1 ? 0 : floatval($or->Amount),
                'CIB' => 0,
                'FP' => 0,
                'INS' => 0,
                'DP' => 0,
                'EVAT' => 0,
                'Details' => []
            ];

            $Total = 0;

            if (intval($or->Cancelled) != 1) {
                foreach ($orDetails as $detail) {
                    $GLCode = trim($detail->GLCode);
                    $GLName = trim($detail->GLName);
                    $Debit = floatval($detail->Debit);
                    $Credit = floatval($detail->Credit);
                    $Total += $Credit;

                    $subcode1 = trim(substr($GLCode, 0, 10));
                    $subcode2 = trim(substr($GLCode, 0, 7));

                    switch (true) {
                        case $subcode1 == '100 100-02':
                            $orArray['CIB'] += $Debit - $Credit;
                            break;
                        case $subcode2 == '400 100' || $subcode2 == '100 200':
                            $orArray['INS'] += $Credit - $Debit;
                            break;
                        default:
                            $orArray['Details'][] = [
                                'GLCode' => $GLCode,
                                'GLName' => $GLName,
                                'Debit' => $Debit,
                                'Credit' => $Credit,
                                'Remarks' => trim($detail->Remarks),
                            ];
                    }

                    //add summary of accounts
                    if (!isset($final_codes[$GLCode])) {
                        $final_codes[$GLCode] = [
                            'GLCode' => $GLCode,
                            'GLName' => $GLName,
                            'Debit' => $Debit,
                            'Credit' => $Credit,
                        ];
                    } else {
                        $final_codes[$GLCode]['Debit'] += $Debit;
                        $final_codes[$GLCode]['Credit'] += $Credit;
                    }
                }

                if ($or->VAT == '0.12') {
                    $orArray['VAT'] = $Total * 12 / 112;
                }
            }

            $final_array[] = $orArray;
        }

        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsReceivable.ORDCR.ORDCR',
            ['head' => $reportHead, 'body' => $final_array, 'final_codes' => $final_codes]
        )->setPaper('legal', 'landscape');

        return $pdf->stream('OR-DCR' . trim($BrCode) . '-' . trim($start_period) . '-' . trim($end_period) . '.pdf');
    }

    // fetch branch accounts

}
