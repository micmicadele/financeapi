<?

namespace App\Services\Finance\AccountsReceivable\AdvancesToOE;

use App\Models\Finance\AdvancesLedgerBody;
use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Finance\AdvancesLedgerNameList;
use App\Models\Finance\DVHead;
use App\Models\Finance\JvDvHead;
use App\Models\Libraries\Finance\TaxPayers;

class ForwardedBalanceService
{
    public function checkIfTINexists(string|int $TIN)
    {
        $Advances_Ledger = AdvancesLedgerNameList::find($TIN);

        $Tax_Payer = TaxPayers::find($TIN);

        if (!empty($Advances_Ledger) || !empty($Tax_Payer)) {
            return true;
        }

        return false;
    }

    public function getLedgerName(string|int $tin, string|int $empid)
    {
        $data = AdvancesLedgerNameList::select('disname', 'empid', 'tin')
            ->where('empid', '=', $empid)
            ->where('tin', '=', $tin)
            ->first();

        return ($data);
    }

    public function checkIfAdvancesExist(object $data)
    {
        $data = AdvancesLedgerHead::where('brcode', '=', $data->brcode)
            ->where('empid', '=', $data->empid)
            ->where('tin', '=', $data->TIN)
            ->where('acctcode', '=', $data->acctcode)
            ->where('refno', '=', $data->refno)
            ->where('particulars', 'LIKE', '%' . $data->particulars . '%')
            ->whereDate('refdate', '<=', $data->cutoff)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }

