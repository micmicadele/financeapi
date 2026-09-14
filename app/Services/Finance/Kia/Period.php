<?php

namespace App\Services\Finance\Kia;

use Carbon\CarbonImmutable;

/**
 * One accounting month.
 *
 * Every GL/Budget table keys its rows on `cutoffdate` set to the first day of the
 * month. Before this existed each endpoint re-derived that date by hand, and the
 * ones that forgot (addChart) wrote rows the grid could never read back. Parse the
 * caller's raw date once, here, and pass the object around.
 *
 * Construction assumes the input has already passed a `date` validation rule —
 * CarbonImmutable::parse() throws on garbage, so validate first.
 */
final class Period
{
    private function __construct(private readonly CarbonImmutable $start) {}

    public static function fromInput(string $raw): self
    {
        return new self(CarbonImmutable::parse($raw)->startOfMonth());
    }

    /** First day of this month, as 'Y-m-d' — the value stored in `cutoffdate`. */
    public function start(): string
    {
        return $this->start->toDateString();
    }

    public function previous(): self
    {
        return new self($this->start->subMonth());
    }

    public function next(): self
    {
        return new self($this->start->addMonth());
    }

    public function year(): int
    {
        return (int) $this->start->format('Y');
    }

    public function __toString(): string
    {
        return $this->start();
    }
}
