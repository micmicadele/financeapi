<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\LBBranch;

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