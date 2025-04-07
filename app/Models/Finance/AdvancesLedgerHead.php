<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerHead extends Model
{
    use HasFactory;
    protected $table = 'tAdvLedgerHead';
    protected $connection = 'tfinance';

    protected $fillable = [
        'posted',
        'posted_remarks',
        "brcode",
        "empid",
        "tin",
        "acctcode",
        "acctname",
        "refdate",
        "refno",
        "particulars",
        "remarks"
    ];

    public $timestamps = false;
}
