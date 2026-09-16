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
    protected $primaryKey = 'uid';
    protected $fillable = [
        'seq_no',
        'recnum',
        'origbrcode',
        'brcode',
        'dvdate',
        'dvnumber',
        'refdoc',
        'tax_month',
        'tin',
        'registered_name',
        'address1',
        'address2',
        'gtservpurchase',
        'gtcappurchase',
        'gtothpurchase',
        'inputamt',
        'isDeleted',
        'tinuid',
        'modified'
    ];

    public $timestamps = false;

}
