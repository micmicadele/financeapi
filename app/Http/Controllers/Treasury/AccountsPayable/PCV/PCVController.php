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
    private $libraries;
    private $pcvHelper;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->pcvHelper = new PCVHelperCtrl();
    }

    public function index($month, $year)
    {
        return PCVHead::whereMonth('pcvdate', $month)
            ->whereYear('pcvdate', $year)
            ->orderBy('pcvdate', 'DESC')
            ->orderBy('pcvnum', 'DESC')
            ->get();
    }

    protected $data_store = [
        'pcvnum',
        'pcvdate',
        'pcvamount',
        'particular',
        'brcode',
        'payee',
        'paytin',
        'adduser',
        'edituser',
        'preparedby',
        'checkedby',
        'auditedby',
        'approvedby',
        'rfvnum',
        'rrfnum',
        'cfpnum'
    ];

    public function savePCV(Request $request)
    {
        DB::beginTransaction();

        try {
            DB::beginTransaction();


            //
            DB::commit();

            return response()->json(['message' => 'PCV saved successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error saving PCV: ' . $e->getMessage()], 500);
        }
    }

    //print and reprint pcv
    public function printPCV($BrCode, $pcvNumber)
    {
        $head = PCVHead::where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->first();

        if (empty($head)) {
            return response()->json(['message' => 'PCV not found'], 404);
        }

        $head->branch = $this->libraries->getBranchDetails(trim($BrCode));

        $signatories = $this->pcvHelper->getSignatories($BrCode, $pcvNumber)->getData();

        $pcvDetails = PCVBody::selectRaw("(debit) As debit, (credit) As credit, acctcode, acctname, atc_code")
            ->where('brcode', $BrCode)
            ->where('pcvnum', $pcvNumber)
            ->get();

        // Logic to print PCV
        $pdf = Pdf::loadView(
            'Treasury.PrintingForms.AccountsPayable.PCV',
            ['header' => $head, 'body' => $pcvDetails, 'signatories' => $signatories]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('pcv_print_' . $BrCode . '_' . $pcvNumber . ".pdf");
    }
}
