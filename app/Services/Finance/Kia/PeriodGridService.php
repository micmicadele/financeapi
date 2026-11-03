<?php

namespace App\Services\Finance\Kia;

use App\Http\Controllers\Helpers\LibrariesCtrl;
use App\Models\Libraries\Finance\LBCoa;
use App\Models\Libraries\Finance\TFINGLTrans;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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

        $row = (clone $query)->first([DB::raw('CONVERT(varchar, cutoffdate, 23) as cutoffdate_cast')]);

        if (!$row) {
            return;
        }

        $this->assertOpen($brcode, Period::fromInput($row->cutoffdate_cast));


        $query->update([$column => $value]);
    }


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

    public function subcodeBucket(float $subcode): ?int
    {
        if ($subcode < 100) {
            return null;
        }

        return min(10, intdiv((int) $subcode, 100));
    }
}