    public function getAdvancesBalance(object $data, object $row)
    {

        $uid = $row['uid'];
        $empid = $row['empid'];
        $tin = $row['tin'];

        return AdvancesLedgerHead::select('lbBranch.BrLoc', 'tAdvLedgerHead.refdate', 'tAdvLedgerHead.refno', 'tAdvLedgerHead.acctcode', 'tAdvLedgerHead.acctname', 'tAdvLedgerHead.particulars', 'tAdvLedgerBody.debit', 'tAdvLedgerBody.credit', 'tAdvLedgerBody.endbal')
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', 'tAdvLedgerHead.uid')
            ->leftJoin('PIS.dbo.lbBranch', 'PIS.dbo.lbBranch.BrCode', 'tAdvLedgerHead.brcode')
            ->where('tAdvLedgerHead.uid', $uid)
            ->where('tAdvLedgerHead.empid', $empid)
            ->where('tAdvLedgerHead.tin', $tin)
            ->where('tAdvLedgerHead.posted', 0)
            ->whereDate('tAdvLedgerHead.refdate', '<=', date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->cutoffdate))))
            ->whereDate('tAdvLedgerBody.cutoffdate', '<=', date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $data->cutoffdate))))
            ->orderBy('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerBody.uid')
            ->first()

            ??

            (object) ['BrLoc' => '', 'refdate' => '', 'refno' => '', 'acctcode' => '', 'acctname' => '', 'particulars' => '', 'debit' => '', 'credit' => '', 'endbal' => ''];
    }

    private function mainHeadQuery(object $data)
    {
        $query = AdvancesLedgerHead::select('tAdvLedgerHead.uid', 'tAdvLedgerHead.empid', 'tAdvLedgerHead.tin', 'tAdvLedgerNameList.disname')
            ->leftJoin('tAdvLedgerNameList', 'tAdvLedgerNameList.empid', '=', 'tAdvLedgerHead.empid')
            ->where('tAdvLedgerHead.posted', 0);

        //no empid
        if ($data?->brcode && $data?->acctcode && !$data?->empid) {
            $query->where('tAdvLedgerHead.brcode', $data?->brcode)
                ->where('tAdvLedgerHead.acctcode', $data?->acctcode);
        }

        //no type
        if ($data?->brcode && !$data?->acctcode && $data?->empid) {
            $query->where('tAdvLedgerHead.brcode', $data?->brcode)
                ->where('tAdvLedgerHead.empid', $data?->empid);
        }

        //no branch
        if (!$data?->brcode && $data?->acctcode && $data?->empid) {
            $query->where('tAdvLedgerHead.acctcode', $data?->acctcode)
                ->where('tAdvLedgerHead.empid', $data?->empid);
        }

        //empid only
        if (!$data?->brcode && !$data?->acctcode && $data?->empid) {
            $query->where('tAdvLedgerHead.empid', $data?->empid);
        }

        //branch only
        if ($data?->brcode && !$data?->acctcode && !$data?->empid) {
            $query->where('tAdvLedgerHead.brcode', $data?->brcode);
        }

        //type only
        if ($data?->brcode && !$data?->acctcode && !$data?->empid) {
            $query->where('tAdvLedgerHead.acctcode', $data?->acctcode);
        }

        //all
        if ($data?->brcode && !$data?->acctcode && !$data?->empid) {
            $query->where('tAdvLedgerHead.brcode', $data?->brcode)
                ->where('tAdvLedgerHead.empid', $data?->empid)
                ->where('tAdvLedgerHead.acctcode', $data?->acctcode);
        }

        return $query->distinct('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerNameList.disname')
            ->get();
    }

    public function generateData(object $data)
    {
        $head = $this->mainHeadQuery($data);

        foreach ($head as &$row) {
            $row->details = $this->getAdvancesBalance($data, $row);
        }

        return $head;
    }

    public function verifyAdvances(object $data)
    {
        $head = AdvancesLedgerHead::selectRaw("tAdvLedgerHead.uid, SUBSTRING(refno, 4, 11) AS refno, endbal")
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', 'tAdvLedgerHead.uid')
            ->whereDate('tAdvLedgerHead.refdate', '<=', $data?->cutoffdate)
            ->whereDate('tAdvLedgerBody.cutoffdate', '<=', $data?->cutoffdate)
            ->where('tAdvLedgerHead.refno', 'like', '%DV#%')
            ->where('tAdvLedgerHead.brcode', $data?->brcode)
            ->where('tAdvLedgerHead.acctcode', $data?->acctcode)
            ->where('tAdvLedgerHead.posted', 0)
            ->orderBy('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerBody.uid')
            ->get();

        $jv_data = [];
        $counter = 0;
        foreach ($head as $row) {

            //check dv for jv#
            $dv = DVHead::select('jvnumber')
                ->where('brcode', $data?->brcode)
                ->where('dvnumber', $row?->refno)
                ->where('jvnumber', '!=', '')
                ->first();

            if (empty($dv)) {
                continue;
            }

            $jv = AdvancesLedgerHead::selectRaw("tAdvLedgerHead.uid, SUBSTRING(refno, 4, 11) AS refno, endbal")
                ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', 'tAdvLedgerHead.uid')
                ->where('tAdvLedgerHead.brcode', $data?->brcode)
                ->where('tAdvLedgerHead.acctcode', $data?->acctcode)
                ->where('tAdvLedgerHead.refnos', 'JV#' . $dv?->jvnumber)
                ->count();

            if ($jv > 0) {
                $counter++;
                continue;
            }

            //checkjvdvhead
            $jvdv = JvDvHead::selectRaw("bookdate, jvdate, particulars, acctcode, acctname, sum(debit) AS debit, sum(credit) AS credit")
                ->leftJoin('tJvDvBody', function ($join) {
                    $join->on('tJvDvHead.brcode', '=', 'tJvDvBody.brcode')
                        ->on('tJvDvHead.jvnumber', '=', 'tJvDvBody.jvnumber');
                })
                ->whereDate('tJvDvHead.refdate', '<=', $data?->cutoffdate)
                ->whereDate('tJvDvHead.bookdate', '<=', $data?->cutoffdate)
                ->where('tJvDvHead.refno', 'like', '%DV#%')
                ->where('tJvDvHead.brcode', $data?->brcode)
                ->where('tJvDvBody.acctcode', $data?->acctcode)
                ->where('tJvDvHead.jvnumber', $dv?->jvnumber)
                ->where('tJvDvHead.cancelled', 0)
                ->groupBy("bookdate, jvdate, particulars, acctcode, acctname")
                ->get();

            //insert
            AdvancesLedgerBody::create([
                'myuid' => $head?->uid,
                'refdates' => '',
                'refnos' => $dv?->jvnumber,
                'refdoc' => 'JV',
                'remarks' => $jvdv?->particulars,
                'begbal' => 0,
                'debit' => '',
                'credit' => '',
                'endbal' => $head?->endbal,
                'cutoffdate' => '',
            ]);
        }

        if ($counter >= 1 && $counter <= 10) {
            return ['message' => 'Some Records Were Already Verified!', 'data' => $jv_data];
        }

        if ($counter >= 11) {
            return ['message' => 'Records Already Verified!', 'data' => $jv_data];
        }
    }
}
