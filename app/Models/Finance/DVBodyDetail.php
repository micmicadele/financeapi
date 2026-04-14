<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVBodyDetail extends Model
{
    use HasFactory;


    protected $table = 'tDvBodyDetail';
    protected $connection = 'tfinance';

    protected $fillable = [
        "brcode",
        "dvnumber",
        "acctcode",
        "acctname",
        "taxpayer",
        "tin",
        "gross",
        "debit",
        "credit",
        "amtpaid",
        "checknumber",
        "details",
        "atc_code",
    ];

    protected $casts = ['tin' => 'string'];

    public $timestamps = false;
}
