<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Libraries\Finance\HoAcct;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\MenuChild;
use App\Models\MenuParent;
use App\Models\MenuUser;
use App\Models\UserAccess;
use App\Models\Users;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UsersController extends Controller
{
    public function getDashboard()
    {
        return response()->json(Users::orderBy("first_name")->get());
    }

    public function getMenu($system)
    {
        return response()->json(
            MenuChild::select("menu_parent.parent_code", "menu_child.child_code", "menu_child.child_name", "menu_parent.parent_name")
                ->leftJoin("menu_parent", "menu_parent.parent_code", "=", "menu_child.parent_code")
                ->where("menu_parent.system_name", $system)
                ->orderBy("parent_name")
                ->orderBy("child_name")
                ->get()
        );
    }

    public function getMenuAccess($empid, $system)
    {
        $menu = MenuChild::select("menu_parent.parent_code as ParentCode", "menu_child.child_code as ChildCode", "menu_child.child_name as ChildName", "menu_parent.parent_name as ParentName")
            ->leftJoin("menu_parent", "menu_parent.parent_code", "=", "menu_child.parent_code")
            ->join("menu_user", "menu_user.child_code", "=", "menu_child.child_code")
            ->where("menu_parent.system_name", $system)
            ->where("menu_user.EmpId", $empid)
            ->orderBy("parent_name")
            ->orderBy("child_name")
            ->get();

        $user = Users::select("EmpID", "Role as System")->find($empid);
        return response()->json(["menu" => $menu, "user" => $user]);
    }


    public function saveUserMenu(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $library = new LibrariesCtrl;
                $child = MenuChild::select("child_code")->leftJoin("menu_parent", "menu_parent.parent_code", "=", "menu_child.parent_code")->where("system_name", strtolower($request->System))->get()->toArray();
                MenuUser::whereIn("child_code", $child)->where("EmpId", $request->EmpID)->delete();

                foreach ($request->menus as $menu) {
                    MenuUser::create([
                        'EmpId' => $request->EmpID,
                        'child_code' => $menu["ChildCode"],
                    ]);
                }

                $employee = Employee::where("EmpId", $request->EmpID)->first();
                $branch = $library->getEmployeeBranch($employee->Wname)->getData();

                Users::updateOrCreate(
                    ['EmpId' => $request->EmpID],
                    [
                        'brcode' => str_pad($branch->BrCode, 3, '0', STR_PAD_LEFT),
                        'first_name' => $employee->Fname,
                        'middle_name' => $employee->Mname,
                        'last_name' => $employee->Lname,
                        'suffix' => $employee->Suffix,
                        'role' => 'treasury',
                        'status' => 1
                    ]
                );
            });
            return response()->json(["message" => "User menu saved!", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 401]);
        }
    }


    //
    public function getUserInfo($id)
    {
        $user = Users::select('users.*', 'PIS.dbo.tEmployee.Department', 'PIS.dbo.tEmployee.Positn')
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

    public function getBranches(string $EmpID)
    {
        $branch_access = HoAcct::selectRaw('RTRIM(LBBranch.BrCode) as branch_code, RTRIM(LBBranch.BrLoc) as branch_location')
            ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
            ->where('tHoAcct.empid', '=', $EmpID)
            ->orderBy('LBBranch.BrLoc')
            ->get();

        return response()->json($branch_access);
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

        try {
            DB::beginTransaction('tfinance');

            UserAccess::updateOrCreate(
                ['emp_id' => $request->Employee],
                [
                    'menu_id' => $request->codes,
                    'access_level' => $request?->user_access,
                    'program' => $request->program,
                    'company' => $request->company,
                    'brcodes' => implode(',', $request?->branches),
                    'modified_by' => $request->modified_by,
                ]
            );

            $users_info = Employee::select('tEmployee.Fname', 'tEmployee.Mname', 'tEmployee.Lname', 'tEmployee.Suffix', 'lbBranch.BrCode')
                ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
                ->where('tEmployee.EmpID', '=', $request->Employee)
                ->first();

            if (empty($users_info)) {
                return response()->json(['message' => 'Employee ID not found. Please try again, and if issue persists please contact the system administrator.'], 400);
            }

            Users::updateOrCreate(
                ['EmpId' => $request->Employee],
                [
                    'brcode' => $users_info?->BrCode,
                    'first_name' => $users_info?->Fname,
                    'middle_name' => $users_info?->Mname,
                    'last_name' => $users_info?->Lname,
                    'suffix' => $users_info?->Suffix,
                    'role' => $request->program,
                    'status' => 1
                ]
            );

            if ($request?->program != 'treasury') {
                HoAcct::where('empid', '=', $request->Employee)->delete();

                foreach ($request->branches as $branch) {
                    HoAcct::create([
                        'empid' => $request->Employee,
                        'brcode' => $branch,
                        'brname' => $this->getBranchName($branch),
                        'remarks' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            DB::commit('tfinance');
        } catch (Exception $e) {
            DB::rollBack('tfinance');
            return response()->json(['message' => 'An error occurred while updating user access.', 'error' => $e->getMessage()], 500);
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

    public function getBranchTreasury($empid)
    {
        $data = [];

        $menu = UserAccess::select('*')
            ->where('emp_id', '=', $empid)
            ->where('program', '=', 'treasury')
            ->where('company', '=', 'EGMPC')
            ->first();

        if (!empty($menu)) {
            $data = $menu?->brcodes != '' ? explode(',', $menu->brcodes) : [];
        }

        return response()->json($data);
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
