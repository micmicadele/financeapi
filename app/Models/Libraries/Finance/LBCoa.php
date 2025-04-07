<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBCoa extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "lbCoA";
    protected $primaryKey = 'acctcode';

    protected $fillable = [
        'acctcode',
        'acctname',
        'banktype',
        'accttype',
        'remarks',
        'brcode',
        'bookcode',
        'status'
    ];

    public $timestamps = false;

    protected $casts = ['acctcode' => 'string'];
}
