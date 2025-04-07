<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashflowDetails extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tCashflowDetails";
    public $primaryKey = "uid";
    public $fillable = [
        'head_uid',
        'group',
        'account_name',
        'account_code',
        'dv',
        'dv_prev',
        'jv',
        'jv_prev',
        'crb',
        'crb_prev',
        'crj',
        'crj_prev',
    ];
    public $timestamps = false;
}
