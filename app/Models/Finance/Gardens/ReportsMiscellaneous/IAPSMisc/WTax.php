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
 protected $fillable   = [
  'seq_no',
  'origbrcode',
  'brcode',
  'contnumber',
  'dvnumber',
  'refdoc',
  'tax_month',
  'recnum',
  'tin',
  'registered_name',
  'address1',
  'address2',
  'grossamt',
  'taxcode',
  'taxrate',
  'taxamt',
  'tinuid',
  'remarks',
  'modified',
  'isDeleted',
 ];
 public $timestamps = false;
}
