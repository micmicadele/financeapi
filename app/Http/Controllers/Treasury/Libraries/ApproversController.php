<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\Treasury\Approvers;
use App\Models\Treasury\Modules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ApproversController extends Controller
{
    public function resultChecker($result)
    {
        if ($result && (!$result instanceof \Illuminate\Support\Collection || $result->count() > 0)) {
            return response()->json($result);
        }

        return response()->json(['message' => 'No Record Found'], 400);
    }

    public function rules()
    {
        return [
            'module_id' => 'required',
            'user_id' => 'required|array',
            // 'ordinal' => 'required|integer|min:1',
        ];
    }

    public function message()
    {
        return [
            'module_id.required' => 'Module is required',
            'user_id.required' => 'User is required',
            // 'ordinal.required' => 'Ordinal is required',
        ];
    }

    public function moduleRules()
    {
        return [
            'module_name' => 'required|max:255',
        ];
    }

    public function moduleMessage()
    {
        return [
            'module_name.required' => 'Module Name is required',
        ];
    }

    public function index()
    {
        $approvers = Approvers::with('module')
            ->orderBy('module_id')
            ->orderBy('ordinal')
            ->get();

        return $this->resultChecker($approvers);
    }

    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        try {
            $moduleId = is_array($request->module_id)
                ? ($request->module_id['id'] ?? null)
                : $request->module_id;

            if (!$moduleId) {
                return response()->json(['message' => 'Module is required'], 400);
            }

            $userIds = $request->user_id;


            DB::connection('tfinance')->transaction(function () use ($moduleId, $userIds) {
                Approvers::where('module_id', $moduleId)->delete();

                foreach ($userIds as $ordinal => $userId) {
                    Approvers::create([
                        'module_id' => $moduleId,
                        'user_id' => $userId,
                        'ordinal' => $ordinal,
                    ]);
                }
            });

            return response()->json(['message' => 'Approvers Saved Successfully',]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function show(string $id)
    {
        $approvers = Approvers::with('module')->where('module_id', $id)->get();

        $approversIds = [];
        if ($approvers->isEmpty()) {
            return response()->json([]);
        }
        foreach ($approvers as $approver) {
            $approversIds[] = $approver->user_id;
        }


        return $this->resultChecker($approversIds);
    }

    public function update(Request $request, string $id)
    {
        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $approver = Approvers::find($id);

        if ($approver) {
            $updated = $approver->update([
                'module_id' => $request->module_id,
                'user_id' => $request->user_id,
                'ordinal' => $request->ordinal,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Approver Updated Successfully', 'approver' => $approver]);
            }

            return response()->json(['message' => 'Error Updating'], 400);
        }

        return response()->json(['message' => 'Record Not Found'], 400);
    }

    public function destroy(string $id)
    {
        $approver = Approvers::find($id);

        if ($approver) {
            $deleted = $approver->delete();

            if ($deleted) {
                return response()->json(['message' => 'Approver Deleted Successfully']);
            }

            return response()->json(['message' => 'Error Deleting'], 400);
        }

        return response()->json(['message' => 'Record Not Found'], 400);
    }

    public function modules()
    {
        $modules = Modules::orderBy('module_name')->get();

        return $this->resultChecker($modules);
    }

    public function storeModule(Request $request)
    {
        $validate = Validator::make($request->all(), $this->moduleRules(), $this->moduleMessage());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $module = Modules::create([
            'module_name' => $request->module_name,
        ]);

        if ($module) {
            return response()->json(['message' => 'New Module Saved Successfully', 'module' => $module]);
        }

        return response()->json(['message' => 'Error Saving'], 400);
    }

    public function showModule(string $id)
    {
        $module = Modules::with('approvers')->find($id);

        return $this->resultChecker($module);
    }

    public function updateModule(Request $request, string $id)
    {
        $validate = Validator::make($request->all(), $this->moduleRules(), $this->moduleMessage());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $module = Modules::find($id);

        if ($module) {
            $updated = $module->update([
                'module_name' => $request->module_name,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Module Updated Successfully', 'module' => $module]);
            }

            return response()->json(['message' => 'Error Updating'], 400);
        }

        return response()->json(['message' => 'Record Not Found'], 400);
    }

    public function destroyModule(string $id)
    {
        $module = Modules::find($id);

        if ($module) {
            $deleted = $module->delete();

            if ($deleted) {
                return response()->json(['message' => 'Module Deleted Successfully']);
            }

            return response()->json(['message' => 'Error Deleting'], 400);
        }

        return response()->json(['message' => 'Record Not Found'], 400);
    }
}
