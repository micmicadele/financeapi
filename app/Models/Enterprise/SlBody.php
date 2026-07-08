<?php

namespace App\Models\Enterprise;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SlBody extends Model
{
    use HasFactory;
    protected $table = 'tSlBody';
    public $fillable = [
        "Runbal",
        "RefDate",
        'BrCode',
        'ContractNumber',
        'RefDoc',
        'RefNumber',
        'MiMonth',
        'InstNo',
        'CashInBank',
        'Mi',
        'ContRecLot',
        'ContRecPlan',
        'IntIncLot',
        'IntIncPlan',
        'OB',
        'AcctCode',
        'Debit',
        'Credit',
        'RunBal',
        'InsurancePrem',
        'RunBalTriv',
        'OBTriv',
    ];
    public $timestamps = false;
}
