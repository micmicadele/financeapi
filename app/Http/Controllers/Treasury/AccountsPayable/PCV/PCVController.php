<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVController extends Controller
{
    //
    public function savePCV(Request $request)
    {

        DB::beginTransaction();
        try {
            //
            DB::commit();
            return response()->json(['message' => 'PCV saved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error saving PCV: ' . $e->getMessage()], 500);
        }

        return response()->json(['message' => 'PCV saved successfully']);
    }

    public function printPCV($BrCode, $pcvNumber)
    {
        $head = PCVHead::where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        $signatories = [
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $head->pcvDetails = PCVBody::selectRaw("SUM(debit) As sdebit, SUM(credit) As scredit, atc_code")
            ->where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->groupBy('atc_code')
            ->get();


        $checked = explode('|', $head->checkedby);
        $audited = explode('|', $head->auditedby);
        $approved = explode('|', $head->approvedby);

        $signatories['checkedBy']['name'] = $checked[0];
        $signatories['checkedBy']['position'] = isset($checked[1]) ? $checked[1] : '';

        $signatories['auditedBy']['name'] = $audited[0];
        $signatories['auditedBy']['position'] = isset($audited[1]) ? $audited[1] : '';

        $signatories['approvedBy']['name'] = $approved[0];
        $signatories['approvedBy']['position'] = isset($approved[1]) ? $approved[1] : '';


        // Logic to print PCV
        return response()->json(['message' => 'PCV printed successfully']);
    }
}
