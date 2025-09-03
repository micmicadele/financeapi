<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMCMLedger extends Model
{
    use HasFactory;
    protected $table = 'tDmCm_Ledger';
    protected $connection = 'tfinance';
    public $timestamps = false;
}
