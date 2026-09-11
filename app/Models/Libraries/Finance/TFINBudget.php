<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINBudget extends Model
{
    use HasFactory;

    protected $table = "tfin_budget";

    protected $connection = 'tfinance';

    public $fillable = [
        'brcode',
        'acctcode',
        'particulars',
        'amount',
        'cutoffdate',
        'remarks',
    ];

    public $timestamps = false;
}
