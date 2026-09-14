<?php

namespace App\Services\Finance\Kia;

use App\Models\Libraries\Finance\TFINBudget;
use App\Models\Libraries\Finance\TFINGeneralLedger;

/**
 * The handful of things that differ between the General Ledger grid and the
 * Budget grid — everything else (seeding, posted-lock, bucketing, printing) is
 * identical and lives in PeriodGridService.
 *
 * Named constructors rather than an interface with two implementations: every
 * field here is used by both call sites today, and a third grid (should one ever
 * show up) is a third named constructor, not a new class hierarchy.
 */
final class PeriodGridConfig
{
    /** @param string[] $valueColumns */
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
