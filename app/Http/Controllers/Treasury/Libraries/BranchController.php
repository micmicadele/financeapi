<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    //
    public function getBranches()
    {
        $branches = LBBranch::select('lbBranch.*', DB::raw("LTRIM(RTRIM(BrCode)) AS BrCode"))
        ->whereIn('company', ['EGMPC'])
        ->get();

        if (count($branches) > 0) {
            return response()->json($branches);
        }

        return response()->json(['message' => 'No Record Found'], 400);
    }
}
