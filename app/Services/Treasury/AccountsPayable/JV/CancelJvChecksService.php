<?php

namespace App\Services\Treasury\AccountsPayable\JV;


use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelJvChecksService
{
    public function cancel(string $branch, ?string $bank, ?string $numbers, $bookDate, ?string $actor): int
    {
        $bank = trim((string) $bank);
        $numbers = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $numbers)), fn ($n) => $n !== '')));
        // Preserve the existing rule: both bank and check number are required.
        if ($bank === '' || !$numbers) {
            return 0;
        }

        $db = DB::connection('tfinance');
        return $db->transaction(function () use ($db, $branch, $bank, $numbers, $actor) {
            $checks = $db->table('tDvChkData')->where('brcode', $branch)
                ->where('bank', $bank)->whereIn('checknumber', $numbers)
                ->orderBy('checknumber')->lockForUpdate()->get();
            foreach ($numbers as $number) {
                $matches = $checks->filter(fn ($check) => trim((string) $check->checknumber) === $number);
                if ($matches->count() !== 1) {
                    throw ValidationException::withMessages(['checkno' => "Check {$number} was not found uniquely for the selected branch and bank."]);
                }
            }

            $updated = 0;
            $affectedDvs = [];
            foreach ($checks as $check) {
                if ((int) $check->checkstatus === 4) {
                    continue;
                }
                $dvNumber = trim((string) $check->dvnumber);
                $dv = $db->table('tDVHead')->where('brcode', $branch)->where('dvnumber', $dvNumber);
                if ($dvNumber !== '' && !$dv->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['checkno' => "The DV linked to check {$check->checknumber} was not found."]);
                }
                $db->table('tDvChkData')->where('uid', $check->uid)->update([
                    'prevchkstat' => $check->checkstatus,
                    'checkstatus' => 4,
                    'cancelledfrom' => 'JV',
                    'cancelledby' => $actor,
                    'cancelledon' => now(),
                ]);
                if ($dvNumber !== '') {
                    $dv->decrement('paidamount', round((float) $check->checkamount, 2));
                    $affectedDvs[$dvNumber] = true;
                }
                $updated++;
            }

            // Evaluate after the whole selection, across all banks for each DV.
            foreach (array_keys($affectedDvs) as $dvNumber) {
                $remaining = $db->table('tDvChkData')->where('brcode', $branch)
                    ->where('dvnumber', $dvNumber)
                    ->where(fn ($query) => $query->whereNull('checkstatus')->orWhere('checkstatus', '<>', 4))
                    ->exists();
                if (!$remaining) {
                    $db->table('tDVHead')->where('brcode', $branch)->where('dvnumber', $dvNumber)->update(['posted' => 0]);
                }
            }
            return $updated;
        });
    }
}
