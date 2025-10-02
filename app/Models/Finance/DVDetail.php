<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVDetail extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'tDvDetail';

    protected $fillable = [
        'brcode',
        'dvnumber',
        'acctcode',
        'acctname',
        'taxpayer',
        'tin',
        'gross',
        'dp',
        'credit',
        'debit',
        'amtpaid',
        'checknumber',
        'details',
        'remarks',
        'atc_code',
        'projectname',
        'projectid',
    ];

    public $timestamps = false;
}
