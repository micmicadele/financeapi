<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalJv extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_sjjvsum';
    protected $connection = 'tfinance';

    protected $fillable = [

        "jvnumber",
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
