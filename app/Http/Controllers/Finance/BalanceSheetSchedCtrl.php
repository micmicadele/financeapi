<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Finance\DvBodyAdvances;
use App\Models\Finance\tFin_GlTrans;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;

class BalanceSheetSchedCtrl extends Controller
{
    public function getBranchDetails($brcode)
    {
        $branch_details = LBBranch::where('brcode', $brcode)->first();
        $branch_details->BusName = strtoupper(trim($branch_details->BusName));
        return $branch_details;
    }

    public function getAccountQuery($acctcode, &$title, &$body)
    {

        if ($acctcode == '100 100') {
            $title = 'CASH ON HAND AND IN BANKS';
            $query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', ['100 1'])
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        } elseif ($acctcode == '100 200') {
            $title = 'CONTRACT RECEIVABLES';
            $query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', ['100 2'])
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        } elseif ($acctcode == '100 300') {
            $title = 'ADVANCES TO OFFICERS AND EMPLOYEES';
            $query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', ['100 3'])
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        } elseif ($acctcode == '100 400') {
            $title = 'MATERIALS AND SUPPLIES INVENTORY';
            $query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', ['100 4'])
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        } else if ($acctcode == '100 500') {
            $title = '';
            $query = LBCoa::select('acctcode', 'acctname')
                ->whereRaw('LEFT(acctcode, 5) = ?', ['100 5'])
                ->orderBy('acctcode')
                ->distinct()
                ->get();
        }
        // HERE CHANGES
        else if ($acctcode == '100 500-02') {
            $title = 'MISCELLANEOUS ADVANCES & DEPOSITS';
            $schedTitle = 'Schedule 1';
            $query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', '100 500-02')
                ->orderBy('acctcode')
                ->get();
        } elseif ($acctcode == '100 500-04') {
            $title = 'ADVANCES TO SUPPLIERS';
            $schedTitle = 'Schedule 2';
            $query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', '100 500-04')
                ->orderBy('acctcode')
                ->get();
        } elseif ($acctcode == '100 500-05') {
            $title = 'ADVANCES TO SALES COUNSELORS';
            $schedTitle = 'Schedule 3';
            $query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', '100 500-05')
                ->orderBy('acctcode')
                ->get();
        } elseif ($acctcode == '100 500-06') {
            $title = 'ADVANCES TO CONTRACTORS';
            $schedTitle = 'Schedule 4';
            $query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', '100 500-06')
                ->orderBy('acctcode')
                ->get();
        } elseif ($acctcode == '100 500-07') {
            $title = 'CLAIMS RECEIVABLE';
            $schedTitle = 'Schedule 5';
            $query = lbCoA::select('acctcode', 'acctname')
                ->where('acctcode', '100 500-07')
                ->orderBy('acctcode')
                ->get();
        }

        if (count($query) <= 0) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        foreach ($query as $value) {
            $xacctcode = trim($value->acctcode);
            $subcode = floatval(substr($xacctcode, 0, 4));
            $xacctname = trim($value->acctname);

            $data = [
                "subcode" => $subcode,
                "acctcode" => $xacctcode,
                "acctname" => $xacctname
            ];

            array_push($body, $data);
        }
    }

    public function generateBalSheetSched($brcode, $acctcode, $cutoffdate)
    {
        $body = array();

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

        $this->getAccountQuery($acctcode, $title, $body);

        $header = [
            'title' => $title,
            'date_print1' => $date_print1,
            'date_print2' => $date_print2,
            'BusName' => $branch_details->BusName
        ];

        $pdf = Pdf::loadView(
            'Finance.PrintingForms.AccountsReceivable.forwarded-balance.per-emp-forwarded-report',
            ['header' => $header, 'body' => $body]
        )->setPaper('letter', 'portrait');

        return $pdf->stream('forwarded-balance_' . $cutoffdate . ".pdf");
    }

    public function generateBalSheetSchedAdvances()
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

        $draft = "";
        $disbody = $disbody1 = $disbody2 = $disbody3 = $disbody4 = $disbody5 = "";
        $coaarray = $contrecarray = $gatherarray = array();
        $disarray = $disarray1 = $disarray2 = $disarray3 = array();

        // GET BRANCH DETAILS
        $branch_details = $this->getBranchDetails($BrCode);

        if (empty($query)) {
            return response()->json(['message' => 'No posted GL!', 'data' => null], 404);
        }

        $this->getAccountQuery($disacctcode, $title, $body);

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
                $xdebit = ($value->EOF) ? '0.00' : floatval($value->debit);

                $disarray[] = array("projectname" => $projectname, "payee" => $payee, "dvnumber" => $dvnumber, "debit" => $xdebit);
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
                        $xdebit = empty($advances->debit) ? '0.00' : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? '0.00' : floatval($advances->credit);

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
                        $xdebit = empty($advances->debit) ? '0.00' : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? '0.00' : floatval($advances->credit);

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
                        $xdebit = empty($advances->debit) ? '0.00' : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? '0.00' : floatval($advances->credit);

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
                        $xdebit = empty($advances->debit) ? '0.00' : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? '0.00' : floatval($advances->credit);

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
                        $xdebit = empty($advances->debit) ? '0.00' : floatval($advances->debit);
                        $xcredit = empty($advances->debit) ? '0.00' : floatval($advances->credit);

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
    }
}
