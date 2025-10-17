<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVHead extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tDVHead';

    protected $fillable = [
        "preparedby",
        "checkedby",
        "auditedby",
        "recommendapp",
        "approvedby",
        "date1",
        "date2",
        "certno",
        'dateprinted',
        'brcode',
        'dvnumber',
        'dvdate',
        'payee',
        'tin',
        'terms',
        'particulars',
        'rpcfnumber',
        'rrfnumber',
        'encoded',
        'edited',
        'remarks',
        'vatable',
    ];

    public $timestamps = false;
}
