<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CancelledCheck extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tCancelledChk';

    protected $fillable = [
        'BankName',
        'AcctNum',
        'ChkNum',
        'CancelDate',
        'BrCode',
        'CancelledBy',
        'Remarks'
    ];

    public $timestamps = false;
}
