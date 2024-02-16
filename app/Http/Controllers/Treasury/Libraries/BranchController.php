<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PIS\LBBranch;

class BranchController extends Controller
{
    //
    public function getBranches()
    {
        $branches = LBBranch::all();

        if (count($branches) > 0) {
            return response()->json($branches);
        }

        return response()->json(['message' => 'No Record Found'], 400);
    }
}
