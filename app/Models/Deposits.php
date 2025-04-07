<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deposits extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "trea_tbl_deposits";
    public $primaryKey = "uid";
    public $timestamps = false;
    public $fillable = [
        'brcode',
        'acctcode',
        'amount',
        'collectiondate',
        'depositdate',
        'remarks',
    ];
}
