<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalLot extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_sjlot';
    protected $connection = 'sqlsrv';

    protected $fillable = [

        "headuid",
        "lotid",
        "areaid",
        "areaname",
        "lotprice",
        "lotstart",
        "lotend",
        "nolots",
        "amount",
        "pcf",
        "docfee",
        "markup",
        "vat",
        "appraisal",
        "sales",
        "saletype",
        "transtype",
        "remarks",
        "category"
    ];

    public $timestamps = false;
}
