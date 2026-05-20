<?php

namespace App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InputTax extends Model
{

    use TrimOnFetch;
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tInputTax';
    public $timestamps = false;

}
