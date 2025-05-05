<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFVBody extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'trfvbody';

    protected $fillable = [
        'acctcode',
        'acctname',
    ];

    public $timestamps = false;
}
