<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TFINTemp extends Model
{
    use HasFactory;
    protected $table = 'tfin_gl_temp';
    protected $connection = 'tfinance';

    protected $primaryKey = 'uid';

    // Mirrors tfin_gl's shape (see TFINGeneralLedger) — post() rolls rows from
    // this table into tfin_gl using exactly these columns.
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
