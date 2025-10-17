<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PCVBody extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tpcvbody';
    protected $fillable = [
        'brcode',
        'pcvnum',
        'acctcode',
        'acctname',
        'paidto',
        'tin',
        'details',
        'gross',
        'debit',
        'credit',
        'atc_code'
    ];

    public $timestamps = false;
}
