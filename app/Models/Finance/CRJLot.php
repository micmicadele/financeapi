<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJLot extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crjlot';
    // okie
    protected $fillable = [
        'brcode',
        'orsource',
        'ornumber',
        'paytype',
        'principal',
        'interest',
        'headuid',
    ];
    protected $connection = 'tfinance';
    public $timestamps = false;
}
