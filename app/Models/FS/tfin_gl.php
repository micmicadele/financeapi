<?php

namespace App\Models\FS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tfin_gl extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table      = 'tfin_gl';
    protected $fillable   = [
        "uid",
        "brcode",
        "acctcode",
        "particulars",
        "debit",
        "credit",
        "cutoffdate",
        "remarks",
    ];
    public $timestamps = false;
}
