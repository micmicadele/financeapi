<?php

namespace App\Models\Gardens\IAPSReports;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFVHead extends Model
{
    use TrimOnFetch;
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tRfvHead';
}
