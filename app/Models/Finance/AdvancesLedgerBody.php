<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedgerBody extends Model
{
    use HasFactory;
    protected $table = 'tAdvLedgerBody';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
