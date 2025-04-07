<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tFin_Gl extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tfin_gl';
    protected $fillable = [
        "brcode",
        "acctcode",
        "particulars",
        "debit",
        "credit",
        "balance",
        "cutoffdate",
        "remarks",
    ];
    protected $primaryKey = 'uid';
    public $timestamps = false;
}
