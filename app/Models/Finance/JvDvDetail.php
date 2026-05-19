<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvDvDetail extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $connection = 'tfinance';

    protected $table = 'tJvDvDetail';

    protected $fillable = [
        'brcode',
        'jvnumber',
        'acctcode',
        'acctname',
        'taxpayer',
        'tin',
        'gross',
        'debit',
        'credit',
        'details',
        'remarks',
        'uid',
        'atc_code',
    ];

    public $timestamps = false;
}
