<?php

namespace App\Services\Finance\Kia;

use Carbon\CarbonImmutable;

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
