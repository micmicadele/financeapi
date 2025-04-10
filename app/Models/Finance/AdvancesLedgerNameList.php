<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerNameList extends Model
{
    use HasFactory;
    protected $table = 'tAdvLedgerNameList';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
