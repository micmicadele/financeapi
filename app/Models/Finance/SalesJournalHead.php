<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalHead extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_sjhead';
    protected $connection = 'tfinance';

    protected $fillable = [

        "brcode",
        "contno",
        "contdate",
        "contyear",
        "buyer",
        "term",
        "intrate",
        "instamt",
        "juanslife",
        "prevcn",
        "prevcp",
        "prevlots",
        "posted",
        "remarks",
        "nojl",
        "jlcn",
        "epi"
    ];

    public $timestamps = false;
}
