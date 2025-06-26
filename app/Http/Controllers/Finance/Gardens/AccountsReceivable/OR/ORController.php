<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\OR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ORController extends Controller
{
    //
    public function getORSeries($brcode)
    {
        $last_number = 0;

        $check_latest_or = DB::connection('HO_IARS')
            ->table('tOrNumber')
            ->select('LastNumber')
            ->where('brcode', $brcode)
            ->first();

        if (empty($check_latest_or)) {

            DB::connection('HO_IARS')
                ->table('tOrNumber')
                ->insert([
                    'brcode' => $brcode,
                    'LastNumber' => $last_number
                ]);
        }

        $last_number = intval($check_latest_or?->LastNumber ? $check_latest_or->LastNumber : 0) + 1;

        return response()->json(['last_number' => $last_number, 'brcode' => $brcode]);
    }

    private function checkORSeries($orNumber, $brCode)
    {
        $isDuplicate = false;

        $formattedOrNumber = str_pad($orNumber, 7, "0", STR_PAD_LEFT);

        $check_or = DB::connection('HO_IARS')
            ->table('tOrNumber')
            ->where('brcode', $brCode)
            ->where('LastNumber', $formattedOrNumber)
            ->first();

        if (!empty($check_or)) {
            $isDuplicate = true;
        }

        return $isDuplicate;
    }

    public function cancelOR(Request $request)
    {
        $orNumber = str_pad($request->orNumber, 7, "0", STR_PAD_LEFT);
        //check if or exists
        $orDetails = DB::connection('HO_IARS')
            ->table('tOrMast')
            ->where('OrNumber', $orNumber)
            ->first();

        if (empty($orDetails)) {
            return response()->json(['message' => 'OR not found'], 404);
        }

        if (intval($orDetails->Cancelled) > 0) {
            return response()->json(['message' => 'OR already cancelled'], 400);
        }

        if (intval($orDetails->Posted) > 0) {
            return response()->json(['message' => 'OR already posted'], 400);
        }

        DB::beginTransaction();
        try {

            $orDetails->update([
                'Cancelled' => 1,
                'Remarks' => $request->remarks,
            ]);

            DB::commit();
            return response()->json(['message' => 'OR has been cancelled.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to cancel OR: ' . $e->getMessage()], 500);
        }
    }

    private function fetchReference($type, $brCode, $referenceNumber)
    {

        $params = [
            'dv' => ['table' => 'tDvHead', 'column' => 'dvnumber', 'select' => 'payee'],
            'cn' => ['table' => 'tPNPA', 'column' => 'ContractNumber', 'select' => "CONCAT(rtrim(FirstName), ' ', rtrim(LastName)) AS cname"],
        ];

        if (!array_key_exists($type, $params)) {
            return response()->json(['message' => 'Invalid reference type'], 400);
        }

        $connection = $type === 'dv' ? 'sqlsrv' : 'branch_iars';

        $query = DB::connection($connection)
            ->table($params[$type]['table'])
            ->selectRaw($params[$type]['select']);

        if ($type === 'dv') {
            $query->where('BrCode', $brCode)
                ->whereLike($params[$type]['column'], '%' . $referenceNumber . '%');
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

        $orDetails = DB::connection('HO_IARS')
            ->table('tOrMast')
            ->leftJoin('tOrDetails', 'tOrMast.OrNumber', '=', 'tOrDetails.OrNumber')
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
}
