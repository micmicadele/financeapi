<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "trea_tbl_banks";
    public $primaryKey = "uid";
    public $timestamps = false;
    public $fillable = [
        'brcode',
        'company',
        'acctcode',
        'acctname',
        'acctnumber',
        'bankid',
        'BegBal',
        'uid',
        'accttype',
        'bankbranch',
        'begbalsetupdate',
        'status',
    ];
}
