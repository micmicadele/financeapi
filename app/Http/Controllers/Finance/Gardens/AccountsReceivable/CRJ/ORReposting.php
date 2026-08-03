<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use App\Http\Controllers\Controller;
use App\Models\Accounting\ArPenalty;
use App\Models\JuansLife\ArMaster;
use App\Models\JuansLife\JuansLife;
use App\Models\JuansLife\PNPA;
use App\Models\JuansLife\SlBody;
use App\Models\Finance\tJvDvHead;
use App\Models\OrDetail;
use App\Models\OrDetailAr;
use App\Models\OrDetailPen;
use App\Models\OrMast;
use App\Models\PartPay;
use App\Models\SLHead;
use App\Models\SLSandries;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * OR reposting / repair (see docs/or-posting-vs-crj-repost.md). A standalone controller in
 * Finance/CRJ that owns its own copy of the OR-posting construction logic, evolved into a
 * full unpost+rebuild repost of already-posted ORs. This is the CRJ page's repost action —
 * triggered when extraction flags imbalanced ORs — replacing the old surgical repair
 * (CashReceiptsJournalCtrl::repostImbalancedOrs, since removed).
 *
 * Starting point: a verbatim copy of PaymentPostingController::orPosting/contractPayments and
 * their helpers. PaymentPostingController is left untouched and still serves api/or/posting.
 */
class ORReposting extends Controller
{
    private const PENALTY_ACCT_CODE = '400 400-05';

    /**
     * Mirrors the JV guard the old repostImbalancedOrs used: an OR's period is derived from
     * its own RefDate (this endpoint reposts a selected batch of ORs, not a whole period, so
     * there is no separate month/year input to validate against). Returns a skip reason if
     * the period's JV is already posted, or null if repost is safe.
     */
    private function jvPostedGuardMessage(string $BrCode, string $orDate): ?string
    {
        $ym = Carbon::parse($orDate)->format('Y-m');
        $jvno1 = $ym . '-01';
        $jvno2 = $ym . '-03';

        if (tJvDvHead::where('brcode', $BrCode)->whereIn('jvnumber', [$jvno1, $jvno2])->exists()) {
            return "JV # $jvno1 / $jvno2 already posted — unpost before reposting ORs.";
        }

        return null;
    }

