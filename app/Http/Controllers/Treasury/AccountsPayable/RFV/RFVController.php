<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class RFVController extends Controller
{
    private LibrariesCtrl $libraries;
    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
    }

    public function getBankDetials($brCode)
    {
        $bankDetails = CheckBook::where('brcode', $brCode)
            ->distinct()
            ->orderBy('BankName')
            ->pluck('BankName')
            ->toArray();
        if ($bankDetails) {

        }
        return $bankDetails;
    }
    public function save(Request $request)
    {
        $request->validate([
            'BrCode' => 'required|string',
            'Date' => 'required|date',
            'CheckNumber' => 'required|string',
            'CheckDate' => 'required|date',
            'Total' => 'required|numeric',
            'ChkBookCode' => 'required|string',
            'ChkBookName' => 'required|string',
            'BankName' => 'required|string',
            'preparedby' => 'required|string',
            'checkedby' => 'required|string',
            'approvedby' => 'required|string',
            'auditedby' => 'required|string',
            'Accounts' => 'required|array|min:1',
            'Accounts.*.AcctCode' => 'required|string',
            'Accounts.*.AcctName' => 'required|string',
            'Accounts.*.Paidto' => 'required|string',
            'Accounts.*.Particulars' => 'required|string',
        ]);

        $BrCode = $request->BrCode;
        $Date = $request->Date;
        $CheckNumber = $request->CheckNumber;
        $CheckDate = $request->CheckDate;
        $Total = $request->Total;
        $ChkBookCode = $request->ChkBookCode;
        $ChkBookName = $request->ChkBookName;
        $BankName = $request->BankName;
        $CvNumber = $request->CvNumber;
        $TIN = $request->TIN;
        $VAT = $request->VAT;
        $Vatable = $request->Vatable;
        $preparedby = $request->preparedby;
        $checkedby = $request->checkedby;
        $approvedby = $request->approvedby;
        $auditedby = $request->auditedby;
        $totalDebit = $request->totalDebit;
        $totalCredit = $request->totalCredit;
        $Description = $request->Description;
        $Accounts = $request->Accounts;
        $LastChk = "";
        $chkFr = "";

        if (!$Accounts) {
            return response()->json(['message' => 'No account code entry found! Data will not be save.']);
        }

        $maxRfvNum = RFVHead::where('brcode', $BrCode)->max('rfvnum');
        $Now = Carbon::now()->toDateString();

        $rfvNum = $maxRfvNum ? intval($maxRfvNum) + 1 : 1;

        $currentChk = CheckBook::where('BankName', $BankName)
            ->where('ChkStat', 'C')
            ->where('BrCode', $BrCode)
            ->min('ChkNumFr');

        if ($CheckNumber) {
            $checkBook = CheckBook::where('BankName', $BankName)
                ->where('ChkStat', 'C')
                ->where('ChkNumFr', '<=', $CheckNumber)
                ->where('ChkNumTo', '>=', $CheckNumber)
                ->where('BrCode', $BrCode)
                ->first();
        } else {
            $checkBook = null;
        }
        if ($checkBook) {
            $LastChk = trim($checkBook->LastChk);
            $chkFr = trim($checkBook->ChkNumFr);
            $chkTo = trim($checkBook->ChkNumTo);
            $BankName = trim($checkBook->BankName);
        }

        ///Issue on Saving IARS_021
        DB::connection('tfinance')->beginTransaction();
        try {

            $rfvHead = [
                'rfvnum' => $rfvNum,
                'rfvdate' => $Date,
                'rfvamount' => $Total,
                'recipient' => $Accounts[0]['Paidto'] ?? '',
                'particular' => $Accounts[0]['Particulars'] ?? '',
                'brcode' => $BrCode,
                'posted' => 0,
                'cancelled' => 0,
                'printed' => 0,
                'chkdate' => $CheckDate,
                'chknumber' => $CheckNumber,
                'cvnumber' => $CvNumber,
                'remarks' => $Description ?? '',
                'preparedby' => $preparedby,
                'checkedby' => $checkedby,
                'auditedby' => $auditedby,
                'approvedby' => $approvedby,
                'bankname' => $BankName,
                'totalDebit' => $totalDebit,
                'totalCredit' => $totalCredit,
                'vat' => $VAT,
                'vatable' => $Vatable,
            ];
            RFVHead::create($rfvHead);

            foreach ($Accounts as $acc) {
                $rfvBody = [
                    'rfvnum' => $rfvNum,
                    'acctcode' => $acc['AcctCode'],
                    'acctname' => $acc['AcctName'],
                    'paidto' => $acc['Paidto'],
                    'tin' => $TIN ?? null,
                    'details' => $acc['Particulars'],
                    'gross' => $acc['Gross'] ?? 0,
                    'debit' => $acc['Debit'] ?? 0,
                    'credit' => $acc['Credit'] ?? 0,
                    'brcode' => $BrCode,
                    'remarks' => "{$BrCode} ({$Date} {$Now})",
                ];
                RFVBody::create($rfvBody);
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'RFV saved successfully!', 'rfvnum' => $rfvNum]);
        } catch (QueryException $e) {

            DB::connection('tfinance')->rollback();
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 400);
        }

    }

    public function fetchRowData(Request $request)
    {
        $rfvnum = $request->rfvNum;
        $brCode = $request->brcode;
        $rfvDate = Carbon::parse($request->rfvDate)->format('Y-m-d');

        $RFVDetails = RFVHead::selectRaw("
        rfvnum as RfvNum,
        CONVERT(varchar, rfvdate, 23) as Date,
        rfvamount as RfvAmount,
        recipient as PayTo,
        particular as Particular,
        brcode as BrCode,
        posted as Posted,
        cancelled as Cancelled,
        printed as Printed,
        CONVERT(varchar, chkdate, 23) as CheckDate,
        chknumber as CheckNumber,
        cvnumber as CvNumber,
        rrfnum as RrfNum,
        datefrom as DateFrom,
        dateto as DateTo,
        remarks as Description,
        refno as RefNo,
        recid as RecId,
        idnum as IdNum,
        jvnum as JvNum,
        addedby,
        editedby,
        encoded_from as EncodedFrom,
        postedby,
        preparedby,
        preparedpos,
        checkedby,
        checkedpos,
        auditedby,
        auditedpos,
        approvedby,
        approvedpos,
        rrfpreparedby,
        rrfpreparedpos,
        rrfcheckedby,
        rrfcheckedpos,
        rrfnotedby,
        rrfnotedpos,
        bankname as BankName,
        CAST(vatable AS INT) as Vatable
    ")
            ->where('rfvnum', $rfvnum)
            ->whereDate('rfvdate', $rfvDate)
            ->where('brcode', $brCode)
            ->first();

        if (!$RFVDetails) {
            return response()->json([
                'message' => 'RFV Details not found'
            ], 400);
        }

        // Attach body separately
        $rfvBody = RFVBody::where('rfvnum', $rfvnum)
            ->where('brcode', $brCode)
            ->get();

        if ($RFVDetails) {
            $RFVDetails->Vatable = (int) $RFVDetails->Vatable;
            $RFVDetails->Accounts = $rfvBody;
        }

        return response()->json($RFVDetails);
    }

    public function updateRFV(Request $request)
    {
        return $request;
    }

    public function getCheckNumber(Request $request)
    {


        $bank = $request->bankName;
        $brCode = $request->brCode;

        $checkBook = CheckBook::where('BankName', $bank)
            ->where('BrCode', $brCode)
            ->where('ChkStat', 'C')
            ->first();


        $bankName = trim($checkBook->BankName);
        $lastChkNum = trim($checkBook->LastChkNum);
        $chkNumTo = trim($checkBook->ChkNumTo);
        $chkNumFr = trim($checkBook->ChkNumFr);
        $ChckNum = '';
        $length = CheckBook::where('BankName', $bank)
            ->where('ChkNumFr', $chkNumFr)
            ->where('ChkStat', 'C')
            ->where('BrCode', $brCode)
            ->selectRaw('LEN(LastChkNum) as bilangin')
            ->value('bilangin');

        if (empty($lastChkNum)) {
            $ChckNum = $chkNumFr;
        } elseif ($lastChkNum < $chkNumTo) {

            $val = (int) $lastChkNum + 1;

            $ChckNum = str_pad($val, $length, '0', STR_PAD_LEFT);
        } elseif ($lastChkNum == $chkNumTo) {
            $currentChk2 = CheckBook::where('BankName', $bank)
                ->where('BrCode', $brCode)
                ->whereNotIn('ChkStat', ['D'])
                ->min('ChkNumFr');

            if (!$currentChk2) {
                return response()->json([
                    'error' => "Series of Check Number are all used under {$bank}"
                ], 400);
            }

            $ChckNum = $currentChk2;
        }

        return response()->json([
            'bankName' => $bankName,
            'checkNum' => $ChckNum,
        ]);
    }

    public function getPayTo()
    {
        $taxPayer = TaxPayers::selectRaw('LTRIM(RTRIM(RegName)) AS RegName, LTRIM(RTRIM(TIN1)) AS TIN1, LTRIM(RTRIM(TIN)) AS TIN')
            ->orderBy('RegName')
            ->get();

        return $taxPayer;
    }


    public function updateVat(Request $request)
    {
        $rfvNum = $request->input("rfvnum");
        $vatable = $request->input("vatable");
        RFVHead::where('rfvnum', $rfvNum)->update([
            'vatable' => $vatable
        ]);
    }
    public function getSignatories($brcode)
    {
        $signatories = RFVHead::select([
            'preparedby',
            'checkedby',
            'auditedby',
            'approvedby',
            'preparedpos',
            'checkedpos',
            'auditedpos',
            'approvedpos'
        ])
            ->where('brcode', $brcode)
            ->orderByDesc('rfvnum')
            ->first();

        if ($signatories) {
            foreach ($signatories->getAttributes() as $key => $value) {
                $signatories->$key = trim($value ?? '');
            }
        }

        return $signatories;
    }

    public function fetchAllData(Request $request)
    {
        $brCode = $request->input('brCode');
        $dateFrom = $request->input('dateFrom');
        $dateTo = $request->input('dateTo');

        //OnMounted Values
        if (empty($brCode) && empty($dateFrom) && empty($dateTo)) {

            return RFVHead::select('rfvnum', 'brcode', 'rfvdate', 'vatable', 'recipient')
                ->orderBy('rfvdate', 'desc')
                ->limit(200)
                ->get()
                ->map(function ($item) {
                    $item->rfvdate = \Carbon\Carbon::parse($item->rfvdate)->format('Y-m-d');
                    return $item;
                });
        }

        $query = RFVHead::select('rfvnum', 'brcode', 'rfvdate', 'recipient');

        if (!empty($brCode)) {
            $query->where('brcode', $brCode);
        }

        if (!empty($dateFrom) && !empty($dateTo)) {

            $query->whereBetween('rfvdate', [$dateFrom, $dateTo]);
        } elseif (!empty($dateFrom)) {

            $query->where('rfvdate', '=', $dateFrom);
        } elseif (!empty($dateTo)) {

            $query->where('rfvdate', '=', $dateTo);
        }

        return $query->orderBy('rfvdate', 'desc')
            ->get()
            ->map(function ($item) {
                $item->rfvdate = \Carbon\Carbon::parse($item->rfvdate)->format('Y-m-d');
                return $item;
            });
    }
    public function getAccountCode()
    {
        $acctDetails = LBCoa::select('acctcode as cde', 'acctname as nme')
            ->orderBy('acctcode')
            ->get();
        return $acctDetails;
    }

    public function newRFV($brCode)
    {

        $preparedBy = '';
        $checked = '';
        $audited = '';
        $approved = '';
        $preparedpos = '';
        $checkedpos = '';
        $auditedpos = '';
        $approvedpos = '';

        $rfvHead = RFVHead::where('brcode', $brCode)->orderByDesc('rfvnum')->first();
        if ($rfvHead) {
            $preparedBy = trim($rfvHead->preparedby);
            $checked = trim($rfvHead->checkedby);
            $audited = trim($rfvHead->auditedby);
            $approved = trim($rfvHead->approvedby);
            $preparedpos = trim($rfvHead->preparedpos);
            $checkedpos = trim($rfvHead->checkedpos);
            $auditedpos = trim($rfvHead->auditedpos);
            $approvedpos = trim($rfvHead->approvedpos);
        }
        $brLoc = LBBranch::where('BrCode', $brCode)->select('BrLoc')
            ->first();

        //Cash Accounts
        $cashAcct = DB::connection('tfinance')
            ->table('lbCashAccts')
            ->select('AcctCode')
            ->distinct()
            ->get();
        if (empty($cashAcct)) {
            return response()->json(['message' => 'No cash account dode record found!'], 400);
        }

        //Check Details
        $chcekDetails = CheckBook::where('brcode', $brCode)
            ->select('BankName')
            ->distinct()
            ->get();
        return $chcekDetails;
    }
    public function printRFV($rfv_number, $branch_code)
    {
        set_time_limit(0);
        $libraries = new LibrariesCtrl();

        if ($branch_code == '' || $rfv_number == '') {
            return response()->json(['message' => 'Please complete form!'], 400);
        }

        $branch_details = $this->libraries->getBranchDetails(trim($branch_code));

        $header = (object) [
            'rfv_number' => $rfv_number,
            'branch_location' => $branch_details?->BusName,
            'company' => trim($branch_details?->Company),
        ];

        $rfvcode = "100 100-02-54";
        $vpcode = "200 100";
        $wtax = "200 500-04";
        $advsupplier = "100 500-04";
        $advconstructor = "100 500-06";

        if ($header->company == "MORTUARY") {
            $rfvcode = "100 100-02-03";
            $vpcode = "200 100";
            $wtax = "200 400-03";
            $advconstructor = "100 500-05";
        } else if ($header->company == "VENTURES") {
            $rfvcode = "100 100-02-01";
            $vpcode = "200 200";
            $wtax = "200 400-03";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        } else if ($header->company == "KIA") {
            $rfvcode = "100 100-02-02";
            $vpcode = "200 200";
            $wtax = "200 400-04";
            $advsupplier = "100 500-01";
            $advconstructor = "";
        }

        $signatory = (object) [
            'preparedby' => '',
            'preparedbyposition' => '',
            'checkedby' => '',
            'checkedbyposition' => '',
            'notedbyposition' => '',
            'approvedby' => '',
            'auditedby' => '',
            'aiditedbyposition',
        ];

        $signatories = RFVHead::selectRaw("preparedby, checkedby, approvedby, auditedby")
            ->where('trfvhead.rfvnum', '=', $rfv_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->first();

        if (collect($signatories)->filter()->isEmpty()) {

            $signatories = RFVHead::selectRaw("rrfpreparedby, rrfcheckedby, rrfnotedby, auditedby")
                ->where('trfvhead.rfvnum', '=', $rfv_number)
                ->where('trfvhead.brcode', '=', $branch_code)
                ->first();
        }

        if (!empty($signatories)) {
            foreach ($signatories->toArray() as $column => $value) {
                $ee_details = Employee::selectRaw('RTRIM(Positn) as position')
                    ->whereRaw("CONCAT(RTRIM(Fname), ' ', COALESCE(RTRIM(Mname), ''), ' ', RTRIM(Lname)) like '%" . $value . "%'")
                    ->first();

                $signatory->$column = $value;
                $signatory->{$column . 'position'} = !empty($ee_details) ? $ee_details->position : '';
            }
        }

        foreach ($signatories as $key => $value) {
            if (empty($value)) {
                $signatories->$key = '';
            }
        }

        $get_all_rfv = RFVHead::selectRaw("RTRIM(trfvhead.recipient) as payee, RTRIM(trfvhead.particular) as remarks, COALESCE(trfvhead.rfvnum,0) as rfvnum,COALESCE(trfvhead.jvnum,0) as jvnum, trfvhead.rfvamount, (SELECT COALESCE(sum(debit),0) as dr FROM tRfvBody WHERE tRfvBody.acctcode='" . $rfvcode . "' AND tRfvBody.debit > 0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as debit, (SELECT COALESCE(sum(credit),0) as cr FROM tRfvBody WHERE (tRfvBody.acctcode='" . $rfvcode . "' OR tRfvBody.acctcode='" . $vpcode . "') AND tRfvBody.credit>0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as credit, chknumber, FORMAT(rfvdate, 'dd-MMM yyyy') as rfvdate")
            ->where('trfvhead.rfvnum', '=', $rfv_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->orderBy('trfvhead.rfvnum', 'asc')
            ->get();

        //Cash Accounts
        $cashAcct = DB::connection('tfinance')
            ->table('tCashAccts')
            ->select('AcctCode')
            ->distinct()
            ->pluck('AcctCode')
            ->toArray();
        $final_arr = [];

        foreach ($get_all_rfv as $rfDetails) {
            $rfvNumber = $rfDetails->rfvnum;

            $rfDetails->amountStr = $libraries->convertToWords($rfDetails->rfvamount) . ' Pesos';

            ///Update To Revolving Fund
            RFVBody::select('acctcode', 'acctname')
                ->where('rfvnum', '=', $rfvNumber)
                ->where('brcode', '=', $branch_code)
                ->whereIn('acctcode', $cashAcct)
                ->update([
                    'acctcode' => $rfvcode,
                    'acctname' => 'REVOLVING FUND'
                ]);

            $final_arr = RFVBody::select('acctcode', 'acctname', 'credit', 'debit')
                ->where('rfvnum', '=', $rfvNumber)
                ->where('brcode', '=', $branch_code)
                ->get();
        }
        //    return $final_arr;
        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsPayable.RFV',
            ['header' => $header, 'body' => $get_all_rfv, 'final' => $final_arr, 'signatories' => ($signatory)]
        )->setPaper('legal', 'portrait');

        return $pdf->stream('rfv_print_' . $branch_code . '_' . $rfv_number . ".pdf");
    }
    private function getDBName($company)
    {
        switch (strtoupper($company)) {
            case 'CREMATORY':
                return 'CREMATORY';
            case 'MORTUARY':
                return 'Mortuary';
            case 'VENTURES':
                return 'BCGT';
            case 'KIA':
                return 'KIA';
            default:
                return 'TFINANCE';
        }
    }
}
