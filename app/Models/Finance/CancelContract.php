<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CancelContract extends Model
{
    use HasFactory;

    protected $table = 'fin_tbl_cancelContract';
    protected $connection = 'tfinance';
    // okie
    public $fillable = [
        'brcode',
        'cancelDate',
        'ContractDate',
        'contractnumber',
        'ContractYear',
        'lot_bal',
        'triv_bal',
    ];
    public $timestamps = false;
}
