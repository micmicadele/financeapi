<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\PCV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Treasury\PCVBody;
use App\Models\Treasury\PCVHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PCVController extends Controller
{
    //
    private LibrariesCtrl $libraries;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        //
    }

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
    }

    public function printPCV($BrCode, $pcvNumber)
    {
        $head = PCVHead::where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        $head->branch = $this->libraries->getBranchDetails(trim($BrCode));

        $signatories = [
            'preparedBy' => ['name' => '', 'position' => ''],
            'checkedBy' => ['name' => '', 'position' => ''],
            'auditedBy' => ['name' => '', 'position' => ''],
            'approvedBy' => ['name' => '', 'position' => ''],
        ];

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->get();

        $prepared = explode('|', $head->preparedby);
        $checked = explode('|', $head->checkedby);
        $audited = explode('|', $head->auditedby);
        $approved = explode('|', $head->approvedby);

        $signatories['preparedBy']['name'] = $prepared[0];
        $signatories['preparedBy']['position'] = isset($prepared[1]) ? $prepared[1] : '';

        $signatories['checkedBy']['name'] = $checked[0];
        $signatories['checkedBy']['position'] = isset($checked[1]) ? $checked[1] : '';

        $signatories['auditedBy']['name'] = $audited[0];
        $signatories['auditedBy']['position'] = isset($audited[1]) ? $audited[1] : '';

        $signatories['approvedBy']['name'] = $approved[0];
        $signatories['approvedBy']['position'] = isset($approved[1]) ? $approved[1] : '';

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PCV',
            ['header' => $head, 'body' => $pcvDetails, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('pcv_print_' . $BrCode . '_' . $pcvNumber . ".pdf");
    }
}
