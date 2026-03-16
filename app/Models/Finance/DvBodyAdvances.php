<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DvBodyAdvances extends Model
{
    use HasFactory;
    protected $table = 'tDvBodyAdvances';
    protected $connection = 'tfinance';

    protected $fillable = [
        'brcode',
        'projectid',
        'projectname',
        'dvnumber',
        'acctcode',
        'acctname',
        'taxpayer',
        'tin',
        'gross',
        'dp',
        'debit',
        'credit',
        'ob',
        'details',
        'remarks',
        'atc_code',
    ];
    public $timestamps = false;
}
