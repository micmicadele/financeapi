<?php

namespace App\Models\Finance;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvDvHead extends Model
{
    use HasFactory;
    use TrimOnFetch;

    public $timestamps = false;

    protected $connection = 'tfinance';
    protected $table = 'tJvDvHead';
    protected $fillable = [
        'brcode',
        'jvnumber',
        'bookdate',
        'jvdate',
        'particulars',
        'dvnumber',
        'dvamount',
        'rrfnumber',
        'dmnumber',
        'cancelled',
        'posted',
        'canceldate',
        'bank',
        'acctno',
        'checkno',
        'preparedby',
        'checkedby',
        'approvedby',
        'encoded',
        'edited',
        'dvbrcode',
        'transtype',
        'canceldv',
        'prevjv',
        'temporaryjv',
        'referenceDoc',
        'referenceNo',
        'supplier',
    ];
}
