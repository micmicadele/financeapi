<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalEntry extends Model
{
    use HasFactory;

    protected $table = 'fin_tbl_sjsum';
    protected $connection = 'tfinance';

    protected $fillable = [

        "brcode",
        "bookcode",
        "acctcode",
        "acctname",
        "debit",
        "credit",
        "date1",
        "date2",
        "expansion",
        "epi",
        "posted"
    ];

    public $timestamps = false;
}
