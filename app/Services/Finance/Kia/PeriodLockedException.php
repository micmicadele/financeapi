<?php

namespace App\Services\Finance\Kia;

/**
 * Thrown by PeriodGridService::assertOpen() when a write targets an already-posted
 * period. Controllers catch this and return the standard 409 lock response.
 */
class PeriodLockedException extends \RuntimeException {}
