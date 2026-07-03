<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class JvDefaultSign extends Model
{
    protected $connection = 'tfinance';
    protected $table = 'tJvDefaultSign';

    public $timestamps = false;

    protected $fillable = [
        'brcode',
        'preparedby',
        'checkedby',
        'approvedby',
    ];
}
