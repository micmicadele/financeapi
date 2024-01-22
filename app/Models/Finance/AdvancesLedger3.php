<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedger3 extends Model
{
    use HasFactory;

    protected $table = 'tAdvancesLedger3';
    protected $primaryKey = 'uid';

    protected $fillable = [

        'myuid',
        'brcode',
        'empid',
        'refdate',
        'refno',
        'particulars',
        'amount',
        'cutoffdate'

    ];

    public $timestamps = false;
}
