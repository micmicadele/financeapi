<?php

namespace App\Http\Controllers\Finance\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CHAPELSORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CREMORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\EGORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\PAWORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\VENTURESORCtrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class COAListCtrl extends Controller
{
    //
    protected $libraries;
    protected $egOR;
    protected $pawOR;
    protected $cremOR;
    protected $chapelsOR;
    protected $venturesOR;

    public function __construct()
    {
        $this->libraries = new LibrariesCtrl();
        $this->egOR = new EGORCtrl();
        $this->pawOR = new PAWORCtrl();
        $this->cremOR = new CREMORCtrl();
        $this->chapelsOR = new CHAPELSORCtrl();
        $this->venturesOR = new VENTURESORCtrl();
    }

    public function getBranchAccounts(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        //check company
        $branchDetails = $this->libraries->getBranchDetails($request->brcode);

        switch ($branchDetails->Company) {
            case 'EGMPC':
                return $this->egOR->getBranchAccounts($request);
            case 'GARDEN PAWS':
                return $this->pawOR->getBranchAccounts($request);
            case 'CREMATORY':
                return $this->cremOR->getBranchAccounts($request);
            case 'MORTUARY':
                return $this->chapelsOR->getBranchAccounts($request);
            case 'VENTURES':
                return $this->venturesOR->getBranchAccounts($request);
            default:
                return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
        }
    }
}
