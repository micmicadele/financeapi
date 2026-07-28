<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement;

use App\Http\Controllers\Controller;
use App\Models\Finance\DVHead;
use App\Models\Finance\Fin_Contrec;
use App\Models\Finance\FinGlBackoverdraft;
use App\Models\Finance\FinVpSched;
use App\Models\Finance\tFin_Gl;
use App\Models\Finance\tJvDvBody;
use App\Models\Libraries\Finance\LBCoa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinancialPositionCtrl extends Controller
{
    // Chart-of-accounts groups (left segment of the acctcode "LLL RRR").
    private const GROUP_ASSET = 100;
    private const GROUP_LIABILITY = 200;
    private const RCODE_CONTRACT_RECEIVABLE = 200;
    private const RCODE_MAX_CURRENT_ASSET = 500;
    private const RCODE_LOT_INVENTORY = 500;
    private const RCODE_MAX_NONCURRENT = 800;
    private const RCODE_ALLOWANCE = 900;
    private const RCODE_CONTRA = 1000;
    private const LEGACY_ALLOWANCE_YEAR = 2017;
    private const LEGACY_RATIO_YEAR = 2018;
    private const LEGACY_CURRENT_RATIO = 0.54;
    private const LEGACY_NONCURRENT_RATIO = 0.46;
    private const JV_ADJUST_BRANCHES = ['018', '019'];
    private const MOTHER_BRANCHES = ['011', '004'];

    // API-11: acctcodes referenced by literal string in multiple places below,
    // promoted to named constants for consistency with the rest of the file.
    private const ACCTCODE_VP_SCHEDULE = '200 100';
    private const ACCTCODE_ALLOWANCE_LIABILITY = '200 900';
    private const ACCTCODE_CONTRA_LIABILITY = '200 1000';
    private const ACCTCODE_CONTRA_ASSET = '100 1000';
    private const ACCTCODE_LOT_INVENTORY = '100 500';
    private const ACCTCODE_LOT_INVENTORY_ADJUSTMENT = '100 500-13';

    private const SCHEDULE_BY_ACCTCODE = [
        '100 100' => '1',
        '100 200' => '2',
        '100 300' => '3',
        '100 400' => '4',
        '100 500' => '5',
        '100 600' => '6',
        '100 700' => '7',
        '100 800' => '8',
        '100 900' => '9',
        '100 1000' => '10',
        '100 1100' => '11',
        '200 100' => '12',
        '200 300' => '13',
        '200 400' => '14',
        '200 500' => '15',
        '200 600' => '16',
        '200 1000' => '17',
        '200 1100' => '18',
        '200 1500' => '19',
        '200 1600' => '20',
    ];

    public function getOptions(int $select): ?string
    {
        return match ($select) {
            0 => "sum(debit-credit) as total_bal",
            1 => "sum(credit-debit) as total_bal",
            2 => "sum(credit) as total_bal",
            3 => "sum(debit) as total_bal",
            default => null,
        };
    }

    private function balanceOf(object $row): float
    {
        return $row ? floatval($row->total_bal) : 0.0;
    }

    private function scheduleForAcctcode(string $acctcode): string
    {
        return self::SCHEDULE_BY_ACCTCODE[$acctcode] ?? '';
    }

    public function modifyRecord(Request $request)
    {
        // API-7: validate at the boundary instead of trusting raw request input.
        $request->validate([
            "brcode" => "required|string",
            "dvno" => "required",
            "choice" => "required|in:1,2",
            "dateFrom" => "required|date",
        ]);

        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "cutoffdate" => $cutoffdate] = $soi->getCutoffDates($request->dateFrom);
        $brcode = $request->brcode;
        $dvno = str_pad(strval(intval($request->dvno)), 8, "0", STR_PAD_LEFT);
        $choice = $request->choice;

        if ($soi->checkIfPosted($brcode, $nextcutoff)) {
            return response()->json(["message" => "General Ledger Already Posted!", "status" => 400]);
        }

        $condition = [
            ["tDVHead.brcode", "=", $brcode],
            ["tDVHead.dvnumber", "=", $dvno]
        ];
        $chck = DVHead::where($condition)->where("tDVHead.posted", 1);

        if (!$chck->first()) {
            return response()->json(["message" => "No record found!",  "status" => 400]);
        }

        $query = null;
        // Add record to VP schedule
        if ($choice == 1) {
            $body = $chck->selectRaw("tDvHead.brcode, tDvHead.dvdate, tDvHead.dvnumber, tDvHead.payee, tDvBody.credit")->leftJoin("tDvBody", function ($subquery) {
                $subquery->on("tDvBody.brcode", "=", "tDVHead.brcode")
                    ->on("tDvBody.dvnumber", "=", "tDVHead.dvnumber");
            })->where("tDvBody.acctcode", self::ACCTCODE_VP_SCHEDULE)
                ->first();

            // API-3: the join can legitimately return no matching tDvBody row
            // (e.g. this DV has no ACCTCODE_VP_SCHEDULE line) — guard before ->toArray().
            if (!$body) {
                return response()->json(["message" => "No matching DV body found for VP schedule!", "status" => 400]);
            }

            $data = $body->toArray();
            $query = FinVpSched::create($data + ["current_month" => $data["credit"], "comparative" => 0, "cutoffdate" => $cutoffdate]);
        }
        // Delete record to VP schedule
        else if ($choice == 2) {
            $query = FinVpSched::where($condition)
                ->whereDate('cutoffdate', $cutoffdate)
                ->delete();
        }

        // API-2: previously falling off the end here (falsy $query, e.g. a
        // delete affecting 0 rows, or $choice outside 1/2) returned an empty
        // 200 body. Now every path returns an explicit response.
        if ($query) {
            // API-1: "." binds tighter than "?:", so the old
            // `"DV#" . $dvno . $choice == 1 ? ... : ...` always evaluated the
            // string concatenation before comparing to 1 (always false) —
            // every successful add reported "Successfully Deleted". Fixed by
            // parenthesizing the ternary.
            $suffix = $choice == 1 ? " Successfully Added" : " Successfully Deleted";
            return response()->json(["message" => "DV#" . $dvno . $suffix, "status" => 201]);
        }

        return response()->json(["message" => "No record modified!", "status" => 400]);
    }

    public function extractFinancialPosition(string $brcode, string $cutoff): mixed
    {
        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "cutoffdate" => $cutoffdate, "currentYear" => $comparativedate, "previousyear" => $previousyear] = $soi->getCutoffDates($cutoff);
        $disarray = [];
        $currentyear = Carbon::parse($cutoff)->format("Y");

        if (!$soi->checkIfPosted($brcode, $cutoffdate)) {
            // API-5 (documented, not changed — see also printFinancialPositionAsset
            // below): this is a GET endpoint that deletes FinGlBackoverdraft rows as
            // a side effect. GET requests are expected to be safe/idempotent — a
            // prefetch, retry, or crawler hitting this URL will trigger a write, and
            // the delete isn't wrapped in a transaction, so a failure partway through
            // this method can leave inconsistent overdraft state. Left as-is per
            // product decision; a future revisit could move overdraft recompute into
            // a dedicated POST action the UI calls before fetching/printing.
            $backoverdraft = FinGlBackoverdraft::where("brcode", $brcode)->whereDate("cutoffdate", $cutoffdate);
            if ($backoverdraft->first()) {
                $backoverdraft->delete();
            }

            return response()->json(["message" => "No posted!", "list" => $disarray]);
        }

        $coa = LBCoa::select("acctname", "acctcode")->where(function ($query) {
            $query->whereRaw("left(acctcode, 4)='100 '")
                ->orWhereRaw("left(acctcode, 4)='200 '")
                ->orWhereRaw("left(acctcode, 4)='300 '");
        })->whereNot("acctcode", "LIKE", "%-%")->orderBy("acctcode")->get();

        // API-10 (noted, not changed): this loop issues 2+ ->first() queries per
        // COA row (plus more for JV-adjust branches), i.e. N+1-style querying
        // instead of one batched/aggregated query. Left as-is — batching would
        // require reshaping the per-row sign-convention branching below and
        // carries regression risk without live-DB verification.
        $tempcode = "";
        foreach ($coa as $item) {
            $acctcode = $item->acctcode;
            $code = explode(" ", $acctcode);
            $lcode = intval($code[0]);
            $rcode = intval($code[1]);
            $acctname = $item->acctname;
            $mtotal = $mtotal1 = 0;

            // Chart of accounts can list the same acctcode consecutively; only the
            // first occurrence is aggregated (matches the legacy dedup behavior).
            if ($tempcode == $acctcode) {
                continue;
            }

            $total_query = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $nextcutoff);
            $total_query1 = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $comparativedate);
            if ($lcode == self::GROUP_ASSET && $rcode <= self::RCODE_MAX_NONCURRENT) {
                $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                $total_query1 = $total_query1->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
            } else if ($lcode == self::GROUP_ASSET && $rcode == self::RCODE_ALLOWANCE) {
                $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->where("debit", ">", 0)->first();
                $total_query1 = $total_query1->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->where("debit", ">", 0)->first();
            } else if ($lcode == self::GROUP_LIABILITY && $rcode <= self::RCODE_MAX_NONCURRENT) {
                $total_query = $total_query->selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->first();
                $total_query1 = $total_query1->selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->first();
            } else if ($lcode == self::GROUP_LIABILITY && $rcode >= self::RCODE_ALLOWANCE) {
                $total_query = $total_query->selectRaw($this->getOptions(1))->where(function ($query) {
                    $query->where("acctcode", self::ACCTCODE_ALLOWANCE_LIABILITY)->orWhere("acctcode", self::ACCTCODE_CONTRA_LIABILITY);
                })->first();
                $total_query1 = $total_query1->selectRaw($this->getOptions(1))->where(function ($query) {
                    $query->where("acctcode", self::ACCTCODE_ALLOWANCE_LIABILITY)->orWhere("acctcode", self::ACCTCODE_CONTRA_LIABILITY);
                })->first();

                if ($currentyear <= self::LEGACY_ALLOWANCE_YEAR) {
                    $add_query = tFin_Gl::where("brcode", $brcode)->whereDate("cutoffdate", $comparativedate)->where("acctcode", self::ACCTCODE_ALLOWANCE_LIABILITY);

                    $add_query1 = $add_query->first();
                    $add_query2 = $add_query->where("debit", "<", 0)->first();

                    $mtotal1 += $this->balanceOf($add_query1);
                    $mtotal1 += $this->balanceOf($add_query2);
                }
            } else {
                $total_query = $total_query->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
                $total_query1 = $total_query1->selectRaw($this->getOptions(0))->where("acctcode", $acctcode)->first();
            }

            $mtotal += $this->balanceOf($total_query);
            $mtotal1 += $this->balanceOf($total_query1);

            // Loose comparison mirrors the legacy `$brcode == '018' || ...` chain exactly.
            if (in_array($brcode, self::JV_ADJUST_BRANCHES)) {
                $jvnumcurrent = $currentyear . "-12-204";
                $jvnumprevious = $previousyear . "-12-204";

                $jv_total = tJvDvBody::selectRaw("sum(debit-credit) as total_bal")->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=", "tJvDvHead.jvnumber");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumcurrent])->first();

                $jv_total1 = tJvDvBody::selectRaw("sum(debit-credit) as total_bal")->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=", "tJvDvHead.jvnumber");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", [$jvnumprevious])->first();

                $mtotal -= $this->balanceOf($jv_total);
                $mtotal1 -= $this->balanceOf($jv_total1);
            }

            // API-9: unlike printFinancialPositionAsset(), this method never
            // computes a distinct "total2" (current vs. comparative delta) — it
            // was declared and returned as an always-0 placeholder. Simplified
            // to a literal to remove the dead variable; response shape unchanged.
            if ($mtotal != 0 || $mtotal1 != 0) {
                $disarray[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => 0, "sched" => $this->scheduleForAcctcode($acctcode));
            }

            $tempcode = $acctcode;
        }

        if (count($disarray) > 0) {
            return response()->json(["message" => "Data found", "list" => $disarray]);
        } else {
            return response()->json(["message" => "No data found", "list" => $disarray]);
        }
    }

    private function assetBalanceQuery(string $brcode, string $cutoff, int $cut, string $acctcode)
    {
        // API-6: bind parameters instead of interpolating into the raw SQL string.
        return tFin_Gl::selectRaw($this->getOptions(0))
            ->where("brcode", $brcode)
            ->where("cutoffdate", $cutoff)
            ->whereRaw("SUBSTRING(acctcode,1,?) = ?", [$cut, $acctcode]);
    }

    public function printFinancialPositionAsset(string $brcode, string $cutoff): mixed
    {
        $soi = new StatementOfIncome;
        ["nextcutoff" => $nextcutoff, "endcutoff" => $endcutoff, "cutoffdate" => $cutoffdate, "currentYear" => $comparativedate, "previousyear" => $previousyear, "comparative" => $comparative] = $soi->getCutoffDates($cutoff);

        // return $comparativedate;
        $disarray1 = $disarray2 = [];
        $currentyear = Carbon::parse($cutoff)->format("Y");

        $coa = LBCoa::select(DB::raw("CAST(SUBSTRING(acctcode, 4, 5) AS INT) AS code"), "acctname", "acctcode")->whereRaw("left(acctcode, 4)='100 '")->whereNot("acctcode", "LIKE", "%-%")->whereRaw("SUBSTRING(acctcode, 1, 7)!='100 000'")->orderBy("code")->get();

        // API-4: this delete used to run inside the per-account foreach below,
        // wiping out every FinGlBackoverdraft row for this branch/cutoff on
        // *each* iteration. Since computeBankOverDraft() only (re)creates a row
        // for the current account, only the last account processed with a
        // negative balance would survive — any earlier overdraft rows in the
        // same run were silently deleted. Moved out here so it runs once
        // before recomputation starts, preserving every account's overdraft row.
        // API-5 (documented, not changed): this is still a write inside a GET
        // handler — see the note in extractFinancialPosition() above.
        FinGlBackoverdraft::where("brcode", $brcode)->whereDate("cutoffdate", $cutoffdate)->delete();

        foreach ($coa as $item) {
            $acctcode = $item->acctcode;
            $rcode = $item->code;
            $acctname = $item->acctname;
            $mtotal = $mtotal1 = $mtotal2 = 0;
            $current = $current1 = $non_current = $non_current1 = $comparemtotal = $comparemtotal1 = $lotinventories = $lotinventories1 =  0;

            $cut = $rcode >= self::RCODE_CONTRA ? 8 : 7;

            $total_query = $this->assetBalanceQuery($brcode, $nextcutoff, $cut, $acctcode);
            $total_query1 = $this->assetBalanceQuery($brcode, $comparativedate, $cut, $acctcode);
            if ($rcode <= self::RCODE_MAX_NONCURRENT && $rcode != self::RCODE_CONTRACT_RECEIVABLE) {
                $total_query = $total_query->whereRaw("SUBSTRING(acctcode, 1, 8) != ?", [self::ACCTCODE_CONTRA_ASSET])->first();
                $total_query1 = $total_query1->whereRaw("SUBSTRING(acctcode, 1, 8) != ?", [self::ACCTCODE_CONTRA_ASSET])->first();

                if ($rcode == self::RCODE_LOT_INVENTORY) {
                    $total_query2 = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $nextcutoff)->where("acctcode", self::ACCTCODE_LOT_INVENTORY_ADJUSTMENT)->first();
                    $total_query3 = tFin_Gl::selectRaw($this->getOptions(0))->where("brcode", $brcode)->where("cutoffdate", $comparativedate)->where("acctcode", self::ACCTCODE_LOT_INVENTORY_ADJUSTMENT)->first();

                    $mtotal -= $this->balanceOf($total_query2);
                    $mtotal1 -= $this->balanceOf($total_query3);
                }
            } else if ($rcode == self::RCODE_CONTRACT_RECEIVABLE) {
                $total_query = $total_query->first();
                $total_query1 = $total_query1->first();

                ["current" => $current, "non_current" => $non_current, "comparemtotal" => $comparemtotal] = $this->computeNonCurrent($brcode, $cutoffdate);
                ["current" => $current1, "non_current" => $non_current1, "comparemtotal" => $comparemtotal1] = $this->computeNonCurrent($brcode, $comparative);
            } else if ($rcode == self::RCODE_ALLOWANCE) {
                $total_query = $total_query->where("debit", ">", 0)->first();
                $total_query1 = $total_query1->where("debit", ">", 0)->first();
            } else {
                $total_query = $total_query->first();
                $total_query1 = $total_query1->first();
            }

            $mtotal += $this->balanceOf($total_query);
            $mtotal1 += $this->balanceOf($total_query1);
            // Loose comparison mirrors the legacy `$brcode == '018' || ...` chain exactly.
            if (in_array($brcode, self::JV_ADJUST_BRANCHES)) {
                $jvnumcurrent = [
                    $currentyear . "-12-201",
                    $currentyear . "-12-202",
                    $currentyear . "-12-203",
                    $currentyear . "-12-204",
                ];
                $jvnumprevious = [
                    $previousyear . "-12-201",
                    $previousyear . "-12-202",
                    $previousyear . "-12-203",
                    $previousyear . "-12-204",
                ];

                $jv_total = tJvDvBody::selectRaw($this->getOptions(0))->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=", "tJvDvHead.jvnumber");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", $jvnumcurrent)->first();

                $jv_total1 = tJvDvBody::selectRaw($this->getOptions(0))->leftJoin("tJvDvHead", function ($query) {
                    $query->on("tJvDvBody.brcode", "=", "tJvDvHead.brcode")
                        ->on("tJvDvBody.jvnumber", "=", "tJvDvHead.jvnumber");
                })->where("tJvDvBody.brcode", $brcode)->where("cancelled", 0)->where("temporaryjv", 0)->whereIn("tJvDvBody.jvnumber", $jvnumprevious)->first();

                $mtotal -= $this->balanceOf($jv_total);
                $mtotal1 -= $this->balanceOf($jv_total1);
            }

            if ($mtotal < 0) {
                $mtotal = $this->computeBankOverDraft($brcode, $cutoffdate, $mtotal, $acctcode);
            }
            if ($mtotal1 < 0) {
                $mtotal1 = $this->computeBankOverDraft($brcode, $cutoffdate, $mtotal1, $acctcode);
            }

            if ($rcode == self::RCODE_ALLOWANCE) {
                if (in_array($brcode, self::MOTHER_BRANCHES)) {
                    $jvlocal = $previousyear . '-12-204';
                    $deduction = tJvDvBody::selectRaw($this->getOptions(1))->where("acctcode", $acctcode)->where("brcode", $brcode)->where("jvnumber", $jvlocal)->first();

                    $mtotal1 -= $this->balanceOf($deduction);
                }
            }
            $mtotal2 = floatval($mtotal - $mtotal1);

            if ($mtotal != 0 || $mtotal1 != 0 || $mtotal2 != 0) {
                if ($rcode <= self::RCODE_MAX_CURRENT_ASSET && $rcode != self::RCODE_CONTRACT_RECEIVABLE) {
                    $disarray1[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);

                    if ($acctcode == self::ACCTCODE_LOT_INVENTORY && ($lotinventories != 0 || $lotinventories1 != 0)) {
                        $lotinventories2 = floatval($lotinventories - $lotinventories1);
                        $disarray1[] = array("acctcode" => self::ACCTCODE_LOT_INVENTORY_ADJUSTMENT, "acctname" => "LOT INVENTORIES", "subacctname" => "LOT INVENTORIES", "total" => $lotinventories, "total1" => $lotinventories1, "total2" => $lotinventories2);
                    }
                } else if ($rcode == self::RCODE_CONTRACT_RECEIVABLE) {
                    if (round(floatval($comparemtotal)) == round(floatval($mtotal))) {
                        $mtotal = $current;
                        $xmtotal1 = $mtotal1;

                        if ($previousyear <= self::LEGACY_RATIO_YEAR && round(floatval($comparemtotal1)) != round(floatval($mtotal1))) {
                            $mtotal1 = floatval($xmtotal1 * self::LEGACY_CURRENT_RATIO);
                            $non_current1 = floatval($xmtotal1 * self::LEGACY_NONCURRENT_RATIO);
                            $mtotal2 = $mtotal - $mtotal1;
                            $non_current2 = floatval($non_current - $non_current1);
                        } else {
                            $mtotal1 = $current1;
                            $mtotal2 = $current - $current1;
                            $non_current2 = floatval($non_current - $non_current1);
                        }

                        $disarray2[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $non_current, "total1" => $non_current1, "total2" => $non_current2);
                    }
                    $disarray1[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);
                } else {
                    $disarray2[] = array("acctcode" => $acctcode, "acctname" => $acctname, "subacctname" => $acctname, "total" => $mtotal, "total1" => $mtotal1, "total2" => $mtotal2);
                }
            }
        }
        $branch = $soi->getBranch($brcode);

        $covered_period = strtoupper(date('F Y', strtotime($cutoffdate)) . ' - ' . date('F Y', strtotime($endcutoff)));

        $header =  [
            "branch_location" => $branch->BusName,
            "title" => "STATEMENT OF FINANCIAL POSITION",
            "cutoffdate" => $cutoffdate,
            "endcutoff" => $endcutoff,
            "previousyear" => $previousyear,
            "draft" => '',
            'print_name' => 'FINANCIAL POSITION',
            'covered_period' => $covered_period,
        ];

        return Pdf::loadView('Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.AssetFinancialPosition', ["disarray1" => $disarray1, "disarray2" => $disarray2, "header" => $header])->setPaper('letter', 'landscape')->stream("bsasset.pdf");
    }

    public function computeBankOverDraft(string $brcode, string $cutoffdate, float $mtotal, string $acctcode): float
    {
        $bankoverdraft = floatval(0 - $mtotal);

        FinGlBackoverdraft::create([
            "brcode" => $brcode,
            "acctcode" => $acctcode,
            "cutoffdate" => $cutoffdate,
            "particulars" => 'TEMPORARY BANK OVERDRAFT',
            "amount" => $bankoverdraft
        ]);

        return 0.00;
    }

    private function computeNonCurrent(string $brcode, string $cutoffdate): array
    {
        $chck = Fin_Contrec::selectRaw("sum(v_current) as vcurrent, sum(non_current) as non_current, sum(cn_lot+cn_plan+cn_plan_plus+cn_gold+cn_epi) as comparemtotal")->where("brcode", $brcode)->whereDate("cutoffdate",  $cutoffdate)->first();

        // API-8: a bare SUM aggregate normally still returns one row (with NULL
        // columns) even when no rows match, but guard defensively in case the
        // query returns no row at all (e.g. driver/edge-case behavior).
        $current = $chck && $chck->vcurrent ? floatval($chck->vcurrent) : 0;
        $non_current = $chck && $chck->non_current ? floatval($chck->non_current) : 0;
        $comparemtotal = $chck && $chck->comparemtotal ? floatval($chck->comparemtotal) : 0;

        $non_current += $comparemtotal != $current + $non_current ? ($comparemtotal - $non_current) - $current : 0;

        return ["current" => $current, "non_current" => $non_current, "comparemtotal" => $comparemtotal];
    }
}
