<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CentralCOA extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'lb_central_coa';
    protected $fillable = [
        'acctcode',
        'acctname',
        'eg_group',
    ];

    public $timestamps = false;
}
