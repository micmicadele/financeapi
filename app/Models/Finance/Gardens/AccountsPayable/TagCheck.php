<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TagCheck extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tCancelledChk';

    protected $fillable = [
        'BrCode',
        'AcctNum',
        'ChkNum',
        'rfvNum',
        'TagId',
        'TagDate',
        'Remarks',
        'BankName',
        'Cancelled',
        'uid',
        'releasetag',
        'releasedate'
    ];

    public $timestamps = false;
}
