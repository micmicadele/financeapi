<?php

namespace App\Services\Finance\AccountsReceivable\CRJ;

use App\Models\Expand;
use App\Models\Finance\areaGPR;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Finance\ORSource;
use App\Models\Finance\SJHead;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CRJCacheService
{
    private const COOLDOWN_SECONDS  = 3600; // 1 hour
    private const TTL_LONG          = 86400; // 24 hours  – mostly static lookup tables
    private const TTL_MEDIUM        = 43200; // 12 hours  – period-scoped data
    private const PDF_DISK          = 'local';
    private const PDF_BASE_DIR      = 'crj-cache';

    // =========================================================================
    // Layer 1 — Shared lookup caches (small, reusable across print types)
    // =========================================================================

    public function getOrSourceName(string $sourcecode): string
    {
        return Cache::remember(
            'crj_orsource_' . $sourcecode,
            self::TTL_LONG,
            fn() => strtoupper(trim(
                ORSource::where('sourcecode', $sourcecode)->value('sourcename') ?? ''
            ))
        );
    }

    public function getAreaGprCollection(string $brcode): \Illuminate\Support\Collection
    {
        return Cache::remember(
            'crj_areagpr_' . $brcode,
            self::TTL_MEDIUM,
            fn() => areaGPR::where('brcode', $brcode)->get()
        );
    }

    public function getLbCoaName(string $acctcode): string
    {
        return Cache::remember(
            'crj_lbcoa_' . preg_replace('/\s+/', '_', $acctcode),
            self::TTL_LONG,
            function () use ($acctcode) {
                $coa = LBCoa::where('acctcode', $acctcode)->first();
                return $coa
                    ? trim(str_replace(['Ã\'', '/', "'"], ['N', '|', '`'], $coa->acctname ?? ''))
                    : '';
            }
        );
    }

    /**
     * Loads the IARS lot-type map (areaid → 'crypt'|'entombment') for crjprint11.
     * Keyed by areaid. tExpand pre-check in resolveLotType() handles EPI crypt.
     * Case-insensitive WHERE so 'CRYPT'/'Crypt' in CS_AS collations are matched.
     * This is a cross-network query to SQL Server — worth caching.
     */
    public function getLotTypeMap(string $brcode): array
    {
        return Cache::remember(
            'crj_lottypemap_' . $brcode,
            self::TTL_MEDIUM,
            function () use ($brcode) {
                $rows = DB::connection($brcode)->table('dbo.tLots')
                    ->selectRaw('RTRIM(AreaId) as AreaId, RTRIM(LotType) as LotType')
                    ->whereRaw("LOWER(RTRIM(LotType)) IN ('entombment', 'crypt')")
                    ->distinct()
                    ->get();

                $map = [];
                foreach ($rows as $row) {
                    $map[strtolower(trim($row->AreaId))] = $row->LotType;
                }
                return $map;
            }
        );
    }

    /**
     * Returns true when the contract has an EPI flag in fin_tbl_sjhead.
     * Called per-OR in crjprint11's resolveLotType() — this converts N round-trips
     * to N cache reads after the first warm.
     */
    public function getEpiFlag(string $brcode, string $contnumber): bool
    {
        if ($contnumber === '') {
            return false;
        }

        return Cache::remember(
            'crj_epi_' . $brcode . '_' . $contnumber,
            self::TTL_MEDIUM,
            fn() => SJHead::where('contno', $contnumber)
                ->where('brcode', $brcode)
                ->where('epi', 1)
                ->exists()
        );
    }

    /**
     * Pre-loads tExpand rows (BookCode=$brcode) for a branch into a map (areaid → 'epi'|'crypt').
     * Used by resolveLotType() to classify EPI vs crypt lots when SJHead has no EPI flag.
     * tExpand is tiny (≤10 rows per branch) so a full preload is safe.
     */
    public function getExpandMap(string $brcode): array
    {
        return Cache::remember(
            'crj_expandmap_' . $brcode,
            self::TTL_MEDIUM,
            function () use ($brcode) {
                $rows = Expand::where('BrCode', $brcode)
                    ->where('BookCode', $brcode)
                    ->get();

                $map = [];
                foreach ($rows as $row) {
                    $areaId        = strtolower(trim($row->AreaId));
                    $map[$areaId]  = trim($row->reporttag) == 'EPI' ? 'epi' : 'crypt';
                }
                return $map;
            }
        );
    }

    // =========================================================================
    // Layer 2 — View-data array (the computed PHP array passed to Blade/dompdf)
    // =========================================================================

    public function getViewData(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period): ?array
    {
        return Cache::get($this->viewDataKey($brcode, $company_code, $print_type, $start_period, $end_period));
    }

    public function storeViewData(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period, array $data): void
    {
        Cache::put(
            $this->viewDataKey($brcode, $company_code, $print_type, $start_period, $end_period),
            $data,
            self::TTL_MEDIUM
        );
    }

    // =========================================================================
    // Layer 3 — PDF binary stored as a real file (PDFs are multi-MB)
    // =========================================================================

    public function getPdfPath(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period): ?string
    {
        $metaKey = $this->pdfMetaKey($brcode, $company_code, $print_type, $start_period, $end_period);
        $path = Cache::get($metaKey);

        if ($path && Storage::disk(self::PDF_DISK)->exists($path)) {
            return storage_path('app/' . $path);
        }

        return null;
    }

    /**
     * Writes the PDF bytes to disk and stores the path in cache.
     * Returns the absolute path.
     */
    public function storePdf(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period, string $pdfBytes): string
    {
        $relativePath = self::PDF_BASE_DIR . '/' . $brcode . '/' . $start_period . '_' . $end_period . '/' . $company_code . '_' . $print_type . '.pdf';
        Storage::disk(self::PDF_DISK)->put($relativePath, $pdfBytes);

        Cache::put(
            $this->pdfMetaKey($brcode, $company_code, $print_type, $start_period, $end_period),
            $relativePath,
            self::TTL_MEDIUM
        );

        return storage_path('app/' . $relativePath);
    }

    // =========================================================================
    // Cooldown management
    // =========================================================================

    public function isOnCooldown(string $brcode, string $period): bool
    {
        return Cache::has($this->cooldownKey($brcode, $period));
    }

    public function getCooldownRemainingMinutes(string $brcode, string $period): int
    {
        $warmedAt = Cache::get($this->cooldownKey($brcode, $period));
        if (!$warmedAt) {
            return 0;
        }

        $expiresAt = Carbon::parse($warmedAt)->addSeconds(self::COOLDOWN_SECONDS);
        $remaining = (int) now()->diffInMinutes($expiresAt, false);

        return max(0, $remaining);
    }

    public function getWarmedAt(string $brcode, string $period): ?string
    {
        return Cache::get($this->cooldownKey($brcode, $period));
    }

    public function markWarmed(string $brcode, string $period): void
    {
        Cache::put(
            $this->cooldownKey($brcode, $period),
            now()->toIso8601String(),
            self::COOLDOWN_SECONDS
        );
    }

    // =========================================================================
    // Cache clearing
    // =========================================================================

    /**
     * Evicts Layer 2 (view data) and Layer 3 (PDF path) cache for a single
     * print type. Used by the warm command when --force is specified, so that
     * fresh compute always runs and JV entries are always re-generated.
     */
    public function evictPrintCache(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period): void
    {
        Cache::forget($this->viewDataKey($brcode, $company_code, $print_type, $start_period, $end_period));
        Cache::forget($this->pdfMetaKey($brcode, $company_code, $print_type, $start_period, $end_period));
    }

    public function clearBranchCache(string $brcode, string $start_period, string $end_period): void
    {
        // Forget cooldown + view-data keys for all known print types
        $printTypes = ['crjprint1', 'crjprint11', 'crjprint11_09182018', 'crjprint2', 'crjprint1_expand'];
        $companyCodes = ['001', 'xxx'];

        Cache::forget($this->cooldownKey($brcode, $start_period));
        Cache::forget('crj_areagpr_' . $brcode);
        Cache::forget('crj_lottypemap_' . $brcode);
        Cache::forget('crj_expandmap_' . $brcode);

        foreach ($printTypes as $pt) {
            foreach ($companyCodes as $cc) {
                Cache::forget($this->viewDataKey($brcode, $cc, $pt, $start_period, $end_period));
                Cache::forget($this->pdfMetaKey($brcode, $cc, $pt, $start_period, $end_period));
            }
        }

        // Delete PDF files for this branch+period
        $dir = self::PDF_BASE_DIR . '/' . $brcode . '/' . $start_period . '_' . $end_period;
        if (Storage::disk(self::PDF_DISK)->exists($dir)) {
            Storage::disk(self::PDF_DISK)->deleteDirectory($dir);
        }
    }

    public function getCachedPrintTypes(string $brcode, string $start_period, string $end_period): array
    {
        $printTypes  = ['crjprint1', 'crjprint11', 'crjprint11_09182018', 'crjprint2', 'crjprint1_expand'];
        $companyCodes = ['001', 'xxx'];
        $found = [];

        foreach ($printTypes as $pt) {
            foreach ($companyCodes as $cc) {
                if (Cache::has($this->viewDataKey($brcode, $cc, $pt, $start_period, $end_period))) {
                    $found[] = $pt . ' (' . $cc . ')';
                }
            }
        }

        return $found;
    }

    public function getCachedPdfFiles(string $brcode, string $start_period, string $end_period): array
    {
        $dir = self::PDF_BASE_DIR . '/' . $brcode . '/' . $start_period . '_' . $end_period;
        if (!Storage::disk(self::PDF_DISK)->exists($dir)) {
            return [];
        }

        return Storage::disk(self::PDF_DISK)->files($dir);
    }

    // =========================================================================
    // Private key builders
    // =========================================================================

    private function viewDataKey(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period): string
    {
        return "crj_viewdata_{$brcode}_{$company_code}_{$print_type}_{$start_period}_{$end_period}";
    }

    private function pdfMetaKey(string $brcode, string $company_code, string $print_type, string $start_period, string $end_period): string
    {
        return "crj_pdf_path_{$brcode}_{$company_code}_{$print_type}_{$start_period}_{$end_period}";
    }

    private function cooldownKey(string $brcode, string $period): string
    {
        return "crj_cache_warmed_at_{$brcode}_{$period}";
    }
}
