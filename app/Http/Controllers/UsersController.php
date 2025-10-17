<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\MenuUser;
use App\Models\UserAccess;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UsersController extends Controller
{
    //
    public function getUserInfo($id)
    {
        $user = Users::select('users.*', 'PIS.dbo.tEmployee.Department')
            ->join('PIS.dbo.tEmployee', 'PIS.dbo.tEmployee.EmpID', '=', 'users.EmpId')
            ->where('PIS.dbo.tEmployee.EmpID', '=', $id)
            ->first();

        if ($user) {
            return response()->json(['user' => $user]);
        }

        return response()->json(['message' => 'User Not Found'], 400);
    }

    public function getUserMenu($id, $system)
    {
        $menu = MenuUser::select('menu_user.EmpId', 'menu_parent.parent_name', 'menu_child.child_name', 'menu_child.child_name', 'menu_user.child_code')
            ->join('menu_child', 'menu_child.child_code', '=', 'menu_user.child_code')
            ->join('menu_parent', 'menu_parent.parent_code', '=', 'menu_child.parent_code')
            ->where('menu_user.EmpId', '=', $id)
            ->where('menu_parent.system_name', '=', $system)
            ->get();

        if (count($menu) > 0) {
            return response()->json($menu);
        }

        return response()->json(['message' => 'User Not Found'], 400);
    }

    public function getAccountantAccess(string $EmpID, string $company)
    {
        $company_name = (array) [
            'EG'   => 'EGMPC',
            'CREMATORY' => 'CREMATORY',
            'CHAPELS' => 'MORTUARY',
            'PLMI' => 'KIA',
            'VENTURES' => 'VENTURES',
            'PAW' => 'GARDEN PAWS'
        ];

        $branch_access = HoAcct::selectRaw('RTRIM(LBBranch.BrCode) as branch_code, RTRIM(LBBranch.BrLoc) as branch_location')
            ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
            ->where('tHoAcct.empid', '=', $EmpID)
            ->where('LBBranch.company', '=', isset($company_name[$company]) ? $company_name[$company] : 'EGMPC')
            ->get();

        return response()->json($branch_access);
    }

    public function getBranchAccess(string $company)
    {
        $company_name = (array) [
            'EG'   => 'EGMPC',
            'CREMATORY' => 'CREMATORY',
            'CHAPELS' => 'MORTUARY',
            'PLMI' => 'KIA',
            'VENTURES' => 'VENTURES',
            'PAW' => 'GARDEN PAWS'
        ];

        $branch_access = LBBranch::selectRaw('RTRIM(BrCode) as branch_code, RTRIM(BrLoc) as branch_location')
            ->where('LBBranch.company', '=', isset($company_name[$company]) ? $company_name[$company] : 'EGMPC')
            ->get();

        return response()->json($branch_access);
    }

    public function saveMenu(Request $request)
    {
        $request->validate([
            'codes' => 'required',
            'Employee' => 'required',
            'branches' => 'required',
        ]);

        UserAccess::updateOrCreate(
            ['emp_id' => $request->Employee],
            [
                'menu_id' => $request->codes,
                'access_level' => $request?->user_access,
                'modified_by' => $request->modified_by,
            ]
        );

        $users_info = Employee::select('tEmployee.Fname', 'tEmployee.Mname', 'tEmployee.Lname', 'tEmployee.Suffix', 'lbBranch.BrCode')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->where('tEmployee.EmpID', '=', $request->Employee)
            ->first();

        Users::updateOrCreate(
            ['EmpId' => $request->Employee],
            [
                'brcode' => $users_info?->BrCode,
                'first_name' => $users_info?->Fname,
                'middle_name' => $users_info?->Mname,
                'last_name' => $users_info?->Lname,
                'suffix' => $users_info?->Suffix,
                'role' => 'finance',
                'status' => 1
            ]
        );

        HoAcct::where('empid', '=', $request->Employee)->delete();

        foreach ($request->branches as $branch) {
            HoAcct::create([
                'empid' => $request->Employee,
                'brcode' => $branch,
                'brname' => $this->getBranchName($branch),
                'remarks' => date('Y-m-d H:i:s'),
            ]);
        }

        return response()->json(['message' => 'You have successfully updated this user`s access.'], 200);
    }

    public function getBranchName($branch_code)
    {
        $branch = LBBranch::select('BrLoc')
            ->where('BrCode', '=', $branch_code)
            ->first();

        if (!empty($branch)) {
            return trim($branch->BrLoc);
        }

        return '';
    }


    public function UACShow(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'empid' => 'required',
            'program' => 'required',
        ], [
            'empid.required' => 'Employee ID is required',
            'program.required' => 'Program is required',
        ]);

        if ($validation->fails()) {
            return response()->json([
                'errors' => $validation->errors()->first(),
            ], 400);
        }

        $array = array();

        $menu = UserAccess::select('*')
            ->where('emp_id', '=', $request->empid)
            ->where('program', '=', $request->program)
            ->where('company', '=', $request->company)
            ->first();

        if (!empty($menu)) {
            $codes = explode(",", $menu->menu_id);

            foreach ($codes as $key => $value) {
                array_push($array, ['code' => $value]);
            }

            array_push($array, ['code' => '000-01'], ['code' => '999-01']);
        }

        return response()->json($array);
    }
}
