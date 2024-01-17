<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankList extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = "trea_lib_banks";
    public $primaryKey = "bankid";
    public $timestamps = false;
    public $fillable = [
        'bankname',
        'bankinitial',
    ];
}