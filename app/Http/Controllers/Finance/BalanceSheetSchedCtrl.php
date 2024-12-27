<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\areaGPR;
use App\Models\Finance\Contrec;
use App\Models\Finance\DVBody;
use App\Models\Finance\DvBodyAdvances;
use App\Models\Finance\FinGlBackoverdraft;
use App\Models\Finance\tFin_Cummulative_Sharing;
use App\Models\Finance\tFin_GlTrans;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGeneralLedger;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class BalanceSheetSchedCtrl extends Controller
{
    public function getBranchDetails($brcode)
    {
        $branch_details = LBBranch::where('brcode', $brcode)->first();
        $branch_details->BusName = strtoupper(trim($branch_details->BusName));
        return $branch_details;
    }

    public function getAccountQuery($type, $acctcode, &$title, &$sub_title, &$coa)
    {
        $title = "";

        if ($type == 1) {
            $prefix = substr($acctcode, 0, 5);

            $coa_query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', [$prefix])
                ->orderBy('acctcode')
                ->distinct()
                ->get();

            switch ($acctcode) {
                case '100 100':
                    $title = 'CASH ON HAND AND IN BANKS';
                    break;
                case '100 200':
                    $title = 'CONTRACT RECEIVABLES';
                    break;
                case '100 300':
                    $title = 'ADVANCES TO OFFICERS AND EMPLOYEES';
                    break;
                case '100 400':
                    $title = 'MATERIALS AND SUPPLIES INVENTORY';
                    break;
                case '100 500':
                    $title = 'OTHER CURRENT ASSETS';
                    break;
            }
        } else {

            $coa_query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', $acctcode)
                ->orderBy('acctcode')
                ->get();

            switch ($acctcode) {
                case '100 500-02':
                    $title = 'MISCELLANEOUS ADVANCES & DEPOSITS';
                    $sub_title = 'Schedule 1';
                    break;
                case '100 500-04':
                    $title = 'ADVANCES TO SUPPLIERS';
                    $sub_title = 'Schedule 2';
                    break;
                case '100 500-05':
                    $title = 'ADVANCES TO SALES COUNSELORS';
                    $sub_title = 'Schedule 3';
                    break;
                case '100 500-06':
                    $title = 'ADVANCES TO CONTRACTORS';
                    $sub_title = 'Schedule 4';
                    break;
                case '100 500-07':
                    $title = 'CLAIMS RECEIVABLE';
                    $sub_title = 'Schedule 5';
                    break;
                case '100 500-08':
                    $title = 'CLAIMS RECEIVABLE';
                    $sub_title = 'Schedule 6';
                    break;
            }
        }


        if (count($coa_query) <= 0) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        foreach ($coa_query as $value) {
            $xacctcode = trim($value->acctcode);
            $subcode = floatval(substr($xacctcode, 0, 4));
            $xacctname = trim($value->acctname);

            $data = [
                "subcode" => $subcode,
                "acctcode" => $xacctcode,
                "acctname" => $xacctname
            ];

            array_push($coa, $data);
        }
    }

    public function generateBalSheetSched($brcode, $acctcode, $cutoffdate)
    {
        $sub_title = "";
        $coa = array();

        $cutoffdate = date("Y-m-d", strtotime(date("Y", strtotime($_GET['cutoffdate'])) . "-" . date("m", strtotime($_GET['cutoffdate'])) . "-1"));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($cutoffdate)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffdate)));
        $previousyear = date('Y', strtotime('-1 year', strtotime($cutoffdate)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_print1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_print2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        // GET BRANCH DETAILS
        $branch_details = $this->getBranchDetails($brcode);

        $posted = tFin_GlTrans::select('posted')
            ->where('brcode', $brcode)
            ->whereDate('cutoffdate', $cutoffdate)
            ->orderBy('id', 'desc')
            ->first();

        if (empty($posted)) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        $this->getAccountQuery(1, $acctcode, $title, $sub_title, $coa);

        $header = [
            'title' => $title,
            'date_print1' => $date_print1,
            'date_print2' => $date_print2,
            'BusName' => $branch_details->BusName
        ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.forwarded-balance.per-emp-forwarded-report',
            ['header' => $header, 'body' => $coa]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('forwarded-balance_' . $cutoffdate . ".pdf");
    }

    public function generateBalSheetSchedAdvances()
    {
        $sub_title = "";
        $myid = trim($_SESSION['wc_empid']);

        $BrCode = trim($_GET['brcode']);
        $disacctcode = trim($_GET['acctcode']);
        $cutoffdate = date("Y-m-d", strtotime(date("Y", strtotime($_GET['cutoffdate'])) . "-" . date("m", strtotime($_GET['cutoffdate'])) . "-1"));
        $currentmonth = date('m', strtotime($cutoffdate));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($cutoffdate)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffdate)));
        $nextcutoffend = date('Y-m-d', strtotime('+1 month', strtotime($nextcutoffdate)));
        $nextcutoffenddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffend)));
        $currentyear = date('Y', strtotime($cutoffdate));
        $previousyear = date('Y', strtotime('-1 year', strtotime($cutoffdate)));
        $nextyear = date('Y-m-d', strtotime('+1 year', strtotime($cutoffdate)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $comparativedate2 = date('Y-m-d', strtotime('+1 month', strtotime($comparativedate)));
        $comparativeenddate2 = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate2)));
        $date_print1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_print2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $draft = "";
        $disbody = $disbody1 = $disbody2 = $disbody3 = $disbody4 = $disbody5 = "";
        $coaarray = $contrecarray = $gatherarray = array();
        $disarray = $disarray1 = $disarray2 = $disarray3 = array();

        // GET BRANCH DETAILS
        $branch_details = $this->getBranchDetails($BrCode);

        if (empty($query)) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        $this->getAccountQuery(2, $disacctcode, $title, $sub_title, $coa);

        $acctcodes = array();
        $header1 = $header2 = $header3 = $header4 = $header5 = "";
        $content1 = $content2 = $content3 = $content4 = $content5 = "";
        $total1 = $total2 = $total3 = $total4 = $total5 = "";

        if ($disacctcode == '100 500') {
            $query1 = DvBodyAdvances::select(
                'tDvHead.dvdate',
                'tDvHead.payee',
                'tDvBodyAdvances.dvnumber',
                'tDvBodyAdvances.projectname',
                'tDvBodyAdvances.acctcode',
                'tDvBodyAdvances.debit',
                'tDvBodyAdvances.credit'
            )
                ->leftJoin('tDvHead', 'tDvBodyAdvances.dvnumber', '=', 'tDvHead.dvnumber')
                ->where('tDvBodyAdvances.brcode', $BrCode)
                ->whereMonth('tDvHead.dvdate', '=', date('m', strtotime($cutoffdate)))
                ->whereYear('tDvHead.dvdate', '=', date('Y', strtotime($enddate)))
                ->where('tDvBodyAdvances.projectid', '<>', '4')
                ->orderBy('tDvBodyAdvances.acctcode')
                ->get();

            foreach ($query as $value) {
                $projectname = trim($value->projectname);
                $payee = trim($value->payee);
                $dvnumber = trim($value->dvnumber);
                $acctcode = trim($value->acctcode);
                $xdebit = empty($value) ? 0 : floatval($value->debit);

                array_push($disarray, ["projectname" => $projectname, "payee" => $payee, "dvnumber" => $dvnumber, "debit" => $xdebit]);
                array_push($acctcodes, ["code" => $acctcode, "dvnumber" => $dvnumber]);
            }

            $tdebit = $tdebit2 = $tdebit3 = $tdebit4 = $tdebit5 = 0;
            $tcredit = $tcredit2 = $tcredit3 = $tcredit4 = $tcredit5 = 0;

            foreach ($acctcodes as $row) {

                if ($row['code'] == "100 500-02") {
                    $title = 'MISCELLANEOUS ADVANCES & DEPOSITS';

                    foreach ($query1 as $advances) {
                        $projectname = trim($advances->projectname);
                        $payee = trim($advances->payee);
                        $dvnumber = trim($advances->dvnumber);
                        $acctcode = trim($advances->acctcode);
                        $xdebit = empty($advances->debit) ? 0 : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? 0 : floatval($advances->credit);

                        $tdebit += $xdebit;
                        $tcredit += $xcredit;

                        $advances_data = [
                            "payee" => $payee,
                            "projectname" => $projectname . ' - ' . $$dvnumber,
                            "debit" => $xdebit,
                            "credit" => $xcredit
                        ];

                        array_push($contrecarray[$title], $advances_data);
                    }
                }

                if ($row['code'] == "100 500-04") {
                    $title = 'ADVANCES TO SUPPLIER';

                    foreach ($query1 as $advances) {
                        $projectname = trim($advances->projectname);
                        $payee = trim($advances->payee);
                        $dvnumber = trim($advances->dvnumber);
                        $acctcode = trim($advances->acctcode);
                        $xdebit = empty($advances->debit) ? 0 : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? 0 : floatval($advances->credit);

                        $tdebit += $xdebit;
                        $tcredit += $xcredit;

                        $advances_data = [
                            "payee" => $payee,
                            "projectname" => $projectname . ' - ' . $$dvnumber,
                            "debit" => $xdebit,
                            "credit" => $xcredit
                        ];

                        array_push($contrecarray[$title], $advances_data);
                    }
                }

                if ($row['code'] == "100 500-05") {
                    $title = 'ADVANCES TO SALES COUNSELORS';

                    foreach ($query1 as $advances) {
                        $projectname = trim($advances->projectname);
                        $payee = trim($advances->payee);
                        $dvnumber = trim($advances->dvnumber);
                        $acctcode = trim($advances->acctcode);
                        $xdebit = empty($advances->debit) ? 0 : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? 0 : floatval($advances->credit);

                        $tdebit += $xdebit;
                        $tcredit += $xcredit;

                        $advances_data = [
                            "payee" => $payee,
                            "projectname" => $projectname . ' - ' . $$dvnumber,
                            "debit" => $xdebit,
                            "credit" => $xcredit
                        ];

                        array_push($contrecarray[$title], $advances_data);
                    }
                }

                if ($row['code'] == "100 500-06") {
                    $title = 'ADVANCES TO CONTRACTORS';

                    foreach ($query1 as $advances) {
                        $projectname = trim($advances->projectname);
                        $payee = trim($advances->payee);
                        $dvnumber = trim($advances->dvnumber);
                        $acctcode = trim($advances->acctcode);
                        $xdebit = empty($advances->debit) ? 0 : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? 0 : floatval($advances->credit);

                        $tdebit += $xdebit;
                        $tcredit += $xcredit;

                        $advances_data = [
                            "payee" => $payee,
                            "projectname" => $projectname . ' - ' . $$dvnumber,
                            "debit" => $xdebit,
                            "credit" => $xcredit
                        ];

                        array_push($contrecarray[$title], $advances_data);
                    }
                }

                if ($row['code'] == "100 500-07") {
                    $title = 'CLAIMS RECEIVABLE';

                    foreach ($query1 as $advances) {
                        $projectname = trim($advances->projectname);
                        $payee = trim($advances->payee);
                        $dvnumber = trim($advances->dvnumber);
                        $acctcode = trim($advances->acctcode);
                        $xdebit = empty($advances->debit) ? 0 : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? 0 : floatval($advances->credit);

                        $tdebit += $xdebit;
                        $tcredit += $xcredit;

                        $advances_data = [
                            "payee" => $payee,
                            "projectname" => $projectname . ' - ' . $$dvnumber,
                            "debit" => $xdebit,
                            "credit" => $xcredit
                        ];

                        array_push($contrecarray[$title], $advances_data);
                    }
                }
            }
        }
    }

    public function generateBalSheetContractor()
    {
        $myid = trim($_SESSION['wc_empid']);
        $BrCode = trim($_GET['brcode']);
        $disacctcode = trim($_GET['acctcode']);
        $cutoffdate = date("Y-m-d", strtotime(date("Y", strtotime($_GET['cutoffdate'])) . "-" . date("m", strtotime($_GET['cutoffdate'])) . "-1"));
        $currentmonth = date('m', strtotime($cutoffdate));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($cutoffdate)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffdate)));
        $nextcutoffend = date('Y-m-d', strtotime('+1 month', strtotime($nextcutoffdate)));
        $nextcutoffenddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffend)));
        $currentyear = date('Y', strtotime($cutoffdate));
        $previousyear = date('Y', strtotime('-1 year', strtotime($cutoffdate)));
        $nextyear = date('Y-m-d', strtotime('+1 year', strtotime($cutoffdate)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $comparativedate2 = date('Y-m-d', strtotime('+1 month', strtotime($comparativedate)));
        $comparativeenddate2 = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate2)));
        $date_print1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_print2 = strtoupper(date('F Y', strtotime($comparativeenddate)));


        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $disbody = "";
        $coaarray = [];
        $contrecarray = [];
        $gatherarray = [];
        $disarray = [];
        $disarray1 = [];
        $disarray2 = [];
        $disarray3 = [];

        $branch_details = $this->getBranchDetails($BrCode);

        $this->getAccountQuery(2, $disacctcode, $title, $sub_title, $coa);

        if ($disacctcode == '100 500') {
            foreach ($coa as $data) {
                $acctcode = trim($data['acctcode']);
                $acctname = trim($data['acctname']);
                $mtotal = $mtotal1 = $mtotal2 = 0;

                $gl_next_cutoff = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where('acctcode', $acctcode)
                    ->where('cutoffdate', $nextcutoffdate)
                    ->first();

                $mtotal = empty($gl_next_cutoff) ? 0 : floatval($gl_next_cutoff->total_bal);

                $gl_comparative_date = TFINGeneralLedger::select(DB::raw('SUM(debit - credit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where('acctcode', $acctcode)
                    ->where('cutoffdate', $comparativedate)
                    ->first();

                $mtotal1 = empty($gl_comparative_date) ? 0 : floatval($gl_comparative_date->total_bal);

                if ($BrCode == '018' || $BrCode == '019') {

                    $current_jv = tJvDvBody::select(DB::raw('SUM(debit - credit) as total_bal'))
                        ->where('brcode', $BrCode)
                        ->where('acctcode', $acctcode)
                        ->whereIn('jvnumber', $jvnumcurrent)
                        ->first();

                    $current_total = empty($current_jv) ? 0 : floatval($current_jv->total_bal);
                    $mtotal -= $current_total;

                    $prev_jv = tJvDvBody::select('SUM(debit - credit) as total_bal')
                        ->where('brcode', $BrCode)
                        ->where('acctcode', $acctcode)
                        ->whereIn('jvnumber', $jvnumprevious)
                        ->first();

                    $prev_total = empty($prev_jv) ? 0 : floatval($prev_jv->total_bal);
                    $mtotal1 -= $prev_total;
                }

                $mtotal2 = floatval($mtotal - $mtotal1);

                if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                    array_push($disarray, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                }
            }

            $header = [
                'title' => $title,
                'date_print1' => $date_print1,
                'date_print2' => $date_print2,
                'BusName' => $branch_details->BusName
            ];

            $pdf = Pdf::loadView(
                'Finance.PrintingForms.AccountsReceivable.forwarded-balance.per-emp-forwarded-report',
                ['header' => $header, 'body' => $coa]
            )->setPaper('letter', 'portrait');

            return $pdf->stream('forwarded-balance_' . $cutoffdate . ".pdf");
        }
    }

    public function generateBalanceSheetPrint()
    {

        $myid = trim($_SESSION['wc_empid']);
        $BrCode = trim($_GET['brcode']);
        $cutoffdate = date("Y-m-d", strtotime(date("Y", strtotime($_GET['cutoffdate'])) . "-" . date("m", strtotime($_GET['cutoffdate'])) . "-1"));
        $nextcutoffdate = date('Y-m-d', strtotime('+1 month', strtotime($cutoffdate)));
        $enddate = date("Y-m-d", strtotime('-1 day', strtotime($nextcutoffdate)));
        $currentmonth = date('m', strtotime($cutoffdate));
        $currentyear = date('Y', strtotime($cutoffdate));
        $previousyear = date('Y', strtotime('-1 year', strtotime($cutoffdate)));
        $previousyearce = date('Y', strtotime('-2 year', strtotime($cutoffdate)));
        $comparative = date('Y-m-d', strtotime(date($previousyear . "-12-1")));
        $comparativece = date('Y-m-d', strtotime(date($previousyearce . "-12-1")));
        $comparativedate = date('Y-m-d', strtotime('+1 month', strtotime($comparative)));
        $comparativeenddate = date("Y-m-d", strtotime('-1 day', strtotime($comparativedate)));
        $date_display1 = strtoupper(date('F Y', strtotime($enddate)));
        $date_display2 = strtoupper(date('F Y', strtotime($comparativeenddate)));

        $jvnumcurrent = "'" . $currentyear . "-12-204'";
        $jvnumprevious = "'" . $previousyear . "-12-204'";

        $draft = "";
        $disbody = "";
        $coaarray1 = [];
        $coaarray2 = [];
        $coaarray3 = [];
        $disarray1 = [];
        $disarray2 = [];
        $disarray3 = [];
        $disarray4 = [];
        $disarray5 = [];

        $brach_details = $this->getBranchDetails($BrCode);

        $general_ledger = tFin_GlTrans::select('posted')
            ->where('brcode', $BrCode)
            ->whereDate('cutoffdate', $cutoffdate)
            ->orderBy('id', 'desc')
            ->first();

        if (empty($general_ledger->posted)) {
            return response()->json(['message' => 'Transactions must first be posted to GL!', 'data' => null], 404);
        }

        if (intval($general_ledger->posted) == 0) {
            $draft = '(DRAFT ONLY)';
        }

        for ($i = 100; $i < 3000; $i++) {
            $xacctcode = '200 ' . $i;
            $coa_query1 = lbCoA::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query)) {
                $xacctname = trim($coa_query->acctname);

                array_push($coaarray1, ["acctcode" => $xacctcode, "acctname" => $xacctname]);
            }
        }

        for ($i = 100; $i <= 3000; $i++) {
            $xacctcode = '300 ' . $i;
            $coa_query1 = lbCoA::select('acctname')
                ->where('acctcode', $xacctcode)
                ->first();

            if (!empty($coa_query1)) {
                $xacctname = (trim($coa_query1->acctname));

                if ($xacctcode == '300 700') {
                    array_push($coaarray3, ["acctcode" => $xacctcode, "acctname" => $xacctname]);
                } else {
                    array_push($coaarray2, ["acctcode" => $xacctcode, "acctname" => $xacctname]);
                }
            }
        }

        if (count($coaarray1) <= 0) {
            return response()->json(['message' => 'No record found.', 'data' => null], 404);
        }

        $xmtotal1 = 0;
        $tnoncurrent = 0;
        $tempcode = "";
        $advgtotal = 0;

        $back_over_draft = FinGlBackoverdraft::where('brcode', $BrCode)
            ->first();

        if (!empty($back_over_draft)) {
            $acctname = empty($back_over_draft->particulars) ? '' : trim($back_over_draft->particulars);

            $cutoff_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $BrCode)
                ->first();

            if (!empty($cutoff_bod)) {
                $mtotal = empty($cutoff_bod->amount) ? 0 : floatval($cutoff_bod->amount);
            }

            $current_bod = FinGlBackoverdraft::select(DB::raw('amount'))
                ->where('brcode', $BrCode)
                ->first();

            if (!empty($current_bod)) {
                $mtotal1 = empty($current_bod->amount) ? 0 : floatval($current_bod->amount);
            }

            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                array_push($disarray1, ["acctcode" => "", "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
            }
        }

        foreach ($coaarray1 as $row1) {

            $acctcode = trim($row1["acctcode"]);
            $acctname = trim($row1["acctname"]);
            $left = strlen($acctcode);
            $subleft = intval($left + 3);
            $dis_advances = '';

            $prefix_acctcode = substr($acctcode, 0, 3);

            if ($prefix_acctcode == '200' && $acctcode != '200 400') {
                $gl_total = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                    ->whereDate('cutoffdate', $nextcutoffdate)
                    ->first();

                $mtotal = empty($gl_total->total_bal) ? 0 : floatval($gl_total->total_bal);

                $gl_total1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                    ->whereDate('cutoffdate', $comparativedate)
                    ->first();

                $mtotal1 = empty($gl_total1) ? 0 : floatval($gl_total1->total_bal);
            } else if ($acctcode == '200 400') {
                $gl_total = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                    ->whereDate('cutoffdate', $nextcutoffdate)
                    ->first();

                $mtotal = empty($gl_total->total_bal) ? 0 : floatval($gl_total->total_bal);

                $gl_total1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), $acctcode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '!=', '200 1000')
                    ->whereDate('cutoffdate', $comparativedate)
                    ->first();

                $mtotal1 = empty($gl_total1) ? 0 : floatval($gl_total1->total_bal);

                $tugp_cutoff = TFINGeneralLedger::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as tugp'))
                    ->where('brcode', $BrCode)
                    ->whereDate('cutoffdate', $cutoffdate)
                    ->first();

                $compareugp = empty($tugp_cutoff) ? 0 : floatval($tugp_cutoff->tugp);

                $tugp_current =  TFINGeneralLedger::select(DB::raw('SUM(ugp_lot + ugp_plan + ugp_plan_plus) as tugp'))
                    ->where('brcode', $BrCode)
                    ->whereDate('cutoffdate', $comparative)
                    ->first();

                $compareugp1 = empty($tugp_current) ? 0 : floatval($tugp_current->tugp);
            } else if ($acctcode == '200 1000' || $acctcode == '200 900') {
                if ($BrCode == "003" || $BrCode == "020") {
                    $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                        ->where('brcode', $BrCode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                        ->where('cutoffdate', $nextcutoffdate)
                        ->first();
                } else {
                    $query = TFINGeneralLedger::select(DB::raw('SUM(credit) as total_bal'))
                        ->where('brcode', $BrCode)
                        ->where(function ($query) {
                            $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                                ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900')
                                ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900');
                        })
                        ->where('cutoffdate', $nextcutoffdate)
                        ->first();
                }

                $mtotal = empty($query) ? 0 : floatval($query->total_bal);

                $query1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(function ($query) {
                        $query->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                            ->orWhere(DB::raw('SUBSTRING(acctcode, 1, 7)'), '200 900');
                    })
                    ->where('cutoffdate', $comparativedate)
                    ->first();

                $mtotal1 = empty($query1) ? 0 : floatval($query1->total_bal);

                if (($BrCode == "011" || $BrCode == "004")) {
                    $jvlocal = $previousyear . '-12-204';

                    $additional = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_comm'))
                        ->where('brcode', $BrCode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), '200 1000')
                        ->where('jvnumber', $jvlocal)
                        ->first();

                    $deductfromtotal = empty($additional) ? 0 : floatval($additional->total_comm);
                    $mtotal1 += $deductfromtotal;
                }

                if ($currentyear <= 2017) {
                    $query = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_bal'))
                        ->where('brcode', $BrCode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                        ->where('debit', '>', 0)
                        ->where('cutoffdate', $comparativedate)
                        ->first();

                    $mtotal1 += empty($query) ? 0 : floatval($query->total_bal);

                    $query1 = TFINGeneralLedger::select(DB::raw('SUM(debit) as total_bal'))
                        ->where('brcode', $BrCode)
                        ->where(DB::raw('SUBSTRING(acctcode, 1, 7)'), '100 900')
                        ->where('cutoffdate', $comparativedate)
                        ->first();

                    $xmtotal1 += empty($query1) ? 0 : floatval($query1->total_bal);
                    $ymtotal1 = floatval(str_replace('-', '', $xmtotal1));
                    $mtotal1 += $ymtotal1;
                }
            } else {

                $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                    ->where('cutoffdate', $nextcutoffdate)
                    ->first();

                $mtotal = empty($query) ? 0 : floatval($query->total_bal);

                $query1 = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                    ->where('brcode', $BrCode)
                    ->where(DB::raw('SUBSTRING(acctcode, 1, 8)'), $acctcode)
                    ->where('cutoffdate', $comparativedate)
                    ->first();

                $mtotal1 = empty($query1) ? 0 : floatval($query1->total_bal);
            }


            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {

                if ($acctcode == '200 100' || $acctcode == '200 200' || $acctcode == '200 300' || $acctcode == '200 500' || $acctcode == '200 600') {
                    $disarray1[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);
                } else if ($acctcode == '200 400') {
                    $jvugpadj = "'" . $currentyear . "-12-197" . "'";
                    $jvugpadj1 = "'" . $previousyear . "-12-197" . "'";

                    if (floatval($compareugp) != floatval($mtotal)) {
                        $add_jv_ugp = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                            ->where('brcode', $BrCode)
                            ->where('acctcode', '200 400-01')
                            ->whereIn('jvnumber', $jvugpadj)
                            ->first();

                        $compareugp += empty($add_jv_ugp) ? 0 : floatval($add_jv_ugp->total_ajd);
                    }

                    $tcurrent1 = 0;

                    if (floatval($compareugp) == floatval($mtotal)) {

                        $contract = Contrec::select(
                            DB::raw('areaid as ai'),
                            DB::raw('areaname as an'),
                            DB::raw('contyr as yr'),
                            DB::raw('SUM(v_current) as c'),
                            DB::raw('SUM(non_current) as nc'),
                            DB::raw('SUM(v_current + non_current) as total_bal')
                        )
                            ->where('brcode', $BrCode)
                            ->where('cutoffdate', $cutoffdate)
                            ->groupBy('contyr', 'areaid', 'areaname')
                            ->orderBy('areaname')
                            ->orderBy('contyr')
                            ->get();

                        if (count($contract) > 0) {
                            // RESEVED FOR ADJUSTMENT OF UGP JV#CURRENT_YR-12-197
                            $query = Contrec::select(DB::raw('count(contyr) as ugpyr'))
                                ->where('brcode', $BrCode)
                                ->where('contyr', $previousyear)
                                ->where('cutoffdate', $comparative)
                                ->first();

                            $ugpadjcnt1 = empty($query) ? '0' : $query->ugpyr;

                            $jv_body = tJvDvBody::select(DB::raw('SUM(credit - debit) as total_ajd'))
                                ->where('brcode', $BrCode)
                                ->where('acctcode', '200 400-01')
                                ->whereIn('jvnumber', $jvugpadj1)
                                ->first();

                            $total_ajd1 = empty($jv_body) ? 0 : floatval($jv_body->total_ajd);
                            $addugp1 = $total_ajd1 / $ugpadjcnt1;

                            foreach ($jv_body as $val) {
                                $areaid = trim($val['ai']);
                                $areaname = trim($val['an']);
                                $yr = trim($val['yr']);
                                $xmtotal1 = floatval($val['c']);

                                // UGP TOTAL
                                $ugp_contrec = Contrec::select(
                                    DB::raw('(ugp_lot + ugp_plan + ugp_plan_plus) as ugp'),
                                    'gpr'
                                )
                                    ->where('brcode', $BrCode)
                                    ->where('areaid', $areaid)
                                    ->where('contyr', $yr)
                                    ->where('cutoffdate', $comparative)
                                    ->first();

                                $mtotal2 = empty($rsugp) ? 0 : floatval($rsugp->ugp);
                                $gpr1 = empty($rsugp) ? 0 : floatval($rsugp->gpr);

                                // UGP GPR
                                if ($gpr1 == 0) {
                                    $area_gpr = areaGPR::where('areaid', $areaid)
                                        ->where('nyear', '>=', $yr)
                                        ->orderBy('nyear')
                                        ->first();

                                    $gpr = empty($area_gpr) ? 0 : floatval($area_gpr->gpr);
                                }

                                if ($previousyear == $yr && $ugpadjcnt1 > 0 && $total_ajd1 != 0) {
                                    $mtotal2 += $addugp1;
                                }

                                if ($mtotal2 > 0) {
                                    $chkcurrent1 = floatval($xmtotal1 * 0.90 * $gpr1);
                                    $xchkcurrent1 = floatval($mtotal2 - $chkcurrent1);
                                    if ($xchkcurrent1 < 100) {
                                        $chkcurrent1 += $xchkcurrent1;
                                    }
                                    $tcurrent1 += $chkcurrent1;
                                }
                            }

                            //CURRENT
                            $mtotal1 = $tcurrent1;
                            //NON-CURRENT
                            $tnoncurrent1 = floatval($compareugp1 - $mtotal1);
                        }

                        //FINAL OUTPUT
                        $tnoncurrent2 = floatval($tnoncurrent - $tnoncurrent1);
                        $mtotal2 = floatval($mtotal - $mtotal1);

                        array_push($disarray2, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $tnoncurrent, "total1" => $tnoncurrent1, "total2" => $tnoncurrent2]);
                    }

                    array_push($disarray1, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                } else {
                    array_push($disarray2, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2]);
                }
            }
        }

        foreach ($coaarray2 as $row2) {
            $acctcode = trim($row2["acctcode"]);
            $acctname = trim($row2["acctname"]);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $BrCode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $nextcutoffdate)
                ->first();

            $xtotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::select(DB::raw('SUM(credit - debit) as total_bal'))
                ->where('brcode', $BrCode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            $xtotal2 = floatval($xtotal - $xtotal1);

            if ($xtotal != 0 || $xtotal1 != 0 || $xtotal2 != 0) {
                $disarray3[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $xtotal, "total1" => $xtotal1, "total2" => $xtotal2);
            }
        }

        foreach ($coaarray3 as $row3) {
            $acctcode = trim($row3["acctcode"]);
            $acctname = trim($row3["acctname"]);

            $query = TFINGeneralLedger::where('brcode', $BrCode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $nextcutoffdate)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $ytotal = empty($query) ? 0 : floatval($query->total_bal);

            $query = TFINGeneralLedger::where('brcode', $BrCode)
                ->where('acctcode', $acctcode)
                ->where('cutoffdate', $comparativedate)
                ->selectRaw('SUM(credit - debit) as total_bal')
                ->first();

            $xtotal1 = empty($query) ? 0 : floatval($query->total_bal);

            if ($currentyear > 2017) {
                $query = tFin_Cummulative_Sharing::where('brcode', $BrCode)
                    ->whereYear('cutoffdate', $currentyear)
                    ->where('cutoffdate', '<=', $cutoffdate)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal = empty($query) ? 0 : floatval($query->total_bal);

                $query = tFin_Cummulative_Sharing::where('brcode', $BrCode)
                    ->whereYear('cutoffdate', $previousyear)
                    ->selectRaw('SUM(actual_fromIS) as total_bal')
                    ->first();

                $xcetotal1 = empty($query) ? 0 : floatval($query->total_bal);

                if ($xcetotal1 != 0) {
                    //if($BrCode=='011'){ $xtotal1 -= $xcetotal1; }
                    if ($BrCode == '011' && $BrCode == '018' && $BrCode == '019') {
                        $xtotal1 += $xcetotal1;
                    }
                }

                $xcetotal2 = floatval($xcetotal - $xcetotal1);

                $disarray5[] = array("acctcode" => $acctcode, "acctname" => "NET INCOME / LOSS", "subacctname" => "NET INCOME / LOSS", "total" => $xcetotal, "total1" => $xcetotal1, "total2" => $xcetotal2);
            }

            if ($currentmonth == '01' && ($BrCode == '002' || $BrCode == '018' || $BrCode == '019')) {
                $xtotal = $xtotal1; // original value for defined brcode = $ytotal;
            } else {
                if ($BrCode == '002' || $BrCode == '018' || $BrCode == '019') {
                    $xtotal = $xtotal1;
                } else {
                    $xtotal = floatval($xtotal1 + $xcetotal1);
                }
            }

            $xtotal2 = floatval($xtotal - $xtotal1);
            //original code 	if($currentmonth=='01' && ($BrCode=="011" || $BrCode=="004")){ as per sir ely mother branches should retain the deductibles from previous year
            if (($BrCode == "011" || $BrCode == "004")) {

                $jvlocal = $previousyear . '-12-204';

                $query =  tJvDvBody::where('brcode', $BrCode)
                    ->where('acctcode', '300 700')
                    ->where('jvnumber', $jvlocal)
                    ->selectRaw('SUM(credit - debit) as total_comm')
                    ->first();

                $deductfromtotal = empty($query) ? 0 : floatval($query->total_comm);

                $xtotal += $deductfromtotal;
                $xtotal1 += $deductfromtotal;
                $xtotal2 = floatval($xtotal - $xtotal1);
            }

            $acctname = $acctname . ' - BEGINNING';
            $disarray4[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $xtotal, "total1" => $xtotal1, "total2" => $xtotal2);

            /* 	if($currentmonth=='01'){
                $lcbookmonth = date("Y-m",strtotime($cutoffdate));
                $query = "SELECT sum(credit-debit) as cumu FROM tjvdvbody WHERE brcode='$BrCode' AND left(jvnumber,7)='$lcbookmonth' and acctcode='300 700'";
            } else {
                $lcbookmonth = date("Y",strtotime($cutoffdate));
                $lcbeforemonth = date("Y-m",strtotime($cutoffdate));

                $query = "SELECT sum(credit-debit) as cumu FROM tjvdvbody WHERE brcode='$BrCode' AND left(jvnumber,4)='$lcbookmonth' and acctcode='300 700' and left(jvnumber,7)<'$lcbeforemonth'";

            }
         */
            $lcbookyear = date("Y", strtotime($cutoffdate));
            $lnbookyear = intval(date("Y", strtotime($cutoffdate)));
            $lcbeforemonth = date("Y-m", strtotime($cutoffdate));

            $query = tJvDvBody::where('brcode', $BrCode)
                ->where(DB::raw('LEFT(jvnumber, 4)'), $lcbookyear)
                ->where('acctcode', '300 700')
                ->where(DB::raw('LEFT(jvnumber, 7)'), '<=', $lcbeforemonth)
                ->selectRaw('SUM(credit - debit) as cumu')
                ->first();

            $prio = empty($query) ? 0 : floatval($query->cumu);

            $query1 = DVBody::leftJoin('tdvhead', function ($join) {
                $join->on('tdvhead.dvnumber', '=', 'tdvbody.dvnumber')
                    ->on('tdvhead.brcode', '=', 'tdvbody.brcode');
            })
                ->where('tdvhead.brcode', $BrCode)
                ->whereYear('tdvhead.dvdate', $lnbookyear)
                ->where('tdvbody.acctcode', '300 700')
                ->where('tdvhead.dvdate', '<=', $enddate)
                ->selectRaw('SUM(tdvbody.credit - tdvbody.debit) as cumu2')
                ->first();

            $prio2 = empty($rs4) ? 0 : floatval($rs4->cumu2);

            $prioall = floatval($prio + $prio2);
            if ($prioall <> 0) {
                $acctname = 'PRIOR PERIOD ADJUSTMENTS';
                $jvtotal = $prioall;
                $jvtotal1 = 0;
                $jvtotal2 = $prioall;
                $disarray4[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $jvtotal, "total1" => $jvtotal1, "total2" => $jvtotal2);
            }

            /// original code Geoff commented
            // if ($xtotal != $ytotal) {
            //     $acctname = 'PRIOR PERIOD ADJUSTMENTS';
            //     $jvtotal = floatval($ytotal - $xtotal);
            //     $jvtotal1 = 0;
            //     $jvtotal2 = floatval($jvtotal - $jvtotal1);
            //     array_push($disarray4, ["acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $jvtotal, "total1" => $jvtotal1, "total2" => $jvtotal2]);
            // }
        }
    }
}
