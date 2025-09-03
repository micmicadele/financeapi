<?php

namespace App\Http\Controllers\Finance\Gardens\DebitCreditMemo;

use App\Http\Controllers\Controller;
use App\Models\Finance\DMCMHead;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\IAPSUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemoHelperCtrl extends Controller
{
    public function employees()
    {
        return Employee::select('empid', 'wname', 'positn')
            ->where('erem', 'active')
            ->orderBy('wname')
            ->get();
    }

    public function IAPSBranches()
    {
        return IAPSUser::select('brcode', 'brloc', 'company')
            ->orderBy('company')
            ->orderBy('brloc')
            ->distinct()
            ->get();
    }

    public function getEmpDetails($empid): mixed
    {
        return Employee::select('empid', 'wname', 'Division', 'Department')
            ->where('empid', $empid)
            ->first();
    }

    public function getDivision($division): mixed
    {
        return LBBranch::select('BrCode', 'BrLoc', 'Company')
            ->where('Division', 'like', '%' . $division . '%')
            ->first();
    }
}
