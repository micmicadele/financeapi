<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PIS\Employee;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproverProfilesController extends Controller
{
    private function employees()
    {
        return Employee::query()->join('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->where('lbBranch.BrCode', '001')
            ->where('tEmployee.eRem', 'Active')
            ->whereRaw('UPPER(RTRIM(tEmployee.Department)) = ?', ['FINANCE']);
    }

    public function index(Request $request)
    {
        $data = $request->validate(['module' => 'required|in:jv,rfv']);
        return response()->json([
            'employees' => $this->employees()->orderBy('Lname')->get(['EmpID', 'Lname', 'Fname', 'Mname'])->map(fn ($employee) => [
                'value' => trim((string) $employee->EmpID),
                'label' => trim($employee->Lname) . ', ' . trim($employee->Fname) . ' ' . trim($employee->Mname),
            ]),
            'branches' => LBBranch::orderBy('BrLoc')->get(['BrCode', 'BrLoc'])->map(fn ($branch) => [
                'value' => trim($branch->BrCode), 'label' => trim($branch->BrCode) . ' - ' . trim($branch->BrLoc),
            ]),
            'assignments' => DB::connection('tfinance')->table('trea_approver_branches')->where('module', $data['module'])->get(['employee_id', 'brcode']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'module' => 'required|in:jv,rfv',
            'employee_id' => 'required|string|max:30',
            'branches' => 'present|array',
            'branches.*' => 'required|string|max:10|distinct',
        ]);
        $employee = trim($data['employee_id']);
        if (!$this->employees()->where('tEmployee.EmpID', $employee)->exists()) {
            throw ValidationException::withMessages(['employee_id' => 'Select an active Finance employee from branch 001.']);
        }
        $branches = array_values(array_unique(array_map('trim', $data['branches'])));
        if (LBBranch::whereIn('BrCode', $branches)->count() !== count($branches)) {
            throw ValidationException::withMessages(['branches' => 'One or more selected branches do not exist.']);
        }
        DB::connection('tfinance')->transaction(function () use ($employee, $branches, $data) {
            $table = DB::connection('tfinance')->table('trea_approver_branches');
            $table->where('module', $data['module'])->where('employee_id', $employee)->delete();
            foreach ($branches as $branch) {
                DB::connection('tfinance')->table('trea_approver_branches')->insert([
                    'module' => $data['module'], 'employee_id' => $employee, 'brcode' => $branch,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
        return response()->json(['message' => 'Approver branches saved.']);
    }
}
