<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerBody extends Model
{
    use HasFactory;
    protected $table = 'tAdvLedgerBody';
    protected $connection = 'tfinance';
    protected $primaryKey = 'uid';

    protected $fillable = [
        "myuid",
        "refdates",
        "refnos",
        "refdoc",
        "remarks",
        "begbal",
        "debit",
        "credit",
        "endbal",
        "cutoffdate"
    ];

    public $timestamps = false;
}
