<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerNameList extends Model
{
    use HasFactory;
    protected $table = "tAdvLedgerNameList";
    protected $primaryKey = 'tin';
    protected $connection = 'tfinance';

    protected $fillable = [
        'empid',
        'tin',
        'disname',
        'division',
    ];

    public $timestamps = false;
}
