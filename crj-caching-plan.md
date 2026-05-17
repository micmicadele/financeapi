# Plan: Refactor CRJPrintingExpandCtrl.php

## TL;DR
Refactor `CRJPrintingExpandCtrl.php` to match the same standard applied to `CRJPrinting1Ctrl.php`: POST route, typed signatures, O(1) COA lookup, SRP decomposition. Extract functions that are identical/near-identical to `CRJPrinting1Ctrl` (formatOrDash, parseFormattedAmount, crjHeadUidSubquery, buildChartOfAccountsMap-like logic) into `CashReceiptsJournalHelpers.php` so both controllers share them without duplication.

---

## Phase 1 – Extract shared helpers into CashReceiptsJournalHelpers.php

**1a.** Add `formatOrDash(float $value, int $decimals = 2): string` to Helpers.
**1b.** Add `parseFormattedAmount(string $value): float` to Helpers.
**1c.** Add `crjHeadUidSubquery(string $brcode, string $orsrc, string $date1, string $date2): \Closure` to Helpers.
**1d.** Add `buildCoaTemplateFromSundries(array $brcodes, string $date1, string $date2): array` to Helpers — keyed by acctcode, includes fixed accounts. Usable by both controllers (Ctrl1 uses single brcode; Expand uses array of brcodes).
**1e.** Add `resolveGprAndDevcostByAreaId(string $brcode, string $areaid, int $contyear, int $repyear): array` to Helpers — consolidates the `getAreaGPR` / `resolveGprAndDevcost` duplication.
**1f.** Add `computeCashLotCount(string $brcode, string $orsrc, string $areaid, int $contyear, string $date1, string $date2): int` to Helpers.
**1g.** Add `computeLotDiscount(string $brcode, string $orsrc, string $areaid, int $contyear, string $date1, string $date2): float` to Helpers.
**1h.** Remove `getBranch()` from `CRJPrintingExpandCtrl` (it's already in Helpers and returns identical data).

---

## Phase 2 – Refactor CRJPrintingExpandCtrl.php

**2a. Route → POST + validation.**
- Remove URL params `($company_code, $brcode, $start_period, $end_period)` from method signature.
- Accept `Request $request`, validate, extract params.
- Route in `kerby_routes.php`: change `Route::get('crjprint1_expand/{...}')` → `Route::post('crjprint1_expand')`.

**2b. Constructor cleanup.**
- Remove `DBConfigCtrl $db_conn` (unused).
- Keep only `CashReceiptsJournalHelpers $helpers`.

**2c. Fix `otherbrcode` collection bug.**
- Both branches of `if ($ctrbr == 0) / else` are identical. Replace with simple `$otherBranches[] = trim($gpr->brcode)`.

**2d. Fix existence check.**
- `CRJHead::first()` used to test record existence — replace with `->exists()`. Also fix the string return `"NO DATA FOUND!"` → JSON response.

**2e. Fix O(n²) COA lookup.**
- Replace linear inner `for` loop in sundry aggregation with keyed `$coaMap[$code]` lookup (same fix as Ctrl1).
- Bug fix: `$newdr`/`$newcr` computed but never stored back — fix by writing `$coaMap[$code]['debit'] += $dr`.

**2f. Decompose `CRJPrintingExpand()`.**
- Extract: `buildCrjEntriesForArea()`, `buildOrSourceBlock()`, `buildBookEntriesBlock()`, `buildExpandJvEntries()`.
- `buildExpandJvEntries()` is Expand-specific (includes crypt lines `200 400-04` / `400 100-10` not in Ctrl1).

**2g. Fix undefined `$rsltype` scope.**
- `$rsltype` is set inside a nested `if ($lottype != "epi")` block but referenced outside in `$computation_data`. Initialize to `null` before the loop.

**2h. Fix `lottype` determination.**
- Expand uses `lottype` (values: `epi`, `lot`, `crypt`, `entomb`) while Ctrl1 uses `cntype` (`epi` / `''`). Keep Expand's richer `lottype` for the crypt/entomb GPR split. Consistent naming: rename `$lottype` → `$contractLotType`.

**2i. Fix `discountGrossProfitComputation` empty subquery.**
- The `whereIn` subquery for areaid filtering is empty `{}` — fill in the correct filter (`bookcode = $brcode`).

**2j. Remove `plusGrossProfitComputation` dead method.**
- `plusGrossProfitComputation` is never called; its logic is folded into `planAndPlusGrossProfitComputation`. Delete it.

**2k. Replace `getTotalDrCr` (output via pass-by-ref) with `Helpers::getSundries` already in helpers.**
- `getTotalDrCr` duplicates `CashReceiptsJournalHelpers::getSundries`. Delete local version and delegate.

---

## Relevant files

- `app/Http/Controllers/Finance/Gardens/AccountsReceivable/CRJ/Printing/CRJPrintingExpandCtrl.php` — primary target
- `app/Http/Controllers/Finance/Gardens/AccountsReceivable/CRJ/CashReceiptsJournalHelpers.php` — shared helpers destination
- `app/Http/Controllers/Finance/Gardens/AccountsReceivable/CRJ/Printing/CRJprinting1Ctrl.php` — already refactored; pattern reference
- `routes/kerby_routes.php` — route change GET → POST

---

## Verification
1. `php -l CRJPrintingExpandCtrl.php` — no parse errors
2. `php -l CashReceiptsJournalHelpers.php` — no parse errors
3. Confirm no controller-local `getBranch()` remains
4. Confirm `otherBranches` has no duplicate-branch logic
5. Confirm `$rsltype` is always defined before use in `$computation_data`
6. Confirm `discountGrossProfitComputation` subquery is non-empty
7. Hit POST `/crjprint1_expand` via Postman; assert 200 + PDF stream

---

## Decisions
- **Crypt/entomb totals kept in Expand only** — Ctrl1 does not have crypt GPR; the extra fields (`totalgprcrypt`, `totalevat_crypt`, etc.) are Expand-specific and stay in the controller.
- **`getSundries()` in Helpers** already exists and can replace `getTotalDrCr` — use it directly.
- **Shared formatting helpers** go into Helpers so both Ctrl1 and Expand use them, avoiding the scenario where Ctrl1 has `formatOrDash` but Expand doesn't.
- **`buildCoaTemplateFromSundries` signature** takes `array $brcodes` (works for single-element array for Ctrl1 and multi-element for Expand).
