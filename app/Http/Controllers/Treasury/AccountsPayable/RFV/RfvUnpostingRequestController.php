<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\RFV;

use App\Http\Controllers\Controller;
use App\Models\Finance\Gardens\AccountsPayable\RFVHead;
use App\Models\Treasury\JvHead;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Libraries\PIS\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RfvUnpostingRequestController extends Controller
{
    private function requests()
    {
        return DB::connection('tfinance')->table('trea_tbl_rfv_unposting_requests');
    }

    private function assignedBranches(string $employee)
    {
        return DB::connection('tfinance')->table('trea_approver_branches')->where('module', 'rfv')
            ->where('employee_id', trim($employee))->pluck('brcode')->map(fn ($code) => trim($code));
    }

    private function eligible($rfv): void
    {
        if (!$rfv) abort(404, 'RFV not found.');
        if ((int) $rfv->posted !== 1 || (int) $rfv->cancelled !== 0) {
            throw ValidationException::withMessages(['rfvnum' => 'Only posted, non-cancelled RFVs can be requested for unposting.']);
        }
        $date = Carbon::parse(str_replace([':AM', ':PM'], '', $rfv->rfvdate), 'Asia/Manila');
        if ($date->format('Y-m') !== Carbon::now('Asia/Manila')->format('Y-m')) {
            throw ValidationException::withMessages(['rfvnum' => 'Only RFVs dated in the current month can be unposted.']);
        }
    }

    public function index(Request $request)
    {
        $request->validate(['approver_id' => 'required|string|max:30']);
        $employee = (string) ($request->user()?->EmpId ?? $request->approver_id);
        $branches = $this->assignedBranches($employee);
        $requests = $this->requests()->whereIn('brcode', $branches)->where('status', 'pending')->orderBy('created_at')->get();
        $branchNames = $requests->isEmpty() ? collect() : LBBranch::whereIn('BrCode', $requests->pluck('brcode')->unique())
            ->get(['BrCode', 'BrLoc'])->mapWithKeys(fn ($branch) => [trim($branch->BrCode) => trim($branch->BrLoc)]);
        $requesterNames = $requests->isEmpty() ? collect() : Employee::whereIn('EmpID', $requests->pluck('requested_by')->unique())
            ->get(['EmpID', 'Fname', 'Mname', 'Lname'])->mapWithKeys(fn ($person) => [
                trim((string) $person->EmpID) => implode(' ', array_filter([
                    trim($person->Fname ?? ''), trim($person->Mname ?? ''), trim($person->Lname ?? ''),
                ])),
            ]);
        $requests->each(function ($item) use ($branchNames, $requesterNames) {
            $item->branch_name = $branchNames->get(trim($item->brcode), 'Unknown branch');
            $item->requested_by_name = $requesterNames->get(trim((string) $item->requested_by)) ?: 'Unknown employee';
        });
        return response()->json([
            'can_approve' => $branches->isNotEmpty(),
            'requests' => $requests,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'brcode' => 'required|string|max:10', 'rfvnum' => 'required|string|max:30',
            'requested_by' => 'required|string|max:30', 'reason' => 'required|string|max:2000',
        ]);
        $data['brcode'] = trim($data['brcode']);
        $data['rfvnum'] = trim($data['rfvnum']);
        $data['reason'] = trim($data['reason']);
        if ($data['reason'] === '') throw ValidationException::withMessages(['reason' => 'A reason is required.']);
        $data['requested_by'] = (string) ($request->user()?->EmpId ?? $data['requested_by']);

        return DB::connection('tfinance')->transaction(function () use ($data) {
            $rfv = RFVHead::where('brcode', $data['brcode'])->where('rfvnum', $data['rfvnum'])->lockForUpdate()->first();
            $this->eligible($rfv);
            if ($this->requests()->where('brcode', $data['brcode'])->where('rfvnum', $data['rfvnum'])->where('status', 'pending')->exists()) {
                abort(409, 'A pending unposting request already exists for this RFV.');
            }
            $requestedAt = Carbon::now('Asia/Manila');
            $id = $this->requests()->insertGetId($data + ['status' => 'pending', 'created_at' => $requestedAt, 'updated_at' => $requestedAt]);
            return response()->json(['id' => $id, 'message' => 'RFV unposting request submitted for approval.'], 201);
        });
    }

    public function decide(Request $request, string $id)
    {
        $data = $request->validate([
            'processed_by' => 'required|string|max:30', 'decision' => 'required|in:approved,disapproved',
            'reason' => 'required_if:decision,disapproved|nullable|string|max:2000',
        ]);
        $employee = (string) ($request->user()?->EmpId ?? $data['processed_by']);
        abort_if($this->assignedBranches($employee)->isEmpty(), 403, 'Only RFV approvers may process these requests.');

        return DB::connection('tfinance')->transaction(function () use ($data, $employee, $id) {
            $approval = $this->requests()->where('id', $id)->lockForUpdate()->first();
            abort_unless($approval, 404, 'Request not found.');
            abort_unless($this->assignedBranches($employee)->contains(trim($approval->brcode)), 403, 'This branch is not assigned to you for RFV approval.');
            abort_unless($approval->status === 'pending', 409, 'This request has already been processed.');
            if ($data['decision'] === 'approved') {
                $query = RFVHead::where('brcode', $approval->brcode)->where('rfvnum', $approval->rfvnum);
                $this->eligible((clone $query)->lockForUpdate()->first());
                $query->update(['posted' => 0, 'rrfnum' => 0]);
                // RFV posting also posts the associated treasury JVs.
                JvHead::where('brcode', $approval->brcode)->where('rfvnum', $approval->rfvnum)
                    ->where('cancelled', 0)->update(['posted' => 0]);
            }
            $processedAt = Carbon::now('Asia/Manila');
            $this->requests()->where('id', $id)->update([
                'status' => $data['decision'], 'processed_by' => $employee,
                'decision_reason' => $data['reason'] ?? null, 'processed_at' => $processedAt, 'updated_at' => $processedAt,
            ]);
            return response()->json(['message' => 'RFV unposting request ' . $data['decision'] . '.']);
        });
    }
}
