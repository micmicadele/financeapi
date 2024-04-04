<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

class LibrariesCtrl extends Controller
{
    public function getBranchDetails(string $br_code)
    {

        $branch_details = LBBranch::find($br_code);

        return $branch_details;
    }

    public function getAccountDetails(string $account_code)
    {
        $account_details = LBCoa::find($account_code);

        return $account_details;
    }
}
