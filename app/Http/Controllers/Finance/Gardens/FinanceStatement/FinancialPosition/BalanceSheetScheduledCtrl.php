<?php

namespace App\Http\Controllers\Finance\Gardens\FinanceStatement\FinancialPosition;

use App\Models\Finance\tFin_Gl;

class BalanceSheetScheduledCtrl extends BalanceSheetScheduledBase
{
    protected function getJvNumbers(string $currentyear, string $previousyear): array
    {
        return [
            'current' => [$currentyear . '-12-204'],
            'previous' => [$previousyear . '-12-204'],
        ];
    }

    protected function getGlModel(): string
    {
        return tFin_Gl::class;
    }

    protected function shouldDeleteOnUnposted(): bool
    {
        return true;
    }

    protected function shouldApplyJvToAllBranches(): bool
    {
        return false;
    }

    protected function shouldExcludeLotInventories(): bool
    {
        return true;
    }
}
