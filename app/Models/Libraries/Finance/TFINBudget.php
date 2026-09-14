<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINBudget extends Model
{
    use HasFactory;

    protected $table = "tfin_budget";

    protected $connection = 'tfinance';

    // Not `id` — Eloquent defaults to that and silently builds `WHERE id = NULL`
    // on any instance-based update/delete without this.
    protected $primaryKey = 'uid';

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
