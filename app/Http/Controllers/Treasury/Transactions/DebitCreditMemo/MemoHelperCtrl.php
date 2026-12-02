<?php

namespace App\Http\Controllers\Treasury\Transactions\DebitCreditMemo;

use App\Http\Controllers\Controller;
use App\Models\Finance\DMCMHead;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\IAPSUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemoHelperCtrl extends Controller
{


    public function getEmpDetails($empid)
    {
        return Employee::select('empid', 'wname', 'Division', 'Department')
            ->where('empid', $empid)
            ->first();
    }

    public function getDivision($division)
    {
        return LBBranch::select('BrCode', 'BrLoc', 'Company')
            ->where('BrLoc', 'like', '%' . $division . '%')
            ->first();
    }

    public function getBranchDetails($brcode)
    {
        return LBBranch::select('brloc', 'braddress', 'logo_img', 'logo_size', 'BusName', 'BrAddress', 'Company', 'BrLoc')
            ->where('BrCode', $brcode)
            ->first();
    }

    // dmcm_getadvances
    public function getEmployeeAdvances($empid)
    {
        $advances = DB::connection('tfinance')->table('PIS.dbo.tAdvances')
            ->select('AdvNumber', 'advdesc', 'advdate')
            ->where('empid', $empid)
            ->where('done', 0)
            ->orderBy('advdesc')
            ->get();

        return $advances;
    }

    public function getEmployeesWithDMCM()
    {
        return DMCMHead::select('empid', 'name')
            ->where('status', '<=', '1')
            ->orderBy('empid')
            ->distinct()
            ->get();
    }
}
