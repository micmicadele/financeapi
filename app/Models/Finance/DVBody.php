<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVBody extends Model
{
    use HasFactory;

    protected $table = 'tDVBody';
    protected $connection = 'tfinance';
    protected $primaryKey = 'uniqueid';

    protected $fillable = [
        "brcode",
        "dvnumber",
        "acctcode",
        "acctname",
        "debit",
        "credit"
    ];

    public $timestamps = false;
}
