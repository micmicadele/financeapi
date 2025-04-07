<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advances extends Model
{
    use HasFactory;
    protected $table = 'tfin_advances';
    protected $connection = 'tfinance';
    protected $fillable = [
        'myuid',
        'brcode',
        'empid',
        'empname',
        'refno',
        'particulars',
        'current_month',
        'comparative',
        'cutoffdate',
    ];
    public $timestamps = false;
}
