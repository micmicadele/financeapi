<?php

namespace App\Services\Finance\Kia;

use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGLTrans;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One period-keyed, subcode-bucketed grid over lbCoA, parameterised by
 * PeriodGridConfig so General Ledger (debit/credit) and Budget (amount) share
 * every rule instead of maintaining two copies of it.
 */
class PeriodGridService
{
    private ?LibrariesCtrl $libraries = null;

    public function isPosted(string $brcode, Period $period): bool
    {
        $posted = TFINGLTrans::where('brcode', $brcode)
            ->whereDate('cutoffdate', '=', $period->start())
            ->value('posted');

        return (int) ($posted ?? 0) > 0;
    }

    /** @throws PeriodLockedException */
    public function assertOpen(string $brcode, Period $period): void
    {
        if ($this->isPosted($brcode, $period)) {
            throw new PeriodLockedException('Record already posted!');
        }
    }

    /**
     * Seed any chart-of-accounts row this branch/period doesn't have yet, then
     * return the full grid, formatted for display.
     *
     * @throws PeriodLockedException
     */
    public function extract(PeriodGridConfig $config, string $brcode, Period $period, string $userId): array
    {
        $this->assertOpen($brcode, $period);

        $model = $config->modelClass;
        $table = $config->table();
        $remarks = $userId . ' | ' . Carbon::today()->format('m/d/Y');

        $coaAccounts = LBCoa::select(DB::raw('RTRIM(acctcode) as acctcode, RTRIM(acctname) as acctname'))
            ->orderBy('acctcode')
            ->distinct()
            ->get();

        // Accounts this branch/period already has, fetched once (avoids one count() per account).
        $existing = $model::where('brcode', '=', $brcode)
            ->whereDate('cutoffdate', '=', $period->start())
            ->pluck('acctcode')
            ->map(fn($c) => trim($c))
            ->flip();

        DB::connection('tfinance')->transaction(function () use ($model, $config, $coaAccounts, $existing, $brcode, $period, $remarks) {
            foreach ($coaAccounts as $row) {
                $acctcode = trim($row->acctcode);
                if ($existing->has($acctcode)) {
                    continue;
                }

                $model::create(array_merge(
                    [
                        'brcode' => $brcode,
                        'acctcode' => $acctcode,
                        'particulars' => '',
                        'cutoffdate' => $period->start(),
                        'remarks' => $remarks,
                    ],
                    array_fill_keys($config->valueColumns, 0)
                ));
            }
        });

        $rows = $model::select(array_merge(
            ["$table.uid", 'lbCoA.acctcode', 'lbCoA.acctname', 'particulars'],
            $config->valueColumns
        ))
            ->leftJoin('lbCoA', "$table.acctcode", 'lbCoA.acctcode')
            ->whereDate('cutoffdate', $period->start())
            ->where("$table.brcode", '=', $brcode)
            ->orderBy('uid')
            ->get();

        return $rows->map(function ($row) use ($config) {
            $particulars = trim($row->particulars);
            $out = [
                'uid' => trim($row->uid),
                'acctcode' => trim($row->acctcode),
                'acctname' => $this->appendParticulars(trim($row->acctname), $particulars),
                'particulars' => $particulars,
            ];

            foreach ($config->valueColumns as $col) {
                $out[$col] = number_format((float) $row->$col, 2, '.', '');
            }

            return $out;
        })->all();
    }

