<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class DVHelperCtrl extends Controller
{
    //
    public function getDVNumber($brcode)
    {
        $dvNumber = DVHead::where('brcode', '=', $brcode)
            ->max('dvnumber');

        return $dvNumber ? $dvNumber + 1 : 1;
    }
}
