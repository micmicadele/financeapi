<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBCashAccounts extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'lbCashAccts';
    public $timestamps = false;
}
