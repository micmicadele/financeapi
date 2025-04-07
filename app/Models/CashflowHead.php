<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashflowHead extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tCashflowHead";

    public $primaryKey = "main_id";

    public $fillable = [
        'brcode',
        'transaction_month',
        'transaction_year',
        'posted',
        'last_user',
        'last_updated_at',
    ];

    public $timestamps = true;
}
