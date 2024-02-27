<?php

namespace App\Http\Controllers\Treasury\Libraries;

use App\Http\Controllers\Controller;
use App\Models\BankList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BankLibraryController extends Controller
{

    public function resultChecker($result)
    {

        if ($result != null) {
            if (is_object($result)) {
                if (!empty(get_object_vars($result))) {
                    return response()->json($result);
                } elseif (count($result) > 0) {
                    // If $result is an array and it's not empty, you can return it here.
                    return response()->json($result);
                } else {
                    return response()->json(["message" => "No Record Found"], 400);
                }
            }
        }
        // If $result is null, an empty array, or an empty object, return "No Record Found."
        return response()->json(["message" => "No Record Found"], 400);
    }

    public function rules()
    {
        return [
            'bankname' => 'required|max:255',
            'bankinitial' => 'required|max:255',
        ];
    }

    public function message()
    {
        return [
            'bankname.required' => 'Bank Name is required',
            'bankinitial.required' => 'Bank Inital is required',
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $banks = BankList::all();

        // $banks = BankList::select()
        //     ->join('lbBranch', 'lbBranch.BrCode','=','')
        //     ->get();

        return $this->resultChecker($banks);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //

        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $bank = BankList::create([
            'bankname' => $request->bankname,
            'bankinitial' => $request->bankinitial,
        ]);

        if ($bank) {
            return response()->json(['message' => 'New Bank Saved Succesfully']);
        }
        return response()->json(['message' => 'Error Saving'], 400);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $bank = BankList::find($id);
        return $this->resultChecker($bank);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //

        $validate = Validator::make($request->all(), $this->rules(), $this->message());

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        $banks = BankList::find($id);
        if ($banks) {
            $updated = $banks->update([
                'bankname' => $request->bankname,
                'bankinitial' => $request->bankinitial,
            ]);

            if ($updated) {
                return response()->json(['message' => 'Bank Updated Succesfully']);
            }
            return response()->json(['message' => 'Error Updating'], 400);
        }
        return response()->json(['message' => 'Record Not Found'], 400);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
