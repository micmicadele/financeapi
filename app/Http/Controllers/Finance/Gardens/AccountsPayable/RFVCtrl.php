<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsPayable;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\Gardens\AccountsPayable\RFVBody;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Treasury\JvBody;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RFVCtrl extends Controller
{
    private LibrariesCtrl $libraries;
    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        //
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

    public function printRFV($rrf_number, $branch_code)
    {
        if ($branch_code == '' || $rrf_number == '') {
            return response()->json(['message' => 'Please complete form!'], 400);
        }

        $branch_details = $this->libraries->getBranchDetails(trim($branch_code));

        $header = (object) [
            'rrf_number' => $rrf_number,
            'branch_location' => $branch_details?->BrLoc,
            'business_name' => $branch_details?->BusName,
            'branch_address' => trim($branch_details?->BrAddress),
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
        } else if ($header->company == "CREMATORY") {
            $vpcode = "200 200";
        } else if ($header->company == "GARDEN PAWS") {
            $vpcode = "200 200";
        }

        $signatory = (object) [
            'rrfpreparedby' => '',
            'rrfpreparedbyposition' => '',
            'rrfcheckedby' => '',
            'rrfcheckedbyposition' => '',
            'rrfnotedby' => '',
            'rrfnotedbyposition' => ''
        ];

        $signatories = RFVHead::selectRaw("rrfpreparedby, rrfcheckedby, rrfnotedby")
            ->where('trfvhead.rrfnum', '=', $rrf_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->first();

        if (!empty($signatories)) {

            foreach ($signatories->toArray() as $column => $value) {
                $ee_details = Employee::selectRaw('RTRIM(Positn) as position')
                    ->whereRaw("CONCAT(RTRIM(Fname), ' ', COALESCE(RTRIM(Mname), ''), ' ', RTRIM(Lname)) like '%" . $value . "%'")
                    ->first();

                $signatory->$column = $value;
                $signatory->{$column . 'position'} = !empty($ee_details) ? $ee_details->position : '';
            }
        }
        if ($signatories) {
            foreach ($signatories as $key => $value) {
                if (empty($value)) {
                    $signatories->$key = '';
                }
            }
        }

        $get_all_rfv = RFVHead::selectRaw("RTRIM(trfvhead.recipient) as payee, RTRIM(trfvhead.particular) as remarks, COALESCE(trfvhead.rfvnum,0) as rfvnum,COALESCE(trfvhead.jvnum,0) as jvnum, trfvhead.rfvamount, (SELECT COALESCE(sum(debit),0) as dr FROM tRfvBody WHERE tRfvBody.acctcode='" . $rfvcode . "' AND tRfvBody.debit > 0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as debit, (SELECT COALESCE(sum(credit),0) as cr FROM tRfvBody WHERE (tRfvBody.acctcode='" . $rfvcode . "' OR tRfvBody.acctcode='" . $vpcode . "') AND tRfvBody.credit>0 AND tRfvBody.rfvnum = trfvhead.rfvnum AND tRfvBody.brcode='" . $branch_code . "') as credit")
            ->where('trfvhead.rrfnum', '=', $rrf_number)
            ->where('trfvhead.brcode', '=', $branch_code)
            ->orderBy('trfvhead.rfvnum', 'asc')
            ->get();

        $account_codes = [];

        if (count($get_all_rfv) == 0) {
            return response()->json([
                'message' => 'No data found',
            ]);
        }
        foreach ($get_all_rfv as &$rfv_head) {

            // update
            RFVBody::where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->where('credit', '>', 0)
                ->whereIn('acctcode', function ($subQuery) use ($branch_code) {
                    $subQuery->select(DB::connection('tfinance')->raw('DISTINCT acctcode'))
                        ->from(DB::connection('tfinance')->getTablePrefix() . 'tCashAccts')
                        ->where('brcode', '=', $branch_code);
                })
                ->update([
                    'acctcode' => $rfvcode,
                    'acctname' => 'REVOLVING FUND',
                ]);


            //SUM DEBIT CREDIT
            $debit_sum = RFVBody::selectRaw("COALESCE(SUM(debit),0) as debit")
                ->where('acctcode', '=', $rfvcode)
                ->where('debit', '>', 0)
                ->where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->first();

            $credit_sum = RFVBody::selectRaw("COALESCE(SUM(credit),0) as credit")
                ->where(function ($subQuery) use ($rfvcode, $vpcode) {
                    $subQuery->where('acctcode', $rfvcode)
                        ->orWhere('acctcode', $vpcode);
                })
                ->where('credit', '>', 0)
                ->where('rfvnum', '=', $rfv_head->rfvnum)
                ->where('brcode', '=', $branch_code)
                ->first();

            $rfv_head->debit = floatval($debit_sum->debit);
            $rfv_head->credit = floatval($credit_sum->credit);

            if (!empty($credit_sum) && $credit_sum->credit > 0) {
                $rfv_head->rfvamount = floatval($credit_sum->credit);
                RFVHead::where('rfvnum', '=', $rfv_head->rfvnum)
                    ->where('brcode', '=', $branch_code)
                    ->update(['rfvamount' => floatval($credit_sum->credit)]);
            }

            // get accounts
            $table_to_use = 'trfvbody';
            $number_to_use = $rfv_head->rfvnum;
            $column_to_use = 'rfvnum';

            if ($rfv_head->jvnum > 0) {
                $table_to_use = 'tJvBody';
                $number_to_use = $rfv_head->jvnum;
                // $column_to_use = 'jvnum';

                // jv reference
                $rfvAmountFromJV = DB::connection('tfinance')
                    ->table($table_to_use)
                    ->selectRaw("SUM(debit-credit) AS totalamount")
                    ->where('jvnum', '=', $number_to_use)
                    ->where('brcode', '=', $branch_code)
                    ->where(function ($query) use ($wtax, $advsupplier, $advconstructor) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subquery) {
                                $subquery->select('acctcode')
                                    ->from('tfinance.dbo.lbcashaccts');
                            })
                            ->where(function ($query) use ($wtax, $advsupplier, $advconstructor) {
                                $query->where('acctcode', '<>', $wtax)
                                    ->orWhere('acctcode', '<>', $advsupplier)
                                    ->orWhere('acctcode', '<>', $advconstructor);
                            });
                    })
                    ->first();

                $rfv_head->rfvamount = floatval($rfvAmountFromJV->totalamount);

                $rfv_head->details = JvBody::selectRaw('acctcode, SUM(debit) + SUM(credit) as total, SUM(credit) as credit, SUM(debit) as debit')
                    ->where('jvnum', $number_to_use) // assuming this is set earlier
                    ->where('brcode', $branch_code)
                    ->where('acctcode', '<>', '02111')
                    ->where(function ($query) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subQuery) {
                                $subQuery->select('acctcode')
                                    ->from('lbcashaccts');
                            });
                    })
                    ->whereNotIn('acctcode', function ($subQuery) use ($branch_code) {
                        $subQuery->select('acctcode')
                            ->distinct()
                            ->from('tCashAccts')
                            ->where('brcode', '=', $branch_code);
                    })
                    ->groupBy('acctcode')
                    ->get();
            } else {

                $rfv_head->details = RFVBody::selectRaw('acctcode, SUM(debit) + SUM(credit) as total, SUM(credit) as credit, SUM(debit) as debit')
                    ->where('rfvnum', $rfv_head->rfvnum) // assuming this is set earlier
                    ->where('brcode', $branch_code)
                    ->where('acctcode', '<>', '02111')
                    ->where(function ($query) {
                        $query->where('debit', '<>', 0)
                            ->orWhereNotIn('acctcode', function ($subQuery) {
                                $subQuery->select('acctcode')
                                    ->from('lbcashaccts');
                            });
                    })
                    ->whereNotIn('acctcode', function ($subQuery) use ($branch_code) {
                        $subQuery->select('acctcode')
                            ->distinct()
                            ->from('tCashAccts')
                            ->where('brcode', '=', $branch_code);
                    })
                    ->groupBy('acctcode')
                    ->get();
            }

            foreach ($rfv_head->details as $codes) {
                $account_codes[$codes->acctcode][] = (object) ['credit' => $codes->credit, 'debit' => $codes->debit];
            }
        }

        $final_arr = [];

        foreach ($account_codes as $key => $codes) {
            $total_debit = 0;
            $total_credit = 0;

            foreach ($codes as $val) {
                $total_credit += $val->credit;
                $total_debit += $val->debit;
            }

            $account = CentralCOA::select('acctname')
                ->where('acctcode', '=', $key)
                ->where('eg_group', '=', $header->company == 'EGMPC' ? 'GARDENS' : $header->company)
                ->first();

            if (empty($account)) {
                $account = DB::connection('tfinance')
                    ->table($this->getDBName($header->company) . '.dbo.lbCoa')
                    ->select('acctname')
                    ->where('acctcode', '=', $key)
                    ->first();

                if (!empty($account)) {
                    CentralCOA::create([
                        'acctcode' => $key,
                        'acctname' => $account->acctname,
                        'eg_group' => $header->company == 'EGMPC' ? 'GARDENS' : $header->company
                    ]);
                }
            }

            $final_arr[] = ['acctcode' => $key, 'acctname' => $account?->acctname ? $account?->acctname : 'NOT DEFINED', 'debit' => $total_debit, 'credit' => $total_credit];
        }

        $pdf = Pdf::loadView(
            'Finance.Gardens.PrintingForms.AccountsPayable.RRF',
            ['header' => $header, 'body' => $get_all_rfv, 'final' => $final_arr, 'signatories' => ($signatory)]
        )->setPaper('letter', 'landscape');

        return $pdf->stream('rrf_print_' . $branch_code . '_' . $rrf_number . ".pdf");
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
