<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\JV;

use App\Http\Controllers\Controller;
use App\Models\Finance\JvDvHead;
use App\Models\Libraries\PIS\LBBranch;

class JVController extends Controller
{
    // private $dateToday;
    // private $dateHelper;
    // private $jvHelper;
    // private $auth;

    // public function __construct()
    // {
    //     $this->dateToday = date('Y-m-d');
    //     $this->dateHelper = new DateHelperCtrl();
    //     // $this->jvHelper = new DVHelperCtrl();
    //     $this->auth = new UsersController();
    // }

    public function getAllJV()
    {

        $allJvData = JvDvHead::from('tJvDvHead as jvhead')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'jvhead.brcode', '=', 'branch.BrCode')
            ->select(
                'jvhead.jvnumber',
                'jvhead.brcode',
                'jvhead.jvdate',
                'jvhead.particulars',
                'jvhead.posted',
                'jvhead.cancelled',
                'branch.BrLoc as branchLocation'
            )
            ->get();

        if ($allJvData->isEmpty()) {
            return response()->json([
                'message' => 'No JVs found',
                'data' => []
            ]);
        }
        return response()->json($allJvData);
    }

    public function saveJvData()
    {
        // return response()->json([
        //     'message' => 'Save JV data functionality is not implemented yet.'
        // ]);
    }
}
