<?php

namespace App\Http\Controllers\Finance\Gardens\AccountsReceivable\CRJ;

use App\Http\Controllers\Controller;
use App\Services\Finance\CRJCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class CRJCachingCtrl extends Controller
{
    public function __construct(private readonly CRJCacheService $cache) {}

    // =========================================================================
    // GET /api/accounts-receivable/crj/cache/status?brcode=&period=
    // =========================================================================

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brcode' => 'required|string|max:10',
            'start_period' => 'nullable|string|regex:/^\d{4}-\d{2}$/',
            'end_period' => 'nullable|string|regex:/^\d{4}-\d{2}$/',
        ]);

        $brcode = trim($validated['brcode']);
        $startPeriod = $validated['start_period'] ?? date('Y-m');
        $endPeriod = $validated['end_period'] ?? $startPeriod;

        $isOnCooldown  = $this->cache->isOnCooldown($brcode, $startPeriod);
        $warmedAt      = $this->cache->getWarmedAt($brcode, $startPeriod);
        $remaining     = $isOnCooldown ? $this->cache->getCooldownRemainingMinutes($brcode, $startPeriod) : 0;
        $cachedPrints  = $this->cache->getCachedPrintTypes($brcode, $startPeriod, $endPeriod);
        $cachedPdfs    = $this->cache->getCachedPdfFiles($brcode, $startPeriod, $endPeriod);

        return response()->json([
            'brcode'                    => $brcode,
            'start_period'              => $startPeriod,
            'end_period'                => $endPeriod,
            'is_on_cooldown'            => $isOnCooldown,
            'warmed_at'                 => $warmedAt,
            'cooldown_remaining_minutes' => $remaining,
            'cached_print_types'        => $cachedPrints,
            'cached_pdf_files'          => $cachedPdfs,
        ]);
    }

    // =========================================================================
    // POST /api/accounts-receivable/crj/cache/warm
    // Body: { "brcode": "...", "period": "YYYY-MM" (optional), "force": true (optional) }
    // =========================================================================

    public function warmCache(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brcode' => 'required|string|max:10',
            'period' => 'nullable|string|regex:/^\d{4}-\d{2}$/',
            'force'  => 'nullable|boolean',
        ]);

        $brcode = trim($validated['brcode']);
        $period = $validated['period'] ?? date('Y-m');
        $force  = (bool) ($validated['force'] ?? false);

        if (!$force && $this->cache->isOnCooldown($brcode, $period)) {
            $remaining = $this->cache->getCooldownRemainingMinutes($brcode, $period);
            return response()->json([
                'message'                   => 'Cache is on cooldown. Use force=true to override.',
                'brcode'                    => $brcode,
                'period'                    => $period,
                'cooldown_remaining_minutes' => $remaining,
            ], 429);
        }

        $options = ['--brcode' => $brcode, '--period' => $period];
        if ($force) {
            $options['--force'] = true;
        }

        try {
            Artisan::call('crj:cache', $options);
            $output = trim(Artisan::output());
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Cache warm failed: ' . $e->getMessage(),
                'brcode'  => $brcode,
                'period'  => $period,
            ], 500);
        }

        return response()->json([
            'message' => 'Cache warm completed.',
            'brcode'  => $brcode,
            'period'  => $period,
            'output'  => $output,
        ]);
    }

    // =========================================================================
    // DELETE /api/accounts-receivable/crj/cache/clear
    // Body: { "brcode": "...", "period": "YYYY-MM" (optional) }
    // =========================================================================

    public function clearCache(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brcode' => 'required|string|max:10',
            'start_period' => 'nullable|string|regex:/^\d{4}-\d{2}$/',
            'end_period' => 'nullable|string|regex:/^\d{4}-\d{2}$/',
        ]);

        $brcode = trim($validated['brcode']);
        $startPeriod = $validated['start_period'] ?? date('Y-m');
        $endPeriod = $validated['end_period'] ?? $startPeriod;

        try {
            $this->cache->clearBranchCache($brcode, $startPeriod, $endPeriod);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Clear failed: ' . $e->getMessage(),
                'brcode'  => $brcode,
                'start_period' => $startPeriod,
                'end_period' => $endPeriod,
            ], 500);
        }

        return response()->json([
            'message' => 'Cache cleared.',
            'brcode'  => $brcode,
            'start_period' => $startPeriod,
            'end_period' => $endPeriod,
        ]);
    }
}
