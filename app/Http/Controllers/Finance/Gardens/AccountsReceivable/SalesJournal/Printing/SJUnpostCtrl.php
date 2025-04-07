<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Printing;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\SalesJournal\Helpers\UtilitiesCtrl;
use App\Http\Controllers\Helpers\DateHelperCtrl;
use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Finance\SalesJournalEntry;
use App\Models\Finance\SalesJournalHead;
use App\Models\Finance\SalesJournalJv;
use App\Models\Finance\SalesJournalLot;
use App\Models\Finance\SalesJournalTrivantage;
use App\Models\Finance\tJvDvAr;
use App\Models\Finance\tJvDvBody;
use App\Models\Finance\tJvDvBodyDetail;
use App\Models\Finance\tJvDvHead;
use App\Models\Libraries\PIS\LBBranch;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\MockObject\Stub\ReturnReference;
use PHPUnit\Framework\MockObject\Stub\ReturnStub;


final class SJUnpostCtrl
{
    public function Unpost($date_from, $date_to, $branch_code, $UserID)
    {
        set_time_limit(0);
        $helper = new UtilitiesCtrl();
        $libraries = new LibrariesCtrl();

        //-- Details
        $details = $helper->fetchDateDetails($date_from, $date_to);

        $no_data = $this->checkData($details, $branch_code);

        if ($no_data) {
            return $no_data;
        }

        $jv_number = SalesJournalJv::where('brcode', $branch_code)
            ->where('date1', $details->date1)
            ->where('date2', $details->date2)
            ->select('jvnumber')
            ->first();

        ///-- JV NUMBER
        if (!empty($jv_number)) {
            try {
                tJvDvHead::where('brcode', $branch_code)
                    ->where('jvnumber', $jv_number)
                    ->first()
                    ->delete();
                DB::commit();
            } catch (QueryException $e) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'error' . $e->getMessage(),
                ]);
            }
        }

        ///-- SJ SUM
        try {
            $data = SalesJournalEntry::where('brcode', $branch_code)
                ->where('date1', $details->date1)
                ->where('date2', $details->date2)
                ->first();
            if (!empty($data)) {
                $data->delete();
                DB::commit();
            }
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }

        ///-- JVDV
        try {
            $data = tJvDvBody::where('brcode', $branch_code)
                ->where('jvnumber', $jv_number)
                ->first();
            if (!empty($data)) {
                $data->delete();
                DB::commit();
            }
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }

        ///-- JVDVBODY
        try {
            $data = tJvDvBodyDetail::where('brcode', $branch_code)
                ->where('jvnumber', $jv_number)
                ->first();
            if (!empty($data)) {
                $data->delete();
            }
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }

        ///-- JVDVAR
        try {
            $data = tJvDvAr::where('brcode', $branch_code)
                ->where('jvnumber', $jv_number)
                ->first();
            if (!empty($data)) {
                $data->delete();
            }
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }


        ///-- UNPOST
        try {
            $data = SalesJournalHead::where('brcode', $branch_code)
                ->whereBetween('contdate', [$details->date1, $details->date2])
                ->get();

            if ($data->isNotEmpty()) {
                $data = SalesJournalHead::where('brcode', $branch_code)
                    ->whereBetween('contdate', [$details->date1, $details->date2])
                    ->update(['posted' => 0]);
                DB::commit();
            }
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'error' . $e->getMessage(),
            ]);
        }
    }
    public function checkData($details, $branch_code)
    {
        $no_data = SalesJournalHead::where('brcode', $branch_code)
            ->whereBetween('contdate', [$details->date1, $details->date2])
            ->first();

        if (empty($no_data)) {
            return response()->json(['message' => "NOTICE: No data found!"], 400);
        }
    }
}
