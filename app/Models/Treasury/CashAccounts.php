<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashAccounts extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tCashAccts';
    protected $primaryKey = 'UniqueID';
    public $timestamps = false;
}
