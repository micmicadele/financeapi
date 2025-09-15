<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVUtility extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'lbDvUtility';

    protected $fillable = [
        'brcode',
        'uname',
        'supplier',
        'tin',
        'acctcode',
        'acctname',
        'ordinal',
        'normbal',
        'area',
        'paybrcode',
        'remarks',
    ];

    public $timestamps = false;
}
