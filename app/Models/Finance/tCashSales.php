<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tCashSales extends Model
{
    use HasFactory;
    protected $table = 'tCashSales';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
