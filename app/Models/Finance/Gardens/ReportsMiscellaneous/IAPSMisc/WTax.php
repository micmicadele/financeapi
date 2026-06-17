<?php
namespace App\Models\Finance\Gardens\ReportsMiscellaneous\IAPSMisc;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WTax extends Model
{
 use TrimOnFetch;
 use HasFactory;
 protected $connection = 'tfinance';
 protected $table      = 'tWtax';
 protected $primaryKey = 'uid';

 public $timestamps = false;
}
