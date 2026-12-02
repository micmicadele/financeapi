<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JvDvsharing extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tJvDvsharing';
    public $timestamps = false;
    private static ?bool $hasCancelledColumn = null;
    protected $fillable = [
        'source',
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

    public static function hasCancelledColumn(): bool
    {
        if (self::$hasCancelledColumn === null) {
            self::$hasCancelledColumn = Schema::connection('tfinance')
                ->hasColumn('tJvDvSharing', 'cancelled');
        }

        return self::$hasCancelledColumn;
    }

    public static function applyCancelledFilter($query, string $column = 'cancelled')
    {
        if (self::hasCancelledColumn()) {
            $query->where($column, 0);
        }

        return $query;
    }

    public static function transferSummaryBranches(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        $query = self::from('tJvDvSharing as sharing')
            ->leftJoin('PIS.dbo.lbBranch as branch', 'sharing.source', '=', 'branch.BrCode')
            ->select(
                DB::raw('RTRIM(sharing.source) as brcode'),
                DB::raw('RTRIM(branch.BrLoc) as branchLocation')
            )
            ->where('sharing.source', '<>', $sourceBrcode)
            ->where('sharing.jvno', '>=', $periodStart)
            ->where('sharing.jvno', '<', $nextPeriodStart);

        return self::applyCancelledFilter($query, 'sharing.cancelled')
            ->groupBy('sharing.source', 'branch.BrLoc')
            ->orderBy('branch.BrLoc')
            ->get()
            ->values();
    }

    public static function transferSummaryAccounts(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        $query = self::from('tJvDvSharing as sharing')
            ->leftJoin('lbCoA as coa', 'coa.acctcode', '=', 'sharing.acctcode')
            ->select(
                DB::raw('RTRIM(sharing.acctcode) as acctcode'),
                DB::raw("RTRIM(COALESCE(MAX(coa.acctname), MAX(sharing.acctname), '')) as acctname")
            )
            ->where('sharing.source', '<>', $sourceBrcode)
            ->where('sharing.jvno', '>=', $periodStart)
            ->where('sharing.jvno', '<', $nextPeriodStart);

        return self::applyCancelledFilter($query, 'sharing.cancelled')
            ->groupBy('sharing.acctcode')
            ->orderByRaw('TRY_CAST(LEFT(sharing.acctcode, 4) AS int)')
            ->orderBy('sharing.acctcode')
            ->get();
    }

    public static function transferSummaryAmounts(string $sourceBrcode, string $bookdate)
    {
        [$periodStart, $nextPeriodStart] = self::jvNoPeriodBounds($bookdate);

        $query = self::query()
            ->select(
                DB::raw('RTRIM(source) as source'),
                DB::raw('RTRIM(acctcode) as acctcode'),
                DB::raw('ROUND(SUM(COALESCE(debit, 0) - COALESCE(credit, 0)), 2) as amount'),
                DB::raw('ROUND(SUM(CASE WHEN debit > 0 THEN debit ELSE 0 END + CASE WHEN credit < 0 THEN -credit ELSE 0 END), 2) as debit_amount'),
                DB::raw('ROUND(SUM(CASE WHEN credit > 0 THEN credit ELSE 0 END + CASE WHEN debit < 0 THEN -debit ELSE 0 END), 2) as credit_amount')
            )
            ->where('source', '<>', $sourceBrcode)
            ->where('jvno', '>=', $periodStart)
            ->where('jvno', '<', $nextPeriodStart);

        return self::applyCancelledFilter($query)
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
