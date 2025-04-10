<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRM extends Model
{
    use HasFactory;
    protected $table = 'tcrm';
    protected $connection = 'tfinance';
    protected $primaryKey = 'UniqueId';

    public $fillable = [
        'BrCode',
        'BookCode',
        'ContNumber',
        'ContDate',
        'Mi',
        'PayMode',
        'BegBal',
        'TrivBegBal',
        'EpiBegBal',
        'CaBegBal',
        'TrivCaBegBal',
        'EpiCaBegBal',
        'ReBegBal',
        'TrBegBal',
        'UpBegBal',
        'DwBegBal',
        'SJ',
        'TrivSJ',
        'EpiSJ',
        'CrjCs',
        'TrivCs',
        'EpiCs',
        'CrjDp',
        'TrivDp',
        'EpiDp',
        'CrjFp',
        'TrivFp',
        'EpiFp',
        'CrjInst',
        'TrivInst',
        'EpiInst',
        'AdjEntry',
        'TrivAdj',
        'EpiAdj',
        'CaBalAmt',
        'TrivCaBalAmt',
        'EpiCaBalAmt',
        'EndBal',
        'TrivEndBal',
        'EpiEndBal',
        'ContStatus',
        'DateFrom',
        'DateTo',
        'AreaId',
        'AreaName',
        'Others',
        'Posted',
        'DevCost',
    ];

    public $timestamps = false;
}
