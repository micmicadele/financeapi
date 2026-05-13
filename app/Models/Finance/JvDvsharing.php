<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvDvsharing extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tJvDvsharing';
    protected $fillable = [
        'brcode',
        'jvno',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'uid',
    ];
}
