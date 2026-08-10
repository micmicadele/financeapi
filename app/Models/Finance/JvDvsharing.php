<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class JvDvsharing extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tJvDvsharing';
    protected $fillable = [
        'brcode',
        'jvno',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'uid',
        'cancelled',
        'canceldate',
    ];

    public static function transferSummaryBranches(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        return self::from('tJvDvSharing as sharing')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'sharing.source', '=', 'branch.BrCode')
            ->select(
                DB::raw('RTRIM(sharing.source) as brcode'),
                DB::raw('RTRIM(branch.BrLoc) as branchLocation')
            )
            ->where('sharing.source', '<>', $sourceBrcode)
            ->where('sharing.jvno', '>=', $periodStart)
            ->where('sharing.jvno', '<', $nextPeriodStart)
            ->where('sharing.cancelled', 0)
            ->groupBy('sharing.source', 'branch.BrLoc')
            ->orderBy('branch.BrLoc')
            ->get()
            ->values();
    }

    public static function transferSummaryAccounts(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        return self::from('tJvDvSharing as sharing')
            ->leftJoin('lbCoA as coa', 'coa.acctcode', '=', 'sharing.acctcode')
            ->select(
                DB::raw('RTRIM(sharing.acctcode) as acctcode'),
                DB::raw("RTRIM(COALESCE(MAX(coa.acctname), MAX(sharing.acctname), '')) as acctname")
            )
            ->where('sharing.source', '<>', $sourceBrcode)
            ->where('sharing.jvno', '>=', $periodStart)
            ->where('sharing.jvno', '<', $nextPeriodStart)
            ->where('sharing.cancelled', 0)
            ->groupBy('sharing.acctcode')
            ->orderByRaw('TRY_CAST(LEFT(sharing.acctcode, 4) AS int)')
            ->orderBy('sharing.acctcode')
            ->get();
    }

    public static function transferSummaryAmounts(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        return self::query()
            ->select(
                DB::raw('RTRIM(source) as source'),
                DB::raw('RTRIM(acctcode) as acctcode'),
                DB::raw('ROUND(SUM(COALESCE(debit, 0) - COALESCE(credit, 0)), 2) as amount')
            )
            ->where('source', '<>', $sourceBrcode)
            ->where('jvno', '>=', $periodStart)
            ->where('jvno', '<', $nextPeriodStart)
            ->where('cancelled', 0)
            ->groupBy('source', 'acctcode')
            ->get()
            ->keyBy(function ($row) {
                return trim($row->source ?? '') . '|' . trim($row->acctcode ?? '');
            });
    }

    private static function jvNoPeriodBounds(string $bookdate): array
    {
        $periodStart = substr(trim($bookdate), 0, 7);
        $nextPeriodStart = date('Y-m', strtotime($periodStart . '-01 +1 month'));

        return [$periodStart, $nextPeriodStart];
    }
}
