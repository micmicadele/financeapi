<?php

namespace App\Models\Finance\Gardens;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppliedCommission extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tAR_CommApplied';

    protected $primaryKey = 'uid';

    protected $fillable = [
        'brcode',
        'bookcode',
        'contractnumber',
        'cadate',
        'tin',
        'firstname',
        'middlname',
        'lastname',
        'suffix',
        'gross',
        'wtax',
        'taxcode',
        'taxrate',
        'net',
        'ordinal',
        'extracted',
        'remarks',
    ];

    public $timestamps = false;
}
