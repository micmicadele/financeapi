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

    public function getAllUsers()
    {
        $users = Users::select('EmpId', 'first_name', 'middle_name', 'last_name', 'suffix')
            ->where('role', 'treasury')
            ->where('status', 1)
            ->orderBy('first_name')
            ->get()
            ->map(function ($user) {
                return [
                    'EmpId' => $user->EmpId,
                    'name' => trim(implode(' ', array_filter([
                        $user->first_name,
                        $user->middle_name,
                        $user->last_name,
                        $user->suffix,
                    ]))),
                ];
            });

        return response()->json($users);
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
        $menu = MenuUser::select("menu_parent.parent_code as ParentCode", "menu_child.child_code as ChildCode", "menu_child.child_name as ChildName", "menu_parent.parent_name as ParentName")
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
        $request->validate([
            'emp_id' => 'required',
        ]);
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

        return response()->json(['message' => 'No menu access found'], 400);
    }

    public function getBranches(string $EmpID, $program = null)
    {
        $query = HoAcct::selectRaw('RTRIM(LBBranch.BrCode) as branch_code, RTRIM(LBBranch.BrLoc) as branch_location')
            ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
            ->where('tHoAcct.empid', '=', $EmpID);

        $branch_access = (clone $query)->where('tHoAcct.program', '=', $program)
            ->orderBy('LBBranch.BrLoc')
            ->get();

        if (count($branch_access) == 0) {
            $branch_access = (clone $query)->whereNull('tHoAcct.program')
                ->orderBy('LBBranch.BrLoc')
                ->get();
        }

        return response()->json($branch_access);
    }

    public function getAccountantAccess(string $EmpID, string $company)
    {
        $company_name = (array) [
            'EG'        => 'EGMPC',
            'CREMATORY' => 'CREMATORY',
            'CHAPELS'   => 'MORTUARY',
            'PLMI'      => 'KIA',
            'VENTURES'  => 'VENTURES',
            'PAW'       => 'GARDEN PAWS'
        ];

        $query = HoAcct::selectRaw('RTRIM(LBBranch.BrCode) as branch_code, RTRIM(LBBranch.BrLoc) as branch_location')
            ->leftJoin('PIS.dbo.LBBranch', 'PIS.dbo.LBBranch.BrCode', '=', 'tHoAcct.brcode')
            ->where('tHoAcct.empid', '=', $EmpID);

        if ($company != 'ALL') {
            $query->where('LBBranch.company', '=', isset($company_name[$company]) ? $company_name[$company] : 'EGMPC');
        }

        $branch_access = $query->get();

        return response()->json($branch_access);
    }

    public function getBranchAccess(string $company)
    {
        $company_name = (array) [
            'EG' => 'EGMPC',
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

        ]);

        try {
            DB::connection('tfinance')->beginTransaction();


            UserAccess::where('emp_id', '=', $request->Employee)
                ->where('program', '=', $request->program)
                ->where('company', '=', $request->company)
                ->delete();

            UserAccess::create(
                [
                    'emp_id' => $request->Employee,
                    'program' => $request->program,
                    'menu_id' => $request->codes,
                    'access_level' => $request?->user_access,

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

            HoAcct::where('empid', '=', $request->Employee)
                ->whereNotIn('brcode', $request->branches)
                ->where('program', '=', $request->program)
                ->delete();

            foreach ($request->branches as $branch) {

                //check if branch already exists
                $check = HoAcct::where('empid', '=', $request->Employee)
                    ->where('brcode', '=', $branch)
                    ->where('program', '=', $request->program)
                    ->first();

                if ($check) {
                    continue;
                }

                HoAcct::create([
                    'empid' => $request->Employee,
                    'brcode' => $branch,
                    'brname' => $this->getBranchName($branch),
                    'remarks' => date('Y-m-d H:i:s'),
                    'program' => $request->program,
                ]);
            }

            DB::connection('tfinance')->commit();
            return response()->json(['message' => 'You have successfully updated this user`s access.'], 200);
        } catch (Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'An error occurred while updating user access.', 'error' => $e->getMessage()], 500);
        }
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
            // ['code' => '000-02']
            array_push($array, ['code' => '999-01']);
        }

        return response()->json($array);
    }

    // Who last granted this employee's menu access, and when — additive
    // lookup so it doesn't change UACShow's existing array response shape.
    public function getGrantedBy(string $empid, string $program, string $company)
    {
        $menu = UserAccess::select('modified_by', 'updated_at')
            ->where('emp_id', '=', $empid)
            ->where('program', '=', $program)
            ->where('company', '=', $company)
            ->first();

        if (empty($menu) || empty($menu->modified_by)) {
            return response()->json(['granted_by' => null, 'granted_by_name' => null, 'granted_at' => null]);
        }

        if (!is_numeric($menu->modified_by)) {
            return response()->json(['granted_by' => $menu->modified_by, 'granted_by_name' => null, 'granted_at' => $menu->updated_at]);
        }

        $granter = Employee::selectRaw("CONCAT(RTRIM(Lname), ', ', RTRIM(Fname), ' ', LEFT(Mname,1), '.') as wname")
            ->where('EmpID', '=', $menu->modified_by)
            ->first();

        return response()->json([
            'granted_by' => $menu->modified_by,
            'granted_by_name' => $granter?->wname ? str_replace('ï¿½', 'Ñ', $granter->wname) : null,
            'granted_at' => $menu->updated_at,
        ]);
    }

    public function getUserBranchAccess(Request $request)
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

        $menu = UserAccess::select('brcodes', 'access_level')
            ->where('emp_id', '=', $request->empid)
            ->where('program', '=', $request->program)
            ->where('company', '=', $request->company)
            ->first();

        if (!empty($menu)) {
            $brcodes = explode(",", $menu->brcodes);

            foreach ($brcodes as $key => $value) {
                array_push($array, ['brcode' => $value]);
            }
        }

        return response()->json($array);
    }
}
