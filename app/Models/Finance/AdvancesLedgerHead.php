<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerHead extends Model
{
    use HasFactory;
    protected $table = 'tAdvLedgerHead';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
