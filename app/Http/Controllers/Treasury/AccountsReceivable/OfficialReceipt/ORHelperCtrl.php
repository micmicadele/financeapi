<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt;

use App\Http\Controllers\Controller;
use App\Models\Finance\Gardens\HoOrMaster;
use App\Models\Finance\Gardens\HoOrNumber;
use App\Models\Finance\Gardens\HoOrDetails;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ORHelperCtrl extends Controller
{
    //
    private $today;

    public function __construct()
    {
        $this->today = date("Y-m-d H:i");
    }

    public function getORSeriesOfBranches($EmpId)
    {
        $BrAccess =  HoAcct::selectRaw('RTRIM(LBBranch.BrCode) as branch_code')
            ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
            ->where('tHoAcct.empid', '=', $EmpId)
            ->orderBy('LBBranch.BrLoc')
            ->get();

        $orSeries = HoOrNumber::select(DB::raw('RTRIM(lbBranch.BrCode) as BrCode'), 'lbBranch.BrLoc', 'LastNumber')
            ->leftJoin('PIS.dbo.lbBranch', 'PIS.dbo.lbBranch.BrCode', '=', 'tOrNumber.BrCode')
            ->whereIn('tOrNumber.BrCode', $BrAccess->pluck('branch_code'))
            ->get();

        return response()->json($orSeries);
    }

    public function saveNewOrSeries(Request $request)
    {
        $BrCode = $request->BrCode;
        $LastNumber = intval($request->LastNumber);

        if (empty($BrCode) || $LastNumber < 0) {
            return response()->json(['message' => 'Invalid branch code or last number'], 400);
        }

        $lastOr = HoOrNumber::find($BrCode);


        if (!empty($lastOr) && ($lastOr->LastNumber >= $LastNumber)) {
            return response()->json(['message' => 'New OR number must be greater than the current OR number'], 400);
        }

        try {

            HoOrNumber::updateOrCreate(
                ['BrCode' => $BrCode],
                ['LastNumber' => $LastNumber]
            );

            return response()->json(['message' => 'OR series updated successfully.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Validation failed: ' . $e->getMessage()], 500);
        }
    }

    //
    public function getCOAList($BrCode)
    {
        $branchDetails = LBBranch::select('Company')
            ->where('BrCode', trim($BrCode))
            ->first();

        if (empty($branchDetails)) {
            return response()->json([]);
        }

        $data = CentralCOA::selectRaw("RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname")
            ->where('eg_group', '=', trim($branchDetails->Company) == 'EGMPC' ? 'GARDENS' : trim($branchDetails->Company))
            ->orderBy('acctcode', 'asc')
            ->get();

        return response()->json($data);
    }

    public function getCashAccounts($brcode, $acctcode)
    {
        $isCash = false;

        $data = DB::connection($brcode)
            ->table('lbCashAccts')
            ->select('AcctCode')
            ->where('AcctCode', $acctcode)
            ->first();

        if (!empty($data)) {
            $isCash = true;
        }

        return response()->json($isCash);
    }

    public function getORSeries($brcode)
    {
        $last_number = 0;

        $BranchCode = str_pad($brcode, 3, "0", STR_PAD_LEFT);

        $check_latest_or = HoOrNumber::select('LastNumber')
            ->where('brcode', $BranchCode)
            ->first();

        if (empty($check_latest_or)) {
            HoOrNumber::create([
                'brcode' => $BranchCode,
                'LastNumber' => $last_number
            ]);
        }

        $last_number = intval($check_latest_or?->LastNumber ? $check_latest_or->LastNumber : 0) + 1;

        return response()->json(['last_number' => $last_number, 'brcode' => $BranchCode]);
    }

    public function cancelOR(Request $request)
    {
        $orNumber = str_pad($request->OrNumber, 7, "0", STR_PAD_LEFT);
        //check if or exists
        $orDetails = HoOrMaster::where('OrNumber', $orNumber)
            ->where('BrCode', $request->BrCode)
            ->where('UniqueId', $request->UniqueId)
            ->first();

        if (empty($orDetails)) {
            return response()->json(['message' => 'OR not found'], 404);
        }

        if (intval($orDetails->Cancelled) > 0) {
            return response()->json(['message' => 'OR already cancelled'], 400);
        }

        if (intval($orDetails->Extracted) > 0) {
            return response()->json(['message' => 'OR already extracted'], 400);
        }

        if (intval($orDetails->Posted) > 0) {
            return response()->json(['message' => 'OR already posted'], 400);
        }

        DB::beginTransaction();
        try {

            $userID = $request->UserID . '|' . $this->today;

            $orDetails->update([
                'Cancelled' => 1,
                'Remarks' => 'Cancelled ' . date('YmdHi') . '~' . $userID,
            ]);

            DB::commit();
            return response()->json(['message' => 'OR has been cancelled.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to cancel OR: ' . $e->getMessage()], 500);
        }
    }

    public function fetchReference(Request $request)
    {
        $type = $request->type;
        $referenceNumber = $request->referenceNumber;
        $brCode = $request->brCode;

        $params = [
            7 => ['table' => 'tDvHead', 'column' => 'dvnumber', 'select' => 'payee'],
            4 => ['table' => 'tPNPA', 'column' => 'ContractNumber', 'select' => "CONCAT(rtrim(FirstName), ' ', rtrim(LastName)) AS payee"],
        ];

        if (!array_key_exists($type, $params)) {
            return response()->json(['message' => 'Invalid reference type'], 400);
        }

        $connection = $type === 7 ? 'tfinance' : $brCode;

        $query = DB::connection($connection)
            ->table($params[$type]['table'])
            ->selectRaw($params[$type]['select']);

        if ($type === 7) {
            $query->where('BrCode', $brCode)
                ->where($params[$type]['column'], 'LIKE', '%' . $referenceNumber . '%');
        } else {
            $query->where('ContractNumber', $referenceNumber);
        }

        $reference = $query
            ->distinct()
            ->first();

        if (empty($reference)) {
            return response()->json(['message' => 'Details from reference document was not found'], 404);
        }

        return response()->json($reference);
    }

    public function fetchORDetails(Request $request)
    {
        $orNumber = str_pad($request->orNumber, 7, "0", STR_PAD_LEFT);
        $brCode = $request->brCode;

        $orDetails = HoOrMaster::leftJoin('tOrDetails', 'tOrMast.OrNumber', '=', 'tOrDetails.OrNumber')
            ->where('tOrMast.BrCode', $brCode)
            ->where('tOrDetails.Brcode', $brCode)
            ->where('tOrMast.OrNumber', $orNumber)
            ->where('tOrMast.Cancelled', 0)
            ->where('tOrMast.Posted', 0)
            ->get();

        if (count($orDetails) == 0) {
            return response()->json(['message' => 'No data found for OR # ' . $orNumber], 404);
        }

        return response()->json($orDetails);
    }

    public function printOR(Request $request)
    {
        $OrNumber = $request->OrNumber;
        $BrCode = $request->BrCode;
        $UniqueId = $request->UniqueId;

        $orDetails = HoOrMaster::selectRaw(
            "*, (SELECT SUM(Debit) FROM tOrDetail WHERE tOrDetail.OrNumber = tOrMast.OrNumber AND tOrDetail.BrCode = tOrMast.BrCode and tOrDetail.Debit != 0 AND tOrDetail.GLName like '%SENIOR%') AS SRPWD, (SELECT SUM(Credit) FROM tOrDetail WHERE tOrDetail.OrNumber = tOrMast.OrNumber AND tOrDetail.BrCode = tOrMast.BrCode and tOrDetail.Credit != 0) AS TotalCredit"
        )
            ->where('OrNumber', $OrNumber)
            ->where('BrCode', $BrCode)
            ->where('UniqueId', $UniqueId)
            ->first();

        if (empty($orDetails)) {
            return response()->json(['message' => 'OR not found'], 404);
        }

        if (intval($orDetails->Cancelled) > 0) {
            return response()->json(['message' => 'OR already cancelled'], 400);
        }

        $Details = HoOrDetails::select('*')
            ->where('OrNumber', $OrNumber)
            ->where('BrCode', $BrCode)
            ->where('Credit', '!=', 0)
            ->get();

        $DebitDetails = HoOrDetails::selectRaw('Debit, GLName')
            ->where('OrNumber', $OrNumber)
            ->where('BrCode', $BrCode)
            ->where(DB::raw("GLCode"), '!=', '100')
            ->first();

        $ParticularsAmount = $DebitDetails?->Debit ? floatval($DebitDetails->Debit) : 0;
        $GLNameParticulars = ($DebitDetails?->GLName ? trim($DebitDetails->GLName) : '');

        $orDetails->ParticularsAmount = $ParticularsAmount;
        $orDetails->GLNameParticulars = $GLNameParticulars;

        $Employee = Employee::selectRaw("CONCAT(rtrim(FName), ' ', rtrim(LName)) AS FullName")
            ->where('EmpID', $orDetails->EmpId)
            ->first();

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsReceivable.OR.or-print',
            ['head' => $orDetails, 'body' => $Details, 'employee' => $Employee]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('OR-' . trim($orDetails->OrNumber) . '-' . trim($orDetails->BrCode) . '.pdf');
    }
}
