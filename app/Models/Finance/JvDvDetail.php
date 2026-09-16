<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class JvDvDetail extends Model
{
    use HasFactory;

    use TrimOnFetch;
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
        'cancelled',
        'canceldate',
    ];

    public $timestamps = false;
}
