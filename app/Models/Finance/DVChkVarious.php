<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVChkVarious extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tDvChkVarious';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'brcode',
        'dvnumber',
        'payee',
        'tin',
        'amount',
    ];

    public $timestamps = false;
}
