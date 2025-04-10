<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalLot extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_sjlot';
    protected $connection = 'tfinance';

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

    // Define the relationship with SalesJournalHead model
    public function head()
    {
        return $this->belongsTo(SalesJournalHead::class, 'headuid', 'uid');
    }

    public function areagpr()
    {
        return $this->belongsTo(areaGPR::class, 'areaid', 'areaid');
    }

    public $timestamps = false;
}
