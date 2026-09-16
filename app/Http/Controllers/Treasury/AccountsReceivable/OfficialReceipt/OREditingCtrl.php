<?php

namespace App\Http\Controllers\Treasury\AccountsReceivable\OfficialReceipt;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CHAPELSORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\CREMORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\EGORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\VENTURESORCtrl;
use App\Http\Controllers\Treasury\AccountsReceivable\Utils\PAWORCtrl;
use App\Models\Finance\OREditRequests;
use App\Models\Libraries\Finance\HoAcct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OREditingCtrl extends Controller
{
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

    //fetch all OR for Editing
    public function index(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'empid' => 'required',
            ],
            [
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()], 422);
        }

        $EmpID = $request->empid;

        $branchAccess = $this->fetchBranchAcces($EmpID);

        $ORForEdit = OREditRequests::select('requests.id', 'requests.OrNumber', 'requests.BrCode', 'lbBranch.BrLoc', 'requests.Status', 'requests.Type', 'requests.Remarks', 'requests.OrUniqueId', 'requests.ORDate')
            ->leftJoin('PIS.dbo.lbBranch', 'requests.BrCode', '=', 'PIS.dbo.lbBranch.BrCode')
            ->whereIn('requests.BrCode', $branchAccess)
            ->where('requests.Status', 0)
            ->whereIn('requests.type', ['edit', 'cancel'])
            ->orderBy('requests.OrNumber', 'desc')
            ->get();

        return response()->json($ORForEdit);
    }

    public function disapproveRequest(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()], 422);
        }

        $branchCode = !empty($request?->BrCode)
            ? $request->BrCode
            : ($request?->brcode ?? null);

        if (is_null($branchCode)) {
            return response()->json(['message' => 'Branch Code is required.'], 422);
        }

        $branchDetails = $this->libraries->getBranchDetails($branchCode);

        $companyConnections = (array) [
            'EGMPC' => $request->brcode,
            'GARDEN PAWS' => 'paw',
            'CREMATORY' => 'crematory',
            'MORTUARY' => 'mortuary',
            'VENTURES' => 'ventures',
        ];

        $connectionToUse = $companyConnections[$branchDetails->Company] ?? null;

        if (is_null($connectionToUse)) {
            return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
        }

        //check if can connect to branch
        try {
            // Test the primary connection
            DB::connection($connectionToUse)->getPdo();
        } catch (\Exception $e) {
            Log::error('Primary connection failed: ' . $e->getMessage());
            return response()->json(['message' => 'Cannot connect to branch database.'], 404);
        }

        DB::connection($connectionToUse)->beginTransaction();
        try {
            //check if statusd of OR is still 0
            $existingRequest = OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id', $request->id)
                ->where('Status', '!=', 0)
                ->first();

            if (!empty($existingRequest)) {
                return response()->json(['message' => 'This Request has already expired.'], 400);
            }

            OREditRequests::where('OrNumber', $request->ornumber)
                ->where('BrCode', $request->brcode)
                ->where('id',  $request->id)
                ->where('Status', 0)
                ->update(
                    [
                        'ApprovedBy' => $request->empid,
                        'ApprovedDate' => date('Y-m-d H:i'),
                        'Status' => 2
                    ]
                );

            DB::connection($connectionToUse)
                ->table('notification')
                ->insert([
                    'status' => 0,
                    'transaction_id' => $request->id,
                    'notification_type' => 7,
                ]);

            DB::connection($connectionToUse)->commit();
            return response()->json(['message' => 'OR disapproved.']);
        } catch (\Exception $e) {
            DB::connection($connectionToUse)->rollBack();
            Log::error('Error in disapproval of OR: ' . $e->getMessage());
            return response()->json(['message' => 'Error disapproving OR details.', 'error' => $e->getMessage()], 400);
        }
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

    public function fetchORDetails(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()], 422);
        }

        //check company
        $branchDetails = $this->libraries->getBranchDetails($request->brcode);

        switch ($branchDetails->Company) {
            case 'EGMPC':
                return $this->egOR->fetchORDetails($request);
            case 'GARDEN PAWS':
                return $this->pawOR->fetchORDetails($request);
            case 'CREMATORY':
                return $this->cremOR->fetchORDetails($request);
            case 'MORTUARY':
                return $this->chapelsOR->fetchORDetails($request);
            case 'VENTURES':
                return $this->venturesOR->fetchORDetails($request);
            default:
                return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
        }
    }

    public function cancelOR(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'ornumber' => 'required',
                'brcode' => 'required',
                'empid' => 'required',
            ],
            [
                'ornumber.required' => 'OR Number is required.',
                'brcode.required' => 'Branch Code is required.',
                'empid.required' => 'You are not authenticated, please re-login.',
            ]
        );

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()], 422);
        }

        $branchDetails = $this->libraries->getBranchDetails($request->brcode);

        switch ($branchDetails->Company) {
            case 'EGMPC':
                return $this->egOR->cancelOR($request);
            case 'GARDEN PAWS':
                return $this->pawOR->cancelOR($request);
            case 'CREMATORY':
                return $this->cremOR->cancelOR($request);
            case 'MORTUARY':
                return $this->chapelsOR->cancelOR($request);
            case 'VENTURES':
                return $this->venturesOR->cancelOR($request);
            default:
                return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
        }
    }

    public function saveORDetails(Request $request)
    {
        // $validation = Validator::make(
        //     $request->all(),
        //     [
        //         'OrNumber' => 'required',
        //         'empid' => 'required',
        //         'entries' => 'required|array|min:1',
        //     ],
        //     [
        //         'OrNumber.required' => 'OR Number is required.',
        //         'empid.required' => 'You are not authenticated, please re-login.',
        //         'entries.required' => 'At least one entry is required for saving.',
        //     ]
        // );

        // if ($validation->fails()) {
        //     return response()->json(['message' => $validation->errors()], 422);
        // }

        $branchCode = !empty($request?->BrCode)
            ? $request->BrCode
            : ($request?->brcode ?? null);

        if (is_null($branchCode)) {
            return response()->json(['message' => 'Branch Code is required.'], 422);
        }

        $branchDetails = $this->libraries->getBranchDetails($branchCode);

        switch ($branchDetails->Company) {
            case 'EGMPC':
                return $this->egOR->saveORDetails($request);
            case 'GARDEN PAWS':
                return $this->pawOR->saveORDetails($request);
            case 'CREMATORY':
                return $this->cremOR->saveORDetails($request);
            case 'MORTUARY':
                return $this->chapelsOR->saveORDetails($request);
            case 'VENTURES':
                return $this->venturesOR->saveORDetails($request);
            default:
                return response()->json(['message' => 'Company not recognized. Please try again and if issue persists contact MIS.'], 400);
        }
    }

    private function fetchBranchAcces($EmpID)
    {
        $branchList = [];
        //fetch your access
        $branches = HoAcct::select('brcode')
            ->where('empid', $EmpID)
            ->get();

        foreach ($branches as $branch) {
            $branchList[] = trim($branch->brcode);
        }

        return $branchList;
    }
}
