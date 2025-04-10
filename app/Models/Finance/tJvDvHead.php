<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJvDvHead extends Model
{
    use HasFactory;
    protected $table = 'tjvdvhead';
    protected $connection = 'tfinance';
    protected $fillable = [
        "brcode",
        "jvnumber",
        "bookdate",
        "jvdate",
        "particulars",
        "dvnumber",
        "dvamount",
        "rrfnumber",
        "dmnumber",
        "cancelled",
        "posted",
        "canceldate",
        "bank",
        "acctno",
        "checkno",
        "preparedby",
        "checkedby",
        "approvedby",
        "encoded",
        "edited",
        "remarks",
        "dvbrcode",
        "transtype",
        "canceldv",
        "prevjv",
        "temporaryjv",
        "referenceDoc",
        "referenceNo",
        "supplier"
    ];
    public $timestamps = false;
}
