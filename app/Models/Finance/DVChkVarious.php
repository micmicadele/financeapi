<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVChkVarious extends Model
{
    use HasFactory;

    protected $table = 'tDvChkVarious';
    protected $connection = 'tfinance';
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
