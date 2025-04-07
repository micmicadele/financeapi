<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJjvEntry extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crj_jventry';
    protected $fillable = [
        'brcode',
        'bookcode',
        'date1',
        'date2',
        'jvno',
        'acctcode',
        'acctname',
        'debit',
        'credit',
        'expansion',
    ];
    protected $connection = 'tfinance';
    public $timestamps = false;
}
