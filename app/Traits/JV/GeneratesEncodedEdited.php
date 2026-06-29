<?php

namespace App\Traits\JV;

trait GeneratesEncodedEdited
{
    protected function generateEncodedEdited(string $empid): string
    {
        return trim($empid) . '-' . now()->format('YmdHis');
    }
}
