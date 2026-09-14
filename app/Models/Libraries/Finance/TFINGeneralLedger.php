<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINGeneralLedger extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tfin_gl';
    // Not `id` — Eloquent defaults to that and silently builds `WHERE id = NULL`
    // on any instance-based update/delete without this.
    protected $primaryKey = 'uid';
    public $fillable = [
        'brcode',
        'acctcode',
        'particulars',
        'debit',
        'credit',
        'cutoffdate',
        'remarks',
    ];
    public $timestamps = false;
}
