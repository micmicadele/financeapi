<?php

namespace App\Http\Controllers\Finance\FinancialPosition;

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

                array_push($disarray, [
                    "projectname" => $projectname,
                    "payee" => $payee,
                    "dvnumber" => $dvnumber,
                    "debit" => $xdebit
                ]);
                array_push($acctcodes, [
                    "code" => $acctcode,
                    "dvnumber" => $dvnumber
                ]);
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
                    array_push($disarray, [
                        "acctcode" => $acctcode,
                        "acctname" => $acctname,
                        "subacctname" => $acctname,
                        "total" => $mtotal,
                        "total1" => $mtotal1,
                        "total2" => $mtotal2
                    ]);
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
}
