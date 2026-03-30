<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Libraries\Finance\CentralCOA;
use App\Models\Libraries\Finance\TaxPayers;
use App\Models\Libraries\PIS\LBBranch;
use Illuminate\Http\Request;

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
}
