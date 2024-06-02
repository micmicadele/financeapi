<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesJournalTrivantage extends Model
{
    use HasFactory;

    protected $table = 'fin_tbl_sjtriv';
    protected $connection = 'sqlsrv';

    protected $fillable = [

        "headuid",
        "planprice",
        "vat",
        "sales",
        "trivtype",
        "saletype",
        "remarks",
        "category"
    ];

    public function sjlot()
    {
        return $this->belongsTo(SalesJournalLot::class, 'headuid');
    }
    
    public $timestamps = false;
}
