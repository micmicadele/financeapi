<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MenuUser;
use App\Models\Users;

class UsersController extends Controller
{
    //
    //
    public function getUserInfo($id)
    {
        $user = Users::select('users.*', 'tEmployee.Department')
            ->where('tEmployee.EmpId', '=', $id)
            ->join('pis.dbo.tEmployee', 'tEmployee.EmpID', 'users.EmpId')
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
}
