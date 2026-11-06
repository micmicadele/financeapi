<?php

namespace App\Services\Finance\Kia;

use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINGeneralLedger;

final class PeriodGridConfig
{
    private function __construct(
        public readonly string $modelClass,
        public readonly array $valueColumns,
        public readonly string $view,
        public readonly string $title,
        public readonly string $filePrefix,
    ) {}

    public static function ledger(): self
    {
        return new self(
            modelClass: TFINGeneralLedger::class,
            valueColumns: ['debit', 'credit'],
            view: 'Finance.Kia.PrintingForms.FinancialStatement.GeneralLedger.general-ledger-balance',
            title: 'GENERAL LEDGER ENTRY FORM',
            filePrefix: 'general-ledger',
        );
    }

    public static function budget(): self
    {
        return new self(
            modelClass: TFINBudget::class,
            valueColumns: ['amount'],
            view: 'Finance.Kia.PrintingForms.FinancialStatement.Budget.general-ledger-budget',
            title: 'BUDGET ENTRY FORM',
            filePrefix: 'budget',
        );
    }

    public function table(): string
    {
        return (new ($this->modelClass))->getTable();
    }
}
