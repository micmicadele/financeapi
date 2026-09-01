<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\TrimOnFetch;

class JVDvAr extends Model
{
    use HasFactory;
    use TrimOnFetch;

    protected $table = 'tJvDvAr';
    protected $connection = 'tfinance';
    protected $fillable = [
        'brcode',
        'jvnumber',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'contractnumber',
        'contractyear',
        'areaid',
        'plantype',
        'remarks',
        'cancelled',
        'canceldate',
    ];

    public $timestamps = false;
}