    /**
     * Update one cell. The row's own `cutoffdate` — not a client-supplied period —
     * decides whether it's locked, so a stale form can't post a fake open period.
     *
     * @throws PeriodLockedException
     * @throws \InvalidArgumentException
     */
    public function updateValue(PeriodGridConfig $config, string $brcode, string $column, string $acctcode, $uid, float $value): void
    {
        if (!in_array($column, $config->valueColumns, true)) {
            throw new \InvalidArgumentException("Column [$column] is not part of this grid.");
        }

        if ($value < 0) {
            throw new \InvalidArgumentException('Amount cannot be negative');
        }

        $model = $config->modelClass;
        $query = $model::where('brcode', $brcode)
            ->where('acctcode', $acctcode)
            ->where('uid', $uid);

        // CONVERT to varchar (style 23 = ISO 'yyyy-mm-dd') on the DB side: casting
        // to a `date` type isn't enough — this app's dblib/FreeTDS driver still
        // re-stringifies a native date/datetime value as 'Sep  1 2026 12:00:00:AM',
        // which Carbon/Period cannot parse. Converting to a string server-side
        // means the driver has nothing temporal left to reformat. Same pattern as
        // RFVController::fetchRowData's `CONVERT(varchar, rfvdate, 23)`. Eloquent's
        // value() takes the whole raw expression (not the alias) as the attribute
        // key when given a raw column, so fetch via first() and read the alias.
        $row = (clone $query)->first([DB::raw('CONVERT(varchar, cutoffdate, 23) as cutoffdate_cast')]);

        if (!$row) {
            return;
        }

        $this->assertOpen($brcode, Period::fromInput($row->cutoffdate_cast));

        // Query-builder update, not a model instance: these tables have a `uid`
        // column but no `id`, and `$model::first()->update()` builds
        // `WHERE id = NULL` because Eloquent assumes an `id` primary key.
        $query->update([$column => $value]);
    }

    /**
     * Grid rows grouped into display buckets 1–10 by account-code prefix, for the
     * printed forms. Uses an inner join (unlike extract()'s left join) — a row
     * with no matching chart-of-accounts entry has nothing to print.
     */
    public function bucketedRows(PeriodGridConfig $config, string $brcode, Period $period): array
    {
        $model = $config->modelClass;
        $table = $config->table();

        $entries = $model::select(array_merge(
            ["$table.acctcode", "$table.particulars", 'lbCoA.acctname'],
            array_map(fn($c) => "$table.$c", $config->valueColumns)
        ))
            ->join('lbCoA', "$table.acctcode", '=', 'lbCoA.acctcode')
            ->where("$table.brcode", $brcode)
            ->whereDate("$table.cutoffdate", $period->start())
            ->orderBy("$table.uid")
            ->get();

        $grouped = [];
        foreach ($entries as $entry) {
            $acctcode = trim($entry->acctcode);
            $acctname = $this->appendParticulars(trim($entry->acctname), trim($entry->particulars));

            $bucket = $this->subcodeBucket((float) substr($acctcode, 0, 4));
            if ($bucket === null) {
                continue;
            }

            $row = ['acctcode' => $acctcode, 'acctname' => $acctname];
            foreach ($config->valueColumns as $col) {
                $row[$col] = (float) $entry->$col;
            }

            $grouped[$bucket][] = $row;
        }

        return $grouped;
    }

    /** Always an object, whether getBranchDetails() found a branch or fell back to an array. */
    public function branchDetails(string $brcode): object
    {
        $details = $this->libraries()->getBranchDetails($brcode);

        return is_object($details) ? $details : (object) $details;
    }

    private function libraries(): LibrariesCtrl
    {
        return $this->libraries ??= new LibrariesCtrl();
    }

    // Appends " - particulars" to an account name when particulars are present.
    private function appendParticulars(string $acctname, string $particulars): string
    {
        return $particulars !== '' ? "$acctname - $particulars" : $acctname;
    }

    // Maps account-code prefix (first 4 chars as float) to a display bucket 1–10.
    // Buckets align to account classes: 100s=1, 200s=2, …, 900s=9, 1000+=10.
    // Public: viewAnnual()'s year-spanning SUM/groupBy query doesn't fit this grid's
    // per-period shape, so it buckets its own rows but still needs this mapping.
    public function subcodeBucket(float $subcode): ?int
    {
        if ($subcode < 100) {
            return null;
        }

        return min(10, intdiv((int) $subcode, 100));
    }
}
