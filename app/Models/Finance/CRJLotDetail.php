<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJLotDetail extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'fin_tbl_crjlot_detail';
    // okie
    protected $fillable = [
        'brcode',
        'orsource',
        'ornumber',
        'lotid',
        'areaid',
        'areaname',
        'lotprice',
        'totalprice',
        'paytype',
        'principal',
        'interest',
        'contractnumber',
        'contractyear',
        'headuid',
    ];
    public $timestamps = false;
}
