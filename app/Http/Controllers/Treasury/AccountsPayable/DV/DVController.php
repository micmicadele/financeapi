<?php

namespace App\Http\Controllers\Treasury\AccountsPayable\DV;

use App\Http\Controllers\Controller;
use App\Models\Admin\CertificationAcctEntry;
use App\Models\Finance\DVBody;
use App\Models\Finance\DVBodyDetail;
use App\Models\Finance\DvCheck;
use App\Models\Finance\DVHead;
use App\Models\Treasury\DVCheckData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DVController extends Controller
{
    //
    private $dateToday;

    public function __construct()
    {
        $this->dateToday = date('Y-m-d');
    }

    // CANCELLATION OF DV - API
    private $cancelRules = [
        'dvnumber' => 'required',
        'empid' => 'required',
        'brcode' => 'required',
    ];

    private $cancelMessages = [
        'dvnumber.required' => 'DV Number is required.',
        'empid.required' => 'Employee ID is required.',
        'brcode.required' => 'Branch Code is required.',
    ];

    public function cancelDV(Request $request)
    {
        $validation = Validator::make($request->all(), $this->cancelRules, $this->cancelMessages);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $cancelRem = $request->empid . [$this->dateToday];
        $dvnumber = str_pad(intval($request->dvnumber), 8, "0", STR_PAD_LEFT);

        //check if dv is posted
        $isPosted = DVCheckData::where('brcode', '=', $request->brcode)
            ->where('dvnumber', '=', $dvnumber)
            ->where('checkstatus', '!=', '5')
            ->first();

        if (!empty($isPosted)) {
            return response()->json(['message' => 'DV is not posted or already cancelled.'], 400);
        }

        $dvHead = DVHead::where('dvnumber', '=', $dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($dvHead)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        if (date('m', strtotime($dvHead->dvdate)) != date('m', strtotime($this->dateToday))) {
            return response()->json(['message' => 'DV can only be cancelled within the same month.'], 400);
        }

        try {
            DB::beginTransaction();

            DVHead::where('dvnumber', '=', $dvnumber)
                ->where('brcode', '=', $request->brcode)
                ->update([
                    'cancelled' => 1,
                    'canceldate' => $this->dateToday,
                    'edited' => $cancelRem,
                ]);

            //delete check data
            DVCheckData::where('brcode', '=', $request->brcode)
                ->where('dvnumber', '=', $dvnumber)
                ->where('checkstatus', '=', 5)
                ->delete();

            DB::commit();
            return response()->json(['message' => 'DV cancelled successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    // Certification
    private $certificationRules = [
        'certnumber' => 'required',
        'brcode' => 'required',
    ];

    private $certificationMessages = [
        'certnumber.required' => 'Cert Number is required.',
        'brcode.required' => 'Branch Code is required.',
    ];

    public function getCertificationAcctEntry(Request $request)
    {
        $validation = Validator::make($request->all(), $this->certificationRules, $this->certificationMessages);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $certification = CertificationAcctEntry::where('certnumber', '=', $request->certnumber)
            ->where('brcode', '=', $request->brcode)
            ->orderBy('acctcode')
            ->orderBy('acctname')
            ->get();

        if (count($certification) == 0) {
            return response()->json(['message' => 'No Data Found.'], 404);
        }

        return response()->json($certification, 200);
    }

    public function updateCertificationAccountingEntries(Request $request)
    {
        $validation = Validator::make($request->all(), $this->certificationRules, $this->certificationMessages);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        if (round(floatval($request->totalDebit), 2) != round(floatval($request->totalCredit), 2)) {
            return response()->json(['message' => 'Total Debit and Total Credit must be equal.'], 400);
        }

        DB::beginTransaction();
        try {

            //delete existing certification entries
            CertificationAcctEntry::where('certnumber', '=', $request->certnumber)
                ->where('brcode', '=', $request->brcode)
                ->delete();

            foreach ($request->newEntries as $entries) {
                CertificationAcctEntry::create((array) $entries);
            }

            DB::commit();
            return response()->json(['message' => 'Certification Accounting Entries updated successfully.'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    //print dv
    public function printDV(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $dv = DVHead::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        if (is_null($dv->dateprinted) || empty($dv->dateprinted)) {
            $dv->update([
                'dateprinted' => date("F j, Y - h:i:s A")
            ]);
        }

        $header = (object) [
            'dvnumber' => str_pad(intval($dv->dvnumber), 8, "0", STR_PAD_LEFT),
            'dvtransmital' => "TRANSMIT TO: " . (isset(explode("-", $dv->dvtransmital)[1]) ? trim(explode("-", $dv->dvtransmital)[1]) : trim($dv->dvtransmital)),
            'payee' => intval($dv->cancelled) > 0 ? 'C A N C E L L E D' : trim($dv->payee),
            'CheckName' => '',
            'CheckNumber' => '',
            'CheckDate' => '',
            'CheckBank' => '',
            'remi' => trim($dv->remarks) != '' ? 'Head Office' : ''
        ];

        if (trim($dv->refnumber) != '') {
            $dv->particulars .= ", Reference No. " . trim($dv->refnumber);
        }

        $payee = $header->CheckName = trim($dv->payee);
        $paypos = stripos($payee, "[");

        if ($paypos > 0 && intval($dv->cancelled) == 0) {
            $header->payee = substr($payee, 0, $paypos);
        }

        $body = DVBody::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->get();

        $bodyDetail = DVBodyDetail::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->get();

        if (intval($dv->posted) != 1) {
            //body
            foreach ($body as &$dvBody) {
                $uid = $dvBody->uniqueid;
                $debit = 0;
                $credit = 0;

                if (floatval($dvBody->debit) > 0) {
                    $debit = abs(floatval($dvBody->debit));
                }

                if (floatval($dvBody->credit) > 0) {
                    $credit = abs(floatval($dvBody->credit));
                }

                if ($debit > 0 || $credit > 0) {
                    $dvBody->debit = $debit;
                    $dvBody->credit = $credit;
                    DVBody::where('dvnumber', '=', $request->dvnumber)
                        ->where('brcode', '=', $request->brcode)
                        ->where('uniqueid', '=', $uid)
                        ->update([
                            'debit' => $debit,
                            'credit' => $credit,
                        ]);
                }
            }

            //body detail
            foreach ($bodyDetail as &$dvBodyDetail) {
                $uid = $dvBodyDetail->uid;
                $debit = 0;
                $credit = 0;

                if (floatval($dvBodyDetail->debit) > 0) {
                    $debit = abs(floatval($dvBodyDetail->debit));
                }

                if (floatval($dvBodyDetail->credit) > 0) {
                    $credit = abs(floatval($dvBodyDetail->credit));
                }

                if ($debit > 0 || $credit > 0) {
                    $dvBodyDetail->debit = $debit;
                    $dvBodyDetail->credit = $credit;
                    DVBodyDetail::where('dvnumber', '=', $request->dvnumber)
                        ->where('brcode', '=', $request->brcode)
                        ->where('uid', '=', $uid)
                        ->update([
                            'debit' => $debit,
                            'credit' => $credit,
                        ]);
                }
            }
        }

        //if posted straight here
        $checkDetails = DvCheck::selectRaw('checknumber, bankname, checkdate')
            ->where('brcode', '=', $request->brcode)
            ->where('dvnumber', '=', $request->dvnumber)
            ->get();

        foreach ($checkDetails as $chck) {

            if (empty($obpchkno)) {
                $obpchkno = trim($chck->checknumber);
            } else {
                $obpchkno .= " | " . trim($chck->checknumber);
            }
            if (empty($obpchkdate)) {
                $obpchkdate = date("M d, Y", strtotime($chck->checkdate));
            } else {
                $obpchkdate .= " | " . date("M d, Y", strtotime($chck->checkdate));
            }
            if (empty($obpchkbank)) {
                $obpchkbank = trim($chck->bankname);
            } else {
                $obpchkbank .= " | " . trim($chck->bankname);
            }
        }

        $signatories = [
            'preparedby' => trim(strtoupper($dv->preparedby)),
            'checkedby' => trim(strtoupper($dv->checkedby)),
            'auditedby' => trim(strtoupper($dv->auditedby)),
            'recommendapp' => trim(strtoupper($dv->recommendapp)),
            'approvedby' => trim(strtoupper($dv->approvedby))
        ];

        return response()->json([$dv, $header, $signatories], 200);
    }

    public function printDetailedDV(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        $dv = DVHead::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }

        //all codes
        $codes = DVBodyDetail::select(
            'acctcode',
            'acctname',
            'taxpayer',
            'gross',
            'debit',
            'credit',
            DB::raw("CASE when atc_code <> '' then CONCAT(details, ' [', atc_code, ']') else details end as detail")
        )
            ->where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->orderBy('acctcode')
            ->get();

        return response()->json([$dv, $codes], 200);
    }

    public function print2307(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'dvnumber' => 'required',
            'brcode' => 'required',
        ]);

        if ($validation->fails()) {
            return response()->json(['errors' => $validation->errors()], 422);
        }

        // if ($request->dvnumber == '00000000') {
        //     $xpayeename = trim($request->payeename);
        //     $arrpayeename = explode('[', $xpayeename);
        //     $payeename = trim($arrpayeename[0]);


        //     $query = DVHead::where('cancelled', '=', 0)
        //         ->where('brcode', '=', $request->brcode);

        //     $query->where('payee', 'like', '%' . $payeename . '%')
        //         ->whereBetween('dvdate', [$request->from, $request->to]);
        // }

        $dv = DVHead::where('dvnumber', '=', $request->dvnumber)
            ->where('brcode', '=', $request->brcode)
            ->where('cancelled', '=', 0)
            ->first();

        if (empty($dv)) {
            return response()->json(['message' => 'DV not found.'], 404);
        }
    }
}
