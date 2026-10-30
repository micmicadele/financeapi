<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use App\Models\Treasury\CheckBook;
use App\Models\Utils\AttachedDocuments;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVHelperCtrl extends Controller
{
    //
    public function getDVNumber($brcode)
    {
        $dvNumber = DVHead::where('brcode', '=', $brcode)
            ->max('dvnumber');

        return $dvNumber ? $dvNumber + 1 : 1;
    }

    public function fetchTaxPayerDetails($tin, $payee = null)
    {
        $backupTin = explode("[", $payee);
        $checktin = isset($backupTin[1]) ? substr(str_replace("]", "", $backupTin[1]), 0, 14) : '';

        $taxpayerDetails = TaxPayers::selectRaw("CONCAT(LastName,', ',FirstName,', ',MiddleName) as WNAME, RegName, CONCAT(Address1,' ',Address2) as Address, Individual, zipcode")
            ->where('TIN', '=', trim($tin))
            ->where('status', '=', 0)
            ->first();

        if (!empty($taxpayerDetails)) {
            if (intval($taxpayerDetails->Individual) === 1) {
                $taxpayerDetails->RegName = $taxpayerDetails->WNAME;
            } else {
                $registeredName = explode("[", $taxpayerDetails->RegName);
                $taxpayerDetails->RegName = trim($registeredName[0]);
            }
        } else {
            $taxpayerDetails = TaxPayers::selectRaw("CONCAT(LastName,', ',FirstName,', ',MiddleName) as WNAME, RegName, CONCAT(Address1,' ',Address2) as Address, Individual, zipcode")
                ->where('TIN', '=', trim($checktin))
                ->where('status', '=', 0)
                ->first();

            if (intval($taxpayerDetails->Individual) === 1) {
                $taxpayerDetails->RegName = $taxpayerDetails->WNAME;
            } else {
                $registeredName = explode("[", $taxpayerDetails->RegName);
                $taxpayerDetails->RegName = trim($registeredName[0]);
            }
        }

        return $taxpayerDetails ?? (object) ['WNAME' => '', 'RegName' => '', 'Address' => '', 'Individual' => 0, 'zipcode' => ''];
    }

    public function fetchBranchDetails($brcode)
    {
        if ($brcode == '002') {
            $brcode = '001';
        } else if ($brcode == '018' || $brcode == '019') {
            $brcode = '004';
        }

        $branchDetails = LBBranch::selectRaw("BusName as RegName, Add1 as Address, CONCAT(wtTin, wtbrcode) AS TIN")
            ->where('BrCode', '=', $brcode)
            ->first();

        if ($brcode == '004') {
            $secondaryDetails = LBBranch::selectRaw("Add1 as Address")
                ->where('BrCode', '=', '001')
                ->first();

            $branchDetails->Address = $secondaryDetails->Address;
        }

        return $branchDetails ?? (object) ['RegName' => '', 'Address' => '', 'TIN' => '', 'zipcode' => ''];
    }

    public function uploadDocument(Request $request)
    {
        $validation = Validator::make(
            $request->all(),
            [
                'branch_code' => 'required',
                'reference_document' => 'required',
                'reference_number' => 'required',
                'data' => 'required',
            ],
            [
                'branch_code.required' => 'Invalid branch code found, please try again.',
                'reference_document.required' => 'Could not find reference document.',
                'reference_number.required' => 'Could not find reference document.',
                'data.required' => 'Please add at least (1) document.'
            ]
        );

        if ($validation->fails()) {
            return response()->json([
                'message' => $validation->errors()->first()
            ], 422);
        }

        $details = json_decode($request->data, true);

        // Validate that every detail has an attachment
        foreach ($details as $detail) {

            $index = $detail['index'];
            $docNo = $detail['DocNo'];
            $docType = $detail['document_type'];

            $file = $request->file("attachments." . $index);

            if (!$file) {
                return response()->json([
                    'message' => "Please upload an attachment for Ref#{$docType}"
                ], 422);
            }
        }

        $emp = DVHead::where('brcode', $request->branch_code)
            ->where($request->reference_number)
            ->where('cancelled', 0)
            ->first();

        if (!$emp) {

            return response()->json([
                'message' => 'Employee not found, please double check and try again!'
            ], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {
            foreach ($details as $detail) {

                $index = $detail['index'];

                $file = $request->file("attachments." . $index);

                $fileName = '';

                if ($file) {
                    $name = $request->document_type
                        . '-' . $request->reference_document
                        . '-' . $request->reference_number
                        . '-' . $request->branch_code
                        . '=' . $index;

                    $fileName = $this->savePhoto($file, $name);
                }

                AttachedDocuments::create((array) [
                    'branch_code' => $request->branch_code,
                    'document_type' => $request->document_type,
                    'reference_document' => $request->reference_document,
                    'reference_number' => $request->reference_number,
                    'file_name' => $fileName,
                ]);
            }

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'message' => 'Successfully uploaded the documents.'
            ], 200);
        } catch (QueryException | Exception $e) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function savePhoto($file, string $name): string
    {
        $filename = $name . '.' . $file->getClientOriginalExtension();

        $file->storeAs('public/attachments', $filename);

        return $filename;
    }

    public function extractCheckingAccounts(Request $request)
    {
        $accounts = CheckBook::select('BankName', 'AcctCode')
            ->where('BrCode', $request?->brcode)
            ->whereNotNull('AcctCode')
            ->distinct()
            ->orderBy('BankName', 'asc')
            ->get();

        return response()->json($accounts);
    }
}