    /**
     * Reverse the side effects of contractPayments/insertSLBody for one posted OR, so it can
     * be rebuilt: delete its tSlBody row, delete its tSlSundries rows, restore any tArPenalty
     * rows it paid (via its tOrDetailPen receipts, matched by PenId — see getPenalty) and
     * remove those receipts, restore the tArMaster installment(s) it paid back to Balance=MI
     * (via its tOrDetailAr receipts, matched by DueDate — NOT by any ORNumber stamp, which the
     * real posting system never populates) and remove those receipts, reset tPartPay, and unset
     * tOrMast.Posted/Cancelled/OrNoApplied. Ported from upost.txt. ORs posted before the
     * tOrDetailPen/tOrDetailAr receipt-writing existed have no receipts for either side — see
     * hadPenaltyLine().
     */
    private function unpostOr(array $orContent, string $BrCode): void
    {
        $orNumber       = trim($orContent['OrNumber']);
        $orSource       = trim($orContent['OrSource']);
        $contractNumber = trim($orContent['RefNumber']);
        $orDate         = substr($orContent['RefDate'], 0, 10);

        SlBody::where('ContractNumber', $contractNumber)
            ->where('RefDoc', 'OR')
            ->where('RefNumber', $orNumber)
            ->delete();

        SLSandries::where('ContractNumber', $contractNumber)
            ->where('RefNumber', $orNumber)
            ->where('TransType', 'OR')
            ->delete();

        // Restore any penalties this OR's original posting stamped (see getPenalty), then
        // clear the stamp rows so the upcoming rebuild re-stamps fresh ones of its own.
        // upost.txt L83-101: for each tOrDetailPen row, tArPenalty SET Balance=AmtPaid.
        // Matched by PenId (= ArPenalty.UniqueId, set in getPenalty) rather than PenDate:
        // multiple penalties routinely share the same PenDate (e.g. all generated on the same
        // billing cycle), so a date-only match would restore every same-date row to whichever
        // stamp's AmtPaid happened to apply last, corrupting the others.
        $penaltyStamps = OrDetailPen::where('ContractNum', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->get();

        foreach ($penaltyStamps as $stamp) {
            ArPenalty::where('ContractNumber', $contractNumber)
                ->where('UniqueId', $stamp->PenId)
                ->update(['Balance' => $stamp->AmtPaid]);
        }

        OrDetailPen::where('ContractNum', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->delete();

        // Restore each installment this OR paid, matched by ContractNumber+DueDate exactly
        // like upost.txt's "UPDATE tArMaster SET Balance=Mi WHERE ContractNumber=.. AND
        // DueDate=.." (upost.txt L65-82) — NOT by an ArMaster.ORNumber stamp. Verified live:
        // the real posting system never populates that stamp (already-paid installment rows
        // show Balance=0 with ORNumber blank), so a stamp-based restore silently restores
        // nothing and the rebuild misattributes a multi-month catch-up payment to the wrong
        // month(s) — confirmed by a live recalibrate test producing an 8,000+ discrepancy.
        // tOrDetailAr is the reliable record of exactly which installment(s) this OR paid.
        $arReceipts = OrDetailAr::where('ContractNum', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->get();

        foreach ($arReceipts as $receipt) {
            ArMaster::where('ContractNumber', $contractNumber)
                ->whereDate('DueDate', $receipt->DueDate)
                ->update([
                    'Balance'       => DB::raw('MI'),
                    'ORNumber'      => null,
                    'ORDate'        => null,
                    'RefNumber'     => null,
                    'RefDoc'        => null,
                    'MiMonth'       => null,
                    'InstNo'        => null,
                    'CashInBank'    => null,
                    'ContRecLot'    => null,
                    'ContRecPlan'   => null,
                    'IntIncLot'     => null,
                    'IntIncPlan'    => null,
                    'OB'            => null,
                    'RunBal'        => null,
                    'PostDate'      => null,
                    'InsurancePrem' => null,
                    'RunBalTriv'    => null,
                    'OBTriv'        => null,
                ]);
        }

        OrDetailAr::where('ContractNum', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->delete();

        // tPartPay reset (upost.txt L108-116): remove this OR's own partial-payment
        // applications, and un-apply any partial payments this OR consumed on its OR date.
        PartPay::where('ContractNumber', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->delete();

        PartPay::where('ContractNumber', $contractNumber)
            ->whereDate('DateApplied', $orDate)
            ->update(['Applied' => 0, 'DateApplied' => null]);

        // upost.txt L42: reset the OR header — uncancel + clear OrNoApplied, so the rebuild
        // re-posts a clean, active OR.
        OrMast::where('OrSource', $orSource)
            ->where('OrNumber', $orNumber)
            ->update(['Posted' => 0, 'Cancelled' => 0, 'OrNoApplied' => '']);
    }

    /**
     * Guards against rebuilding off a stale running balance: contractPayments always chains
     * off the contract's most recent tSlBody row (see $slbody1 in contractPayments), so
     * reposting anything but the latest posted OR for that contract would corrupt the ledger.
     */
    private function isLatestPosting(string $contractNumber, string $orNumber): bool
    {
        $latest = SlBody::where('ContractNumber', $contractNumber)
            ->orderBy('UniqueId', 'DESC')
            ->orderBy('RefDate', 'DESC')
            ->first();

        if (!$latest) {
            return true;
        }

        return trim((string) $latest->RefDoc) === 'OR' && trim((string) $latest->RefNumber) === $orNumber;
    }

    /**
     * tArPenalty rows carry no OR reference (getPenalty zeroes by ContractNumber+PenDate only),
     * so a penalty this OR consumed cannot be distinguished from one a different OR consumed —
     * unpostOr() cannot safely restore tArPenalty, and rebuild will not reconstruct this line.
     * Used to flag such ORs for manual review instead of silently dropping the penalty.
     */
    private function hadPenaltyLine(string $contractNumber, string $orNumber): bool
    {
        return SLSandries::where('ContractNumber', $contractNumber)
            ->where('RefNumber', $orNumber)
            ->where('TransType', 'OR')
            ->where('AcctCode', self::PENALTY_ACCT_CODE)
            ->exists();
    }

    /**
     * Compute a tSlBody row's double-entry balance for one OR: total debit
     * (CashInBank + sum of AcctCode debits) vs total credit (receivable columns + sum of
     * AcctCode credits). Returns [debit, credit, difference] rounded to cents. Used to verify
     * a recalibrate actually balanced before committing it.
     */
    private function slBodyBalance(string $contractNumber, string $orNumber): array
    {
        $row = SlBody::where('ContractNumber', $contractNumber)
            ->where('RefDoc', 'OR')
            ->where('RefNumber', $orNumber)
            ->first();

        if (!$row) {
            return ['debit' => 0.0, 'credit' => 0.0, 'difference' => 0.0];
        }

        // Legacy/production-posted rows delimit multi-line fields with \r; rows freshly
        // written by contractPayments/insertSLBody use \n instead. Split on either so both
        // read correctly — splitting on only one silently truncates the other at its first
        // line, under-counting everything after it.
        $sumLines = function ($value): float {
            $sum = 0.0;
            foreach (preg_split('/[\r\n]+/', (string) $value) as $part) {
                $sum += (float) str_replace(',', '', trim($part));
            }
            return $sum;
        };

        $debit  = $sumLines($row->CashInBank) + $sumLines($row->Debit);
        $credit = $sumLines($row->ContRecLot) + $sumLines($row->ContRecPlan)
            + $sumLines($row->IntIncLot) + $sumLines($row->IntIncPlan) + $sumLines($row->Credit);

        $debit  = round($debit, 2);
        $credit = round($credit, 2);

        return ['debit' => $debit, 'credit' => $credit, 'difference' => round($debit - $credit, 2)];
    }

    /**
     * Recalibrate ONE imbalanced OR: unpost it, then rebuild it via contractPayments (the
     * posting truth), and verify the rebuilt tSlBody balances. Commits only if it balanced;
     * otherwise rolls back the whole thing — the OR is left EXACTLY as it was — and reports the
     * before/after figures so the UI can show old vs new. Never leaves an OR worse than before.
     * Request body only needs { ornumber, orsource } — the same fields the imbalance-popup rows
     * already carry (see CashReceiptJournalCtrl's balance_errors). Everything contractPayments
     * needs (RefDate/RefDoc/RefNumber/Cash) is looked up fresh from tOrMast, the reliable source,
     * rather than trusted from the client.
     */
    public function recalibrate(Request $request)
    {
        $user = Auth::user();
        // The OR's own branch (not the caller's session branch) — the frontend always sends this,
        // since a user can recalibrate ORs for any branch they're authorized to work in. Falls
        // back to the authenticated user's branch only if the request omits it.
        $requestBrCode = trim((string) $request->input('brcode', ''));
        $BrCode = $requestBrCode !== '' ? $requestBrCode : trim((string) ($user?->BrCode ?? ''));

        $orNumber = trim($request->input('ornumber', $request->input('OrNumber', '')));
        $orSource = trim($request->input('orsource', $request->input('OrSource', '')));

        if ($orNumber === '' || $orSource === '') {
            return response()->json(['message' => 'ornumber and orsource are required.'], 400);
        }

        $orMast = OrMast::where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->first();

        if (!$orMast) {
            return response()->json(['message' => "OR $orSource-$orNumber not found."], 404);
        }

        $contractNumber = trim($orMast->RefNumber);
        $orDate         = substr((string) $orMast->OrDate, 0, 10);

        if ($contractNumber === '' || $orDate === '') {
            return response()->json(['message' => 'OR is missing a contract number or date — cannot recalibrate.'], 400);
        }

        if (intval($orMast->RefDoc) !== 4) {
            return response()->json(['message' => 'Only contract payments (RefDoc 4) can be recalibrated.'], 400);
        }

        $orContent = [
            'OrNumber'  => $orNumber,
            'OrSource'  => $orSource,
            'RefNumber' => $contractNumber,
            'RefDate'   => $orDate,
            'RefDoc'    => 4,
            'Cash'      => round(
                (float) $orMast->Amount + (float) $orMast->ChkAmount + (float) $orMast->CARDAMOUNT,
                2
            ),
        ];

        if ($reason = $this->jvPostedGuardMessage($BrCode, $orDate)) {
            return response()->json(['message' => $reason], 409);
        }

        if (!$this->isLatestPosting($contractNumber, $orNumber)) {
            return response()->json(['message' => 'Not the latest posting for this contract — cannot recalibrate safely.'], 409);
        }

        $before = $this->slBodyBalance($contractNumber, $orNumber);
        $hadPenalty = $this->hadPenaltyLine($contractNumber, $orNumber);
        $penaltyRestorable = OrDetailPen::where('ContractNum', $contractNumber)
            ->where('OrNumber', $orNumber)
            ->where('OrSource', $orSource)
            ->exists();

        $db = DB::connection('tfinance');
        $db->beginTransaction();

        try {
            $this->unpostOr($orContent, $BrCode);
            $this->contractPayments($orContent, $BrCode);

            $after = $this->slBodyBalance($contractNumber, $orNumber);

            if ($after['difference'] != 0.0) {
                $db->rollBack();

                return response()->json([
                    'status' => 'still_imbalanced',
                    'message' => 'Recalibrate did not balance this OR — no changes were made.'
                        . ($hadPenalty && !$penaltyRestorable
                            ? ' It has a penalty line posted before repost-stamping existed; verify manually.'
                            : ''),
                    'ornumber' => $orNumber,
                    'before' => $before,
                    'after' => $after,
                ], 200);
            }

            $db->commit();

            return response()->json([
                'status' => 'fixed',
                'message' => 'OR recalibrated successfully. Re-extract the period to refresh the report.',
                'ornumber' => $orNumber,
                'before' => $before,
                'after' => $after,
            ], 200);
        } catch (\Exception $e) {
            $db->rollBack();

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        }
    }

    private function getPenalty($contractNumber, $dueDate, $orNumber, $brCode = '', $orSource = '')
    {
        $penaltyAmount = 0;
        $glCode = '';

        $penalties = ArPenalty::select('UniqueId', 'PenAmt', 'Balance', 'PenDate')
            ->where('ContractNumber', $contractNumber)
            ->whereDate('PenDate', '<=', $dueDate)
            ->where('Balance', '>', 0)
            ->get();

        if ($penalties->isNotEmpty()) {
            $penaltyAmount = '';

            foreach ($penalties as $penalty) {
                $penaltyAmount  .= number_format($penalty->PenAmt, 2) . "\n";
                $glCode         .= '400 400-05' . "\n";

                $code = [
                    'AcctCode'          => '400 400-05',
                    'Debit'             => 0,
                    'Credit'            => number_format($penalty->PenAmt, 2),
                    'TransType'         => 'OR',
                    'RefNumber'         => $orNumber,
                    'RefDate'           => $dueDate,
                    'ContractNumber'    => $contractNumber,
                ];

                $this->insertSLSundries($code); // insert penalty  code

                // Receipt of exactly which penalty (PenDate) this OR paid, so a later unpost
                // can restore it precisely — VFP-faithful (upost.txt reads tOrDetailPen).
                OrDetailPen::create([
                    'BrCode'        => $brCode,
                    'OrNumber'      => $orNumber,
                    'ContractNum'   => $contractNumber,
                    'OrSource'      => $orSource,
                    'PenDate'       => $penalty->PenDate,
                    'PenId'         => $penalty->UniqueId,
                    'AmtPaid'       => $penalty->PenAmt,
                ]);
            }

            // Perform a bulk update in one query
            // please uncomment this pag gagamitin na. alight
            ArPenalty::where('ContractNumber', $contractNumber)
                ->whereDate('PenDate', '<=', $dueDate)
                ->where('Balance', '>', 0)
                ->update(['Balance' => 0]);
        }

        return ['penaltyAmount' => $penaltyAmount, 'penaltyCode' => $glCode];
    }

    // Convert null to an empty string, trim spaces, and convert both strings to lowercase
    private function stringChecker($sentence, $word)
    {
        $sentence   = strtoupper(trim((string) $sentence));
        $word       = strtoupper(trim((string) $word));
        return str_contains($sentence, $word);
    }

    private function replaceString($data)
    {
        if ($data) {
            // replace the '\r' to '\n'
            if (stripos($data, "\r") >= 0) {
                $data = str_replace("\r", "\n", $data);
            }

            return explode("\n", $data);
        }
        return [];
    }

    private function convertStringDate($stringDate)
    {
        $tmp_arr = explode("-", $stringDate);
        $monthString = strtoupper(trim($tmp_arr[0]));
        $tmp_year = 2000 + intval(trim($tmp_arr[1]));

        $monthStart = [
            "JAN" => "01/01/",
            "FEB" => "02/01/",
            "MAR" => "03/01/",
            "APR" => "04/01/",
            "MAY" => "05/01/",
            "JUN" => "06/01/",
            "JUL" => "07/01/",
            "AUG" => "08/01/",
            "SEP" => "09/01/",
            "OCT" => "10/01/",
            "NOV" => "11/01/",
            "DEC" => "12/01/"
        ];

        return date("m/d/Y", strtotime($monthStart[$monthString] . $tmp_year));
    }

    /**
     * Contract price/rate lookup for one OR-detail iteration. Extracted verbatim from
     * contractPayments (Phase B decomposition — see docs/or-posting-vs-crj-repost.md).
     * Returns null when the contract has no PNPA row, matching the original `continue;` —
     * the caller must `continue` the OrDetail loop on a null return.
     */
    private function loadContractPricing(string $contractNumber, string $BrCode): ?array
    {
        // Contract price and trivantage
        $contractDetails = PNPA::select([
            DB::raw('COALESCE(tOP_Modified.ContPrice, tPNPA.ContractPrice + tPNPA.TrivPlan, 0) AS ContPrice'),
            DB::raw('COALESCE(tOP_Modified.Trivantage, tPNPA.TrivPlan, 0) AS Trivantage'),
            'tslhead.Mi',
            'tslhead.InterestRate',
            'tPNPA.InsurancePrem',
            DB::raw('COALESCE(tOP_Modified.jl, tPNPA.jl, 0) AS juanslife'),
            'tPNPA.Dob'
        ])
            ->leftJoin('tOP_Modified', function ($join) {
                $join->on('tPNPA.BrCode', '=', 'tOP_Modified.BrCode')
                    ->on('tPNPA.OPNumber', '=', 'tOP_Modified.OpNumber');
            })
            ->leftJoin('tSlHead', 'tPNPA.ContractNumber', '=', 'tSlHead.ContractNumber')
            ->where('tPNPA.ContractNumber', $contractNumber)
            ->first();

        // this gets the info of contract number
        if ($contractDetails) {
            $query_cprice   = is_null($contractDetails->ContPrice) ? 0 : round(floatval($contractDetails->ContPrice), 2);
            $query_triv     = is_null($contractDetails->Trivantage) ? 0 : round(floatval($contractDetails->Trivantage), 2);
            $age            = intval(date("Y")) - intval(date("Y", strtotime($contractDetails->Dob)));
            $interate       = round(intval(str_replace("%", "", trim($contractDetails->InterestRate))) / 12 / 100, 4);
            $insprem        = round(floatval($contractDetails->InsurancePrem), 2);
            $juanslife      = round(floatval($contractDetails->juanslife), 2);
            $dis_mi         = round(floatval($contractDetails->Mi), 2);

            $rstrivmi = SLHead::select('TrivMI')
                ->where('ContractNumber', $contractNumber)
                ->first();

            $lntrivmi = $rstrivmi ? floatval($rstrivmi->TrivMI) : 0;

            if ($lntrivmi == 0) {
                if ($query_cprice > 0 && $query_triv > 0) {
                    $trivrate   = round($query_triv / $query_cprice, 4);
                    $lotrate    = 1 - $trivrate;
                } else {
                    $lotrate = 1;
                }
            } else {
                $lotrate = 1 - (round($lntrivmi / $dis_mi, 4));
            }
        } else {
            return null;
        }

        $jl = JuansLife::where('Contract', $contractNumber)
            ->first();

        $jl ? $juanslife = 60 : $juanslife = 0;

        // wala daw juanslife
        if ($BrCode == "021") {
            $juanslife = 0;
        }

        return [
            'insprem'   => $insprem,
            'juanslife' => $juanslife,
            'dis_mi'    => $dis_mi,
            'lotrate'   => $lotrate,
            'age'       => $age,
            'interate'  => $interate,
        ];
    }

    /**
     * Rolls the contract's prior OB/OBTriv and unresolved IPD credits into the running
     * balances. $runbal1/$runbal2/$ipd/$ipd_mor are threaded by reference because they are
     * accumulators shared across every OrDetail row of this OR (initialized once before the
     * loop in contractPayments, not reset per iteration) — passing by reference preserves
     * "untouched when slbody1/ipd conditions don't match" exactly as the original inline code did.
     */
    private function loadPriorBalances(string $contractNumber, float &$runbal1, float &$runbal2, float &$ipd, float &$ipd_mor): void
    {
        // SL
        $slbody1 = SlBody::where('ContractNumber', $contractNumber)
            ->orderBy('UniqueId', 'DESC')
            ->orderBy('RefDate', 'DESC')
            ->first();

        if ($slbody1) {
            $ob1    = is_null($slbody1->OB) ? "" : trim($slbody1->OB);
            $ob2    = is_null($slbody1->OBTriv) ? "" : trim($slbody1->OBTriv);
            $ipd_ac = is_null($slbody1->AcctCode) ? "" : trim($slbody1->AcctCode);
            $ipd_cr = is_null($slbody1->Credit) ? "" : trim($slbody1->Credit);

            if ($ob1 != "" || $ob2 != "") {
                $arrob1             = $this->replaceString($ob1);
                $arrob2             = $this->replaceString($ob2);
                $accountCodeArray   = $this->replaceString($ipd_ac); // account code array
                $creditsArray       = explode("\n", $ipd_cr); // credit array

                foreach ($arrob1 as $ob) {
                    if (trim($ob) != "") {
                        $runbal1 = round(floatval(str_replace(",", "", $ob)), 2);
                    }
                }

                foreach ($arrob2 as $ob) {
                    if (trim($ob) != "") {
                        $runbal2 = round(floatval(str_replace(",", "", $ob)), 2);
                    }
                }

                if ($ipd_ac != "") {
                    if (count($accountCodeArray) > 0) {
                        for ($i = 0; $i < count($accountCodeArray); $i++) {

                            $dis_acctcode = trim($accountCodeArray[$i]);

                            if (count($creditsArray) <= $i) {
                                if (isset($creditsArray[$i])) {
                                    $dis_credit = round(floatval(str_replace(",", "", $creditsArray[$i])), 2);
                                } else {
                                    $dis_credit = 0;
                                }
                            } else {
                                $dis_credit = 0;
                            }

                            if ($dis_acctcode == "200 600-27") {
                                $ipd += $dis_credit;
                            }

                            if ($dis_acctcode == "200 600-27-01") {
                                $ipd_mor += $dis_credit;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Last installment number/due-date for the contract, from the most recent tSlBody row.
     * Recomputed fresh every OrDetail iteration in the original (no cross-iteration carry),
     * so this is a pure return — no by-ref threading needed.
     */
    private function loadLastInstallment(string $contractNumber): array
    {
        $last_duedate   = date("m/d/Y", strtotime("1/1/1976"));
        $tmp_duedate    = "";
        $last_arno      = 0;

        $slbody2 = SlBody::select('MiMonth', 'InstNo')
            ->where('ContractNumber', $contractNumber)
            ->orderBy('UniqueId', 'DESC')
            ->orderBy('RefDate', 'DESC')
            ->first();

        if ($slbody2) {
            $col1 = is_null($slbody2->MiMonth) ? "" : trim($slbody2->MiMonth);
            $col2 = is_null($slbody2->InstNo) ? "" : trim($slbody2->InstNo);

            if ($col1 != "") {
                $arr1 = $this->replaceString($col1);
                $arr2 = $this->replaceString($col2);

                for ($i = 0; $i < count($arr1); $i++) {
                    $firstletter = strtoupper(substr(trim($arr1[$i]), 0, 1));

                    if ($firstletter != 'J' && $firstletter != 'F' && $firstletter != 'M' && $firstletter != 'A' && $firstletter != 'S' && $firstletter != 'O' && $firstletter != 'N' && $firstletter != 'D') {
                        continue;
                    }

                    $tmp_duedate    = $arr1[$i];
                    $last_arno      = intval($arr2[$i]);
                }
            }
        }

        if ($last_arno > 0 && $tmp_duedate != "") {
            $last_duedate = $this->convertStringDate($tmp_duedate);
        }

        return ['last_duedate' => $last_duedate, 'last_arno' => $last_arno];
    }

    private function contractPayments($orContent, $BrCode)
    {
        $orNumber   = trim($orContent['OrNumber']);
        $orSource   = trim($orContent['OrSource']);
        $orDate     = substr($orContent['RefDate'], 0, 10);

        $contractNumber = trim($orContent['RefNumber']);

        // Accumulator shared across every OrDetail row of this OR (all initialized once,
        // before the loop below, exactly like the original's pre-loop variable declarations —
        // see processReceivableAccount's docblock for why this is one by-ref array instead of
        // ~15 individual scalar parameters).
        $ledger = [
            'runbal1'       => 0,
            'runbal2'       => 0,
            'ipd'           => 0,
            'ipd_mor'       => 0,
            'mimonth'       => "",
            'instno'        => "",
            'mi'            => "",
            'contreclot'    => "",
            'contrecplan'   => "",
            'intlot'        => "",
            'intplan'       => "",
            'c_acde'        => "",
            'c_dr'          => "",
            'c_cr'          => "",
            'c_runbal1'     => "",
            'c_runbal2'     => "",
            'ispre'         => "",
            'c_cash'        => "",
            // Original's function-scoped "new_*" scratch variables — carried across OrDetail
            // rows exactly as they were before this decomposition (e.g. read on a plain
            // installment-month iteration before this row's own "100 500-10"/"400 400-30"
            // branch would otherwise set them).
            'new_contreclot'    => "",
            'new_contrecplan'   => "",
            'new_intlot'        => "",
            'new_c_dr'          => "",
            'new_c_cr'          => "",
            'new_c_runbal1'     => "",
            'new_c_acde'        => "",
            'code'              => [],
            'solo'              => [],
            'BrCode'            => $BrCode,
            'contractNumber'    => $contractNumber,
            'orNumber'          => $orNumber,
            'orSource'          => $orSource,
            'orDate'            => $orDate,
        ];

        $orDetails = OrDetail::select('tOrDetail.GLName', 'tOrDetail.GLCode', 'tOrDetail.Debit', 'tOrDetail.Credit', 'tOrDetail.OrNumber', 'tOrDetail.headuid')
            ->leftJoin('tOrMast', 'tOrMast.uniqueid', '=', 'tOrDetail.headuid')
            ->where('tOrDetail.OrNumber', $orNumber)
            ->where('tOrDetail.OrSource', $orSource)
            ->get();

        // Cash can be double-encoded at source: CashInBank represents the OR's full cash
        // amount, and the OR's own journal can ALSO carry an explicit 100 900-01 debit line
        // for that same cash (contractPayments below writes CashInBank unconditionally —
        // matching PaymentPostingController — while the pass-through GL-line loop separately
        // writes whatever's in the journal). Writing both would double-count cash in the
        // rebuilt ledger; skip CashInBank when the journal already carries that line.
        $hasExplicitCashLine = $orDetails->contains(fn($d) => trim($d->GLCode) === '100 900-01');

        foreach ($orDetails as $orDetail) {
            $accountCode        = trim($orDetail->GLCode);
            $accountName        = strtoupper(trim($orDetail->GLName));
            $debit              = round(floatval($orDetail->Debit), 2);
            $credit             = round(floatval($orDetail->Credit), 2);
            $cash               = round(floatval($orContent['Cash']), 2);
            $c_cash             = ($cash == 0 || $hasExplicitCashLine) ? 0 : number_format($cash, 2);
            $c_cash             .= "\n";
            $ledger['c_cash']   = $c_cash;
            $umpisa             = "no";
            $interate           = 0.02;
            $firstduedate       = date("m/d/Y");
            $dis_mi             = 0;

            $arMaster = ArMaster::select('DueDate', 'MI', 'Balance')
                ->where('ContractNumber', $contractNumber)
                ->orderBy('DueDate')
                ->first();

            if ($arMaster && intval($arMaster->Balance) > 0) {
                $umpisa = "yes";
                $firstduedate = date("m/d/Y", strtotime($arMaster->DueDate));
                $firstduedate = date("m/d/Y", strtotime(date("Y", strtotime($firstduedate)) . '-' . date("m", strtotime($firstduedate)) . '-01'));
            }

            $pricing = $this->loadContractPricing($contractNumber, $BrCode);

            if ($pricing === null) {
                continue;
            }

            $this->loadPriorBalances($contractNumber, $ledger['runbal1'], $ledger['runbal2'], $ledger['ipd'], $ledger['ipd_mor']);

            $lastInstallment = $this->loadLastInstallment($contractNumber);

            $ledger['accountCode']  = $accountCode;
            $ledger['accountName']  = $accountName;
            $ledger['debit']        = $debit;
            $ledger['credit']       = $credit;
            $ledger['umpisa']       = $umpisa;
            $ledger['firstduedate'] = $firstduedate;
            $ledger['dis_mi']       = $pricing['dis_mi'];
            $ledger['juanslife']    = $pricing['juanslife'];
            $ledger['insprem']      = $pricing['insprem'];
            $ledger['lotrate']      = $pricing['lotrate'];
            $ledger['interate']     = $pricing['interate'];
            $ledger['age']          = $pricing['age'];
            $ledger['last_duedate'] = $lastInstallment['last_duedate'];
            $ledger['last_arno']    = $lastInstallment['last_arno'];

            if (trim($accountCode) == "100 200") {  // Contracts receivable
                $this->processReceivableAccount($ledger);
            } else {
                $this->processOtherAccountLine($ledger);
            }
        }

        return $this->assembleAndPersist($ledger);
    }

    /**
     * "100 200" (Contracts Receivable) branch of contractPayments: installment-payment
     * amortization schedule, or single-shot FP/DP/spot-cash/at-need application, plus the
     * trailing unresolved-IPD sundry lines. Extracted verbatim (Phase B decomposition — see
     * docs/or-posting-vs-crj-repost.md).
     *
     * $ledger is the accumulator shared across every OrDetail row of this OR — passed by
     * reference as one array (rather than ~15 individual by-ref scalars) to keep this
     * extraction's call site simple and hard to get wrong; every accumulator variable is
     * aliased to its original name via `= &$ledger['key']` so the block below is
     * character-for-character identical to the original inline code.
     */
    private function processReceivableAccount(array &$ledger): void
    {
        $c_acde             = &$ledger['c_acde'];
        $c_dr               = &$ledger['c_dr'];
        $c_cr               = &$ledger['c_cr'];
        $mimonth            = &$ledger['mimonth'];
        $instno             = &$ledger['instno'];
        $mi                 = &$ledger['mi'];
        $contreclot         = &$ledger['contreclot'];
        $contrecplan        = &$ledger['contrecplan'];
        $intlot             = &$ledger['intlot'];
        $intplan            = &$ledger['intplan'];
        $ispre              = &$ledger['ispre'];
        $c_runbal1          = &$ledger['c_runbal1'];
        $c_runbal2          = &$ledger['c_runbal2'];
        $runbal1            = &$ledger['runbal1'];
        $runbal2            = &$ledger['runbal2'];
        $code               = &$ledger['code'];
        $solo               = &$ledger['solo'];
        $new_contreclot     = &$ledger['new_contreclot'];
        $new_contrecplan    = &$ledger['new_contrecplan'];
        $new_intlot         = &$ledger['new_intlot'];
        $new_c_dr           = &$ledger['new_c_dr'];
        $new_c_cr           = &$ledger['new_c_cr'];
        $new_c_runbal1      = &$ledger['new_c_runbal1'];
        $new_c_acde         = &$ledger['new_c_acde'];

        $accountName    = $ledger['accountName'];
        $umpisa         = $ledger['umpisa'];
        $firstduedate   = $ledger['firstduedate'];
        $credit         = $ledger['credit'];
        $dis_mi         = $ledger['dis_mi'];
        $juanslife      = $ledger['juanslife'];
        $insprem        = $ledger['insprem'];
        $lotrate        = $ledger['lotrate'];
        $interate       = $ledger['interate'];
        $age            = $ledger['age'];
        $ipd            = $ledger['ipd'];
        $ipd_mor        = $ledger['ipd_mor'];
        $last_duedate   = $ledger['last_duedate'];
        $last_arno      = $ledger['last_arno'];
        $c_cash         = $ledger['c_cash'];
        $orNumber       = $ledger['orNumber'];
        $orDate         = $ledger['orDate'];
        $contractNumber = $ledger['contractNumber'];
        $BrCode         = $ledger['BrCode'];

        if ($umpisa == "yes") {
            $last_duedate = date("m/d/Y", strtotime("-1 months", strtotime($firstduedate)));
        }

        $credit += $ipd + $ipd_mor;

        if ($this->stringChecker("INSTALLMENT PAYMENT", $accountName)) {

            $totaljl    = 0;
            $running_mi = $credit;

            if ($dis_mi > 0) {
                while ($running_mi > 0) {
                    if ($running_mi >= $dis_mi) {
                        $nextmimonth    = date("m/d/Y", strtotime("+1 months", strtotime($last_duedate)));
                        $last_duedate   = $nextmimonth;
                        $last_arno++;
                        $new_c_acde = '';
                        $dis_mm         = date("n", strtotime($nextmimonth));
                        $dis_yy         = date("Y", strtotime($nextmimonth));

                        // created by labli 02-03-2025
                        $newMi = $dis_mi - $juanslife;

                        $mimonth .= date("M - y", strtotime($nextmimonth)) . "\n";

                        $newMonth = date("M - y", strtotime($nextmimonth));

                        $instno     .= "$last_arno\n";
                        $new_instno = $last_arno;
                        $ispre      .= $insprem == 0 ? "\n" : number_format($insprem, 2) . "\n";
                        $new_ispre  = $insprem == 0 ? 0 : number_format($insprem, 2);

                        $mi     .= $dis_mi == 0 ? "\n" : number_format($newMi, 2) . "\n";
                        $new_mi = $dis_mi == 0 ? 0 : number_format($newMi, 2);

                        $para_lote      = round(($dis_mi - $juanslife - $insprem) * $lotrate, 2);
                        $para_lote_int  = round($runbal1 * $interate, 2);
                        $para_lote_pri  = $para_lote - $para_lote_int;
                        $totaljl        .= $juanslife . "\n";
                        // $juanslifeTotal += $juanslife;

                        $para_triv      = $dis_mi - $juanslife - $insprem - $para_lote;
                        $para_triv_int  = round($runbal2 * $interate, 2);
                        $para_triv_pri  = $para_triv - $para_triv_int;

                        $contreclot     .= $para_lote_pri == 0 ? "\n" : number_format($para_lote_pri, 2) . "\n";
                        $new_contreclot = $para_lote_pri == 0 ? 0 : number_format($para_lote_pri, 2);
                        $intlot         .= $para_lote_int == 0 ? "\n" : number_format($para_lote_int, 2) . "\n";
                        $new_intlot     = $para_lote_int == 0 ? 0 : number_format($para_lote_int, 2);

                        $contrecplan    .= $para_triv_pri == 0 ? "\n" : number_format($para_triv_pri, 2) . "\n";
                        $new_contrecplan = $para_triv_pri == 0 ? 0 : number_format($para_triv_pri, 2);

                        $intplan        .= $para_triv_int == 0 ? "\n" : number_format($para_triv_int, 2) . "\n";
                        $new_intplan    = $para_triv_int == 0 ? 0 : number_format($para_triv_int, 2);

                        $runbal1        -= $para_lote_pri;
                        $test           = $runbal1;
                        $c_runbal1      .= $runbal1 == 0 ? "\n" : number_format($runbal1, 2) . "\n";
                        $new_c_runbal1  = $runbal1 == 0 ? "\n" : number_format($runbal1, 2);
                        $runbal2        -= $para_triv_pri;
                        $c_runbal2      .= $runbal2 == 0 ? "\n" : number_format($runbal2, 2) . "\n";
                    }
                    // IPD
                    else {
                        $c_acde     .= "200 600-27\n";
                        $new_c_acde = "200 600-27";

                        $c_dr       .= "\n";
                        $new_c_dr   = 0;
                        $c_cr       .= number_format($running_mi, 2) . "\n";
                        $new_c_cr   = number_format($running_mi, 2);

                        if ($new_c_acde) {
                            $record = [
                                'AcctCode'          => $new_c_acde,
                                'Debit'             => $new_c_dr,
                                'Credit'            => $new_c_cr,
                                'TransType'         => 'OR',
                                'RefNumber'         => $orNumber,
                                'RefDate'           => $orDate,
                                'ContractNumber'    => $contractNumber,
                            ];
                            array_push($code, $record);
                            $this->insertSLSundries($record);
                        }

                        if ($c_runbal1 == "") {
                            $c_runbal1 .= $runbal1 == 0 ? "\n" : number_format($runbal1, 2) . "\n";
                            $new_c_runbal1 = $runbal1 == 0 ? "\n" : number_format($runbal1, 2);
                        }

                        if ($c_runbal2 == "") {
                            $c_runbal2 .= $runbal2 == 0 ? "\n" : number_format($runbal2, 2) . "\n";
                        }
                    }

                    $running_mi -= $dis_mi;

                    if ($juanslife > 0) {
                        if ($age < 75) {
                            $c_acde     .= "100 500-10\n";
                            $new_c_acde = "100 500-10";
                            $c_dr       .= "\n";
                            $new_c_dr   = 0;
                            $c_cr       .= number_format($juanslife, 2) . "\n";
                            $new_c_cr   = number_format($juanslife, 2);
                        } else {

                            $c_acde     .= "400 400-30\n";
                            $new_c_acde = "400 400-30";
                            $c_dr       .= "\n";
                            $new_c_dr   = 0;
                            $c_cr       .= number_format($juanslife, 2) . "\n";
                            $new_c_cr   = number_format($juanslife, 2);
                        }
                    }

                    $new_nextmimonth    = $nextmimonth;
                    $new_dis_mm         = date("n", strtotime($new_nextmimonth));
                    $new_dis_yy         = date("Y", strtotime($new_nextmimonth));

                    array_push($solo, [
                        'BrCode'            => $BrCode,
                        'ContractNumber'    => $contractNumber,
                        'RefDate'           => $orDate,
                        'RefDoc'            => 'OR',
                        'RefNumber'         => $orNumber,
                        'MiMonth'           => $newMonth,
                        'InstNo'            => $new_instno,
                        'CashInBank'        => $c_cash, //no value
                        'Mi'                => $new_mi,
                        'ContRecLot'        => $new_contreclot,
                        'ContRecPlan'       => $new_contrecplan,
                        'IntIncLot'         => $new_intlot,
                        'IntIncPlan'        => $new_intplan,
                        'OB'                => $new_c_runbal1,
                        'RunBal'            => $runbal1,
                        'PostDate'          => date("m/d/Y"),
                        'InsurancePrem'     => $new_ispre,
                        'RunBalTriv'        => $runbal2,
                        'Month'             => $new_dis_mm,
                        'Year'              => $new_dis_yy,
                        'solo'              => true,
                        'OBTriv'            => $c_runbal2,
                    ]);

                    $record = [
                        'AcctCode'          => $new_c_acde,
                        'Debit'             => $new_c_dr,
                        'Credit'            => $new_c_cr,
                        'TransType'         => 'OR',
                        'RefNumber'         => $orNumber,
                        'RefDate'           => $orDate,
                        'ContractNumber'    => $contractNumber,
                    ];

                    array_push($code, $record);

                    $this->insertSLSundries($record);
                }
            }
        } else if (
            $this->stringChecker('FULLPAYMENT',     $accountName) ||
            $this->stringChecker('FULL PAYMENT',    $accountName) ||
            $this->stringChecker('DOWNPAYMENT',     $accountName) ||
            $this->stringChecker('DOWN PAYMENT',    $accountName) ||
            $this->stringChecker('SPOT CASH',       $accountName) ||
            $this->stringChecker('SPOTCASH',        $accountName) ||
            $this->stringChecker('AT-NEED',         $accountName) ||
            $this->stringChecker('ATNEED',          $accountName) ||
            $this->stringChecker('AT NEED',         $accountName)
        ) {
            $para_lote  = round(($credit - $juanslife - $insprem) * $lotrate, 2);
            $para_triv  = $credit - $juanslife - $insprem - $para_lote;
            $c_paralote = number_format($para_lote, 2) . "\n";
            $c_intlote  = "\n";
            $c_paratriv = number_format($para_triv, 2) . "\n";
            $c_inttriv  = "\n";
            $runbal1    -= $para_lote;
            $c_runbal11 = number_format($runbal1, 2) . "\n";
            $runbal2    -= $para_triv;
            $c_runbal21 = number_format($runbal2, 2) . "\n";

            $accountNameArray = [
                "FULLPAYMENT"   => "[FP]\n",
                "FULL PAYMENT"  => "[FP]\n",
                "DOWNPAYMENT"   => "[DP]\n",
                "DOWN PAYMENT"  => "[DP]\n",
                "SPOTCASH"      => "[SPOT CASH]\n",
                "SPOT CASH"     => "[SPOT CASH]\n",
                "AT-NEED"       => "[AT NEED]\n",
                "AT NEED"       => "[AT NEED]\n",
            ];

            $desc = $accountNameArray[$accountName];
            $mimonth        .= $desc;
            $contreclot     .= $c_paralote;
            $contrecplan    .= $c_paratriv;
            $intlot         .= $c_intlote;
            $intplan        .= $c_inttriv;
            $c_runbal1      .= $c_runbal11;
            $c_runbal2      .= $c_runbal21;
        }

        if ($ipd > 0) {
            $c_acde .= "200 600-27\n";
            $c_dr   .= number_format($ipd, 2) . "\n";
            $c_cr   .= "\n";

            if ($c_runbal1 == "") {
                $c_runbal1 .= $runbal1 == 0 ? "\n" : number_format($runbal1, 2) . "\n";
            }

            if ($c_runbal2 == "") {
                $c_runbal2 .= $runbal2 == 0 ? "\n" : number_format($runbal2, 2) . "\n";
            }
        }

        if ($ipd_mor > 0) {
            $c_acde .= "200 600-27-01\n";
            $c_dr   .= number_format($ipd_mor, 2) . "\n";
            $c_cr   .= "\n";

            if ($c_runbal1 == "") {
                $c_runbal1 .= $runbal1 == 0 ? "\n" : number_format($runbal1, 2) . "\n";
            }

            if ($c_runbal2 == "") {
                $c_runbal2 .= $runbal2 == 0 ? "\n" : number_format($runbal2, 2) . "\n";
            }
        }
    }

    /**
     * Non-"100 200" branch of contractPayments: any other GL code line straight-through
     * (skipping "100 100-*" pass-through accounts), or the 400 400-05 penalty code via
     * getPenalty. Extracted verbatim (Phase B decomposition).
     */
    private function processOtherAccountLine(array &$ledger): void
    {
        $c_acde = &$ledger['c_acde'];
        $c_dr   = &$ledger['c_dr'];
        $c_cr   = &$ledger['c_cr'];
        $code   = &$ledger['code'];
        // Shared with processReceivableAccount's aliases of the same keys — a value written
        // here can be read by that method on a later OrDetail row of the same OR (e.g. a
        // full-installment month with no juanslife deduction never reassigns these itself),
        // exactly like the original's function-scoped "new_*" variables.
        $new_c_dr   = &$ledger['new_c_dr'];
        $new_c_cr   = &$ledger['new_c_cr'];
        $new_c_acde = &$ledger['new_c_acde'];

        $accountCode    = $ledger['accountCode'];
        $debit          = $ledger['debit'];
        $credit         = $ledger['credit'];
        $orNumber       = $ledger['orNumber'];
        $orDate         = $ledger['orDate'];
        $contractNumber = $ledger['contractNumber'];
        $brCode         = $ledger['BrCode'];
        $orSource       = $ledger['orSource'];

        if (substr($accountCode, 0, 8) != "100 100-" && trim($accountCode) != '400 400-05') {

            $my_dr      = $debit == 0 ? "\n" : number_format($debit, 2) . "\n";
            $my_cr      = $credit == 0 ? "\n" : number_format($credit, 2) . "\n";
            $c_acde     .= "$accountCode\n"; //400 400-05
            $c_dr       .= $my_dr;
            $c_cr       .= $my_cr;
            $new_c_dr   = $debit == 0 ? 0 : number_format($debit, 2);
            $new_c_cr   = $credit == 0 ? 0 : number_format($credit, 2);

            $record = [
                'AcctCode'          => $accountCode,
                'Debit'             => $new_c_dr,
                'Credit'            => $new_c_cr,
                'TransType'         => 'OR',
                'RefNumber'         => $orNumber,
                'RefDate'           => $orDate,
                'ContractNumber'    => $contractNumber,
            ];

            array_push($code, $record);

            $this->insertSLSundries($record);
        } else if (trim($accountCode) == '400 400-05') {

            $penalty = $this->getPenalty($contractNumber, $orDate, $orNumber, $brCode, $orSource);

            array_push($code, $penalty);

            if ($penalty['penaltyAmount'] != 0) {
                $c_acde     .= $penalty['penaltyCode'];
                $new_c_acde = $penalty['penaltyCode'];
                $c_cr       .= $penalty['penaltyAmount'];
                $new_c_cr   = $penalty['penaltyAmount'];
                $new_c_dr   = 0; // not sure if 0 na to
            }
        }
    }

    /**
     * Final tSlBody/tSlSundries/tArMaster/tOrMast write for this OR, using the ledger
     * accumulated across every OrDetail row. Extracted verbatim (Phase B decomposition).
     * Returns null when contractNumber is empty, matching the original's implicit null return.
     */
    private function assembleAndPersist(array $ledger): ?array
    {
        $runbal1        = $ledger['runbal1'];
        $runbal2        = $ledger['runbal2'];
        $c_runbal1      = $ledger['c_runbal1'];
        $c_runbal2      = $ledger['c_runbal2'];
        $mimonth        = $ledger['mimonth'];
        $instno         = $ledger['instno'];
        $c_cash         = $ledger['c_cash'];
        $mi             = $ledger['mi'];
        $contreclot     = $ledger['contreclot'];
        $contrecplan    = $ledger['contrecplan'];
        $intlot         = $ledger['intlot'];
        $intplan        = $ledger['intplan'];
        $c_acde         = $ledger['c_acde'];
        $c_dr           = $ledger['c_dr'];
        $c_cr           = $ledger['c_cr'];
        $ispre          = $ledger['ispre'];
        $output         = [];
        $solo           = $ledger['solo'];
        $code           = $ledger['code'];
        $BrCode         = $ledger['BrCode'];
        $contractNumber = $ledger['contractNumber'];
        $orDate         = $ledger['orDate'];
        $orNumber       = $ledger['orNumber'];
        $orSource       = $ledger['orSource'];

        if ($contractNumber != "") {
            if ($c_runbal1 == "") {
                $c_runbal1 = $runbal1 == 0 ? "\n" : number_format($runbal1, 2) . "\n";
            }

            if ($c_runbal2 == "") {
                $c_runbal2 = $runbal2 == 0 ? "\n" : number_format($runbal2, 2) . "\n";
            }

            $final_ob1  = $runbal1;
            $final_ob2  = $runbal2;
            $tukz1      = explode("\n", $c_runbal1);
            $tukz2      = explode("\n", $c_runbal2);

            foreach ($tukz1 as $rec) {
                if ($rec != "") {
                    $final_ob1 = round(floatval(str_replace(",", "", $rec)), 2);
                }
            }

            foreach ($tukz2 as $rec) {
                if ($rec != "") {
                    $final_ob2 = round(floatval(str_replace(",", "", $rec)), 2);
                }
            }

            // Insert record
            array_push($output, [
                'BrCode'            => $BrCode,
                'ContractNumber'    => $contractNumber,
                'RefDate'           => $orDate,
                'RefDoc'            => 'OR',
                'RefNumber'         => $orNumber,
                'MiMonth'           => $mimonth,
                'InstNo'            => $instno,
                'CashInBank'        => $c_cash,
                'Mi'                => $mi,
                'ContRecLot'        => $contreclot,
                'ContRecPlan'       => $contrecplan,
                'IntIncLot'         => $intlot,
                'IntIncPlan'        => $intplan,
                'OB'                => $c_runbal1,
                'AcctCode'          => $c_acde,
                'Debit'             => $c_dr,
                'Credit'            => $c_cr,
                'RunBal'            => $final_ob1,
                'PostDate'          => date("m/d/Y"),
                'InsurancePrem'     => $ispre,
                'RunBalTriv'        => $final_ob2,
                'OBTriv'            => $c_runbal2,
            ]);

            $record = [
                'BrCode'            => $BrCode,
                'ContractNumber'    => $contractNumber,
                'RefDate'           => $orDate,
                'RefDoc'            => 'OR',
                'RefNumber'         => $orNumber,
                'MiMonth'           => $mimonth,
                'InstNo'            => $instno,
                'CashInBank'        => $c_cash,
                'Mi'                => $mi,
                'ContRecLot'        => $contreclot,
                'ContRecPlan'       => $contrecplan,
                'IntIncLot'         => $intlot,
                'IntIncPlan'        => $intplan,
                'OB'                => $c_runbal1,
                'AcctCode'          => $c_acde,
                'Debit'             => $c_dr,
                'Credit'            => $c_cr,
                'RunBal'            => $final_ob1,
                'PostDate'          => date("m/d/Y"),
                'InsurancePrem'     => $ispre,
                'RunBalTriv'        => $final_ob2,
                'OBTriv'            => $c_runbal2,
            ];

            $this->insertSLBody($record);
            $this->updateArMaster($solo, $final_ob1, $orSource);

            OrMast::where('OrSource', $orSource)
                ->where('OrNumber', $orNumber)
                ->update(['Posted' => 1]);

            return ['output' => $output, 'solo' => $solo, 'code' => $code];
        }

        return null;
    }

    private function insertSLBody($record)
    {
        $slbody = SlBody::where('ContractNumber', $record['ContractNumber'])
            ->where('RefDoc', 'OR')
            ->where('RefNumber', $record['RefNumber'])
            ->first();

        if ($slbody) {
            return response()->json(['message' => 'Or already exist in SL body']);
        }

        // contractPayments builds its multi-line fields joined with "\n", but the entire
        // ecosystem — the original posting AND the CRJ extraction (parseLedgerEntry splits
        // on "\r", CashReceiptsJournalCtrl) — uses "\r". Writing "\n" leaves the whole
        // acctcode/debit/credit blob unsplit at extraction time, which overflows the
        // single-code column ("String or binary data would be truncated"). Normalize the
        // delimited fields to "\r" so a recalibrated row is byte-compatible with a posted one.
        $cr = fn($v) => str_replace("\n", "\r", (string) $v);

        SlBody::create([
            'BrCode'            => $record['BrCode'],
            'ContractNumber'    => $record['ContractNumber'],
            'RefDate'           => $record['RefDate'],
            'RefDoc'            => 'OR',
            'RefNumber'         => $record['RefNumber'],
            'MiMonth'           => $cr($record['MiMonth']),
            'InstNo'            => $cr($record['InstNo']),
            'CashInBank'        => $cr($record['CashInBank']),
            'Mi'                => $cr($record['Mi']),
            'ContRecLot'        => $cr($record['ContRecLot']),
            'ContRecPlan'       => $cr($record['ContRecPlan']),
            'IntIncLot'         => $cr($record['IntIncLot']),
            'IntIncPlan'        => $cr($record['IntIncPlan']),
            'OB'                => $cr($record['OB']),
            'AcctCode'          => $cr($record['AcctCode']),
            'Debit'             => $cr($record['Debit']),
            'Credit'            => $cr($record['Credit']),
            'RunBal'            => $record['RunBal'],
            'PostDate'          => date("m/d/Y"),
            'InsurancePrem'     => $cr($record['InsurancePrem']),
            'RunBalTriv'        => $record['RunBalTriv'],
            'OBTriv'            => $cr($record['OBTriv']),
        ]);
    }

    private function insertSLSundries($record)
    {
        SLSandries::create([
            'AcctCode'          => $record['AcctCode'],
            'Debit'             => $record['Debit'],
            'Credit'            => $record['Credit'],
            'TransType'         => $record['TransType'],
            'RefNumber'         => $record['RefNumber'],
            'RefDate'           => $record['RefDate'],
            'ContractNumber'    => $record['ContractNumber'],
        ]);
    }

    private function updateArMaster($records, $finalBal, $orSource = '')
    {
        foreach ($records as $record) {
            $arMaster = ArMaster::where('ContractNumber', $record['ContractNumber'])
                ->whereMonth('DueDate', $record['Month'])
                ->whereYear('DueDate', $record['Year'])
                // ->orderBy('DueDate', "ASC")
                // ->where('ORNumber')
                ->whereNull('ORNumber') // to avoid updating posted armaster data
                ->where('Balance', '>', 0)
                ->first();

            if ($arMaster) {
                // Captured before the update below (which doesn't touch DueDate) so the
                // tOrDetailAr receipt records which installment + how much this OR paid.
                $dueDate = $arMaster->DueDate;
                $amtPaid = $arMaster->MI;

                $arMaster->update([
                    "Balance"       => 0,
                    "ORNumber"      => $record['RefNumber'],
                    "OrDate"        => $record['RefDate'],
                    'RefNumber'     => $record['RefNumber'],
                    // "RefDate"    => $record['RefDate'],
                    'RefDoc'        => $record['RefDoc'],
                    'MiMonth'       => $record['MiMonth'],
                    'InstNo'        => $record['InstNo'],
                    'CashInBank'    => $record['CashInBank'],
                    // 'MI'         => floatval($record['Mi']), //remove na tong MI kasi naka define na e
                    'ContRecLot'    => $record['ContRecLot'],
                    'ContRecPlan'   => $record['ContRecPlan'],
                    'IntIncLot'     => $record['IntIncLot'],
                    'IntIncPlan'    => $record['IntIncPlan'],
                    'OB'            => $record['OB'],
                    // 'RunBal'     => $record['RunBal'],
                    'RunBal'        => floatval($finalBal),
                    "PostDate"      => date('Y-m-d'),
                    'InsurancePrem' => $record['InsurancePrem'],
                    'RunBalTriv'    => floatval($record['RunBalTriv']),
                    'OBTriv'        => $record['OBTriv'],
                ]);

                // Receipt of which installment (DueDate) this OR paid, so a later unpost can
                // restore exactly this row — VFP-faithful (upost.txt reads tOrDetailAr).
                OrDetailAr::create([
                    'BrCode'        => $record['BrCode'],
                    'OrNumber'      => $record['RefNumber'],
                    'ContractNum'   => $record['ContractNumber'],
                    'OrSource'      => $orSource,
                    'DueDate'       => $dueDate,
                    'AmtPaid'       => $amtPaid,
                ]);
            }
        }

        return $records;
    }
}
