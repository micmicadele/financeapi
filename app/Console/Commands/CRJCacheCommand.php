<?php

namespace App\Console\Commands;

use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\CashReceiptsJournalCtrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJprinting1Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting11_09182018;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrinting2Ctrl;
use App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ\Printing\CRJPrintingExpandCtrl;
use App\Models\Finance\areaGPR;
use App\Models\Libraries\PIS\LBBranch;
use App\Services\Finance\CRJCacheService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CRJCacheCommand extends Command
{
    protected $signature = 'crj:cache
                            {--brcode= : Single branch code to warm (omit for all active branches)}
                            {--period= : Year-month to warm, e.g. 2026-05 (omit for current month)}
                            {--force   : Bypass the 12-hour cooldown}';

    protected $description = 'Pre-extract and cache CRJ data + PDFs for fast printing. Runs automatically at 07:00 daily.';

    // Branches that use crjprint11 (crypt-capable)
    private const CRYPT_BRANCHES = ['002', '004', '011'];

    public function __construct(private readonly CRJCacheService $cache)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $period    = $this->option('period') ?? date('Y-m');
        $brcodeOpt = $this->option('brcode');
        $force     = (bool) $this->option('force');

        [$firstOfMonth, $lastOfMonth] = $this->periodToDates($period);

        $branches = $brcodeOpt
            ? [['BrCode' => $brcodeOpt]]
            : $this->fetchActiveBranches();

        if (empty($branches)) {
            $this->error('No active branches found.');
            return self::FAILURE;
        }

        $this->info(sprintf(
            'CRJ cache warm — period: %s (%s → %s) — %d branch(es)',
            $period,
            $firstOfMonth,
            $lastOfMonth,
            count($branches)
        ));

        $successCount = 0;
        $errorCount   = 0;

        foreach ($branches as $branch) {
            $brcode = is_array($branch) ? $branch['BrCode'] : $branch->BrCode;
            $brcode = trim($brcode);

            if ($brcode === '001') {
                $this->line("  [{$brcode}] Skipped — Head Office");
                continue;
            }

            if (!$force && $this->cache->isOnCooldown($brcode, $period)) {
                $remaining = $this->cache->getCooldownRemainingMinutes($brcode, $period);
                $this->line("  [{$brcode}] Skipped — on cooldown ({$remaining} min remaining)");
                continue;
            }

            $this->line("  [{$brcode}] Warming...");

            try {
                // Step 1: Extract — populate fin_tbl_crj* tables from IARS
                $this->runExtraction($brcode, $firstOfMonth, $lastOfMonth);
                $this->line("  [{$brcode}] Extraction OK");

                // Step 2: Warm Layer 1 shared caches for this branch
                $this->warmSharedCaches($brcode);

                // Step 3: Warm Layer 2 + 3 for each applicable print type
                $this->warmPrintCaches($brcode, $firstOfMonth, $lastOfMonth, $period, $force);
                $this->line("  [{$brcode}] Print cache OK");

                // Step 4: Mark warmed (sets cooldown)
                $this->cache->markWarmed($brcode, $period);

                $this->info("  [{$brcode}] Done");
                $successCount++;
            } catch (Throwable $e) {
                $this->error("  [{$brcode}] ERROR: " . $e->getMessage());
                $errorCount++;
            }
        }

        $this->line('');
        $this->info("Finished: {$successCount} OK, {$errorCount} error(s).");

        return $errorCount > 0 ? self::FAILURE : self::SUCCESS;
    }

    // =========================================================================
    // Step 1 — Extraction
    // =========================================================================

    private function runExtraction(string $brcode, string $dateFrom, string $dateTo): void
    {
        $ctrl    = app(CashReceiptsJournalCtrl::class);
        $result  = $ctrl->getAllData(new Request([
            'brcode'       => $brcode,
            'start_period' => $dateFrom,
            'end_period'   => $dateTo,
        ]));

        // getAllData returns a JsonResponse on error conditions
        if ($result instanceof JsonResponse) {
            $data = $result->getData(true);
            $msg  = $data['message'] ?? 'Unknown extraction error';

            // "No records found" is acceptable — branch may have no ORs this period
            if (str_contains(strtolower($msg), 'unposted')) {
                throw new \RuntimeException($msg);
            }

            $this->line("  [{$brcode}]   Extraction note: {$msg}");
        }
    }

    // =========================================================================
    // Step 2 — Warm Layer 1 shared caches
    // =========================================================================

    private function warmSharedCaches(string $brcode): void
    {
        // areaGPR collection for the branch
        $this->cache->getAreaGprCollection($brcode);

        // Lot-type map from remote IARS DB (only matters for crypt branches,
        // but warming it for all branches costs little — one remote SELECT)
        try {
            $this->cache->getLotTypeMap($brcode);
        } catch (Throwable) {
            // Remote DB may be unavailable — non-fatal for non-crypt branches
        }
    }

    // =========================================================================
    // Step 3 — Warm per-print-type caches (Layer 2 + 3)
    // =========================================================================

    private function warmPrintCaches(string $brcode, string $dateFrom, string $dateTo, string $period, bool $force): void
    {
        $companyCode = '001'; // Use full GPR computation path

        $isCrypt = in_array($brcode, self::CRYPT_BRANCHES, true);

        // Determine which print types apply for this branch
        $printTypes = [];

        if ($isCrypt) {
            $printTypes[] = 'crjprint11';
        } else {
            $printTypes[] = 'crjprint1';
            $printTypes[] = 'crjprint11_09182018'; // non-crypt branches: lots + plan/plus GPR
        }

        // Check for expansion areas
        $hasExpansion = areaGPR::where('brcode', $brcode)->where('expansion', 1)->exists();
        if ($hasExpansion) {
            $printTypes[] = 'crjprint2';
        }

        // Check for cross-branch expansion (this branch is a bookcode for others)
        $hasCrossBranch = areaGPR::where('bookcode', $brcode)
            ->where('brcode', '<>', $brcode)
            ->exists();
        if ($hasCrossBranch) {
            $printTypes[] = 'crjprint1_expand';
        }

        foreach ($printTypes as $printType) {
            // --force: evict stale PDF + view-data cache so fresh compute always runs.
            // This is required for JV re-generation after a bug fix — without it,
            // a previously cached period would be skipped even on a forced warm.
            if ($force) {
                $this->cache->evictPrintCache($brcode, $companyCode, $printType, $dateFrom, $dateTo);
            }

            // Skip if already cached (and not forced)
            if ($this->cache->getPdfPath($brcode, $companyCode, $printType, $dateFrom, $dateTo) !== null) {
                $this->line("  [{$brcode}]   {$printType} — already cached, skipping");
                continue;
            }

            try {
                $this->buildAndCachePrint($brcode, $companyCode, $dateFrom, $dateTo, $period, $printType);
                // Verify the PDF was actually stored (controller may have returned 404 with no data)
                if ($this->cache->getPdfPath($brcode, $companyCode, $printType, $dateFrom, $dateTo) !== null) {
                    $this->line("  [{$brcode}]   {$printType} — cached");
                } else {
                    $this->warn("  [{$brcode}]   {$printType} — no records found, skipped");
                }
            } catch (Throwable $e) {
                $this->warn("  [{$brcode}]   {$printType} — WARNING: " . $e->getMessage());
            }
        }
    }

    private function buildAndCachePrint(
        string $brcode,
        string $companyCode,
        string $dateFrom,
        string $dateTo,
        string $period,
        string $printType
    ): void {
        $request = Request::create('/cache-warm', 'POST', [
            'company_code' => $companyCode,
            'brcode'       => $brcode,
            'start_period' => $dateFrom,
            'end_period'   => $dateTo,
            'user_id'      => 'scheduler',
        ]);

        // Temporarily override request binding so controller validation works
        app()->instance('request', $request);

        $ctrl = match ($printType) {
            'crjprint1'           => app(CRJprinting1Ctrl::class),
            'crjprint11'          => app(CRJPrinting11Ctrl::class),
            'crjprint11_09182018' => app(CRJPrinting11_09182018::class),
            'crjprint2'           => app(CRJPrinting2Ctrl::class),
            'crjprint1_expand'    => app(CRJPrintingExpandCtrl::class),
        };

        $method = match ($printType) {
            'crjprint1'           => 'CRJPrinting1',
            'crjprint11'          => 'CRJPrinting11',
            'crjprint11_09182018' => 'CRJPrinting11_09182018',
            'crjprint2'           => 'CRJPrinting2',
            'crjprint1_expand'    => 'CRJPrintingExpand',
        };

        // Call the controller — it stores view data + PDF via CRJCacheService internally
        $ctrl->$method($request);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function periodToDates(string $period): array
    {
        // $period format: 'Y-m' e.g. '2026-05'
        $firstOfMonth = $period . '-01';
        $lastOfMonth  = date('Y-m-t', strtotime($firstOfMonth));

        return [$firstOfMonth, $lastOfMonth];
    }

    private function fetchActiveBranches(): array
    {
        return LBBranch::select('BrCode')
            ->whereNotIn('BrCode', ['001'])
            ->orderBy('BrCode')
            ->get()
            ->toArray();
    }
}
