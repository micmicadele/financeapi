<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class areaGPRHist extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'fin_tbl_areagpr_hist';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'brcode',
        'bookcode',
        'expansion',
        'areaid',
        'areaname',
        'gpr',
        'devcost',
        'nyear',
        'remarks',
        'modifiedby',
        'uid',
    ];

    public $timestamps = false;
}
