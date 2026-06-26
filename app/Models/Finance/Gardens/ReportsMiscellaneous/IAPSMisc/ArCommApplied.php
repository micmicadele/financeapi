<?php

namespace App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArCommApplied extends Model
{
     use TrimOnFetch;
 use HasFactory;
 protected $connection = 'tfinance';
 protected $table      = 'tAR_CommApplied';
 protected $primaryKey = 'uid';
}
