<?

namespace App\Services\Finance\AccountsReceivable\AdvancesToOE;

use App\Models\Finance\AdvancesLedgerHead;
use App\Models\Finance\AdvancesLedgerNameList;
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

    public function getAdvancesBalance(object $data)
    {
        $balances = AdvancesLedgerHead::select('refdate', 'refno', 'particulars', 'debit', 'credit', 'endbal')
            ->leftJoin('tAdvLedgerBody', 'tAdvLedgerBody.myuid', '=', 'tAdvLedgerHead.uid')
            ->where('brcode', '=', $data->branch_code)
            ->where('tAdvLedgerHead.uid', '=', $data->uid)
            ->where('tAdvLedgerHead.empid', '=', $data->employee_id)
            ->where('tAdvLedgerHead.tin', '=', $data->tin_number)
            ->where('acctcode', '=', $data->acctcode)
            ->whereDate('refdate', '<=', $data->cutoff)
            ->whereDate('cutoffdate', '=', $data->cutoff)
            ->where('posted', '=', 0)
            ->orderBy('tAdvLedgerHead.uid')
            ->orderBy('tAdvLedgerBody.uid')
            ->first();

        return $balances;
    }
}
