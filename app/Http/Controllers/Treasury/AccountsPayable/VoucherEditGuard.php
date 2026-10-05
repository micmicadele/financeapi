<?php

namespace App\Http\Controllers\Treasury\AccountsPayable;

use App\Models\Finance\Gardens\AccountsPayable\TagCheck;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VoucherEditGuard
{
    public static function selectedBranch(Request $request): ?string
    {
        $request->validate(['selectedBranchCode' => 'nullable|string|max:10']);
        $branch = trim($request->input('selectedBranchCode') ?? '');
        return in_array($branch, ['', 'undefined', '1234'], true) ? null : $branch;
    }

    public static function branch(Request $request, string $default): string
    {
        $branch = self::selectedBranch($request) ?? trim($default);
        $request->merge(['brcode' => $branch]);
        return $branch;
    }

    public static function check(Request $request, $head, string $type): void
    {
        $message = null;
        if (!$head) {
            $message = "$type not found.";
        } elseif ((int) $head->cancelled !== 0) {
            $message = "Editing is not allowed. $type has been cancelled.";
        } elseif (self::selectedBranch($request) === null) {
            if ($head->rfvnum && TagCheck::where('rfvNum', $head->rfvnum)
                ->where('BrCode', $head->brcode)->where('TagId', 1)->where('Cancelled', 0)->exists()) {
                $message = "Editing is not allowed. Check for the linked RFV was already printed.";
            } elseif ((int) $head->posted !== 0) {
                $message = "Editing is not allowed. $type has been posted.";
            }
        }
        if ($message) {
            throw ValidationException::withMessages(['voucher' => $message]);
        }
    }
}
