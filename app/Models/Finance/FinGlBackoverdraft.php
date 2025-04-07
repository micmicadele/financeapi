<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinGlBackoverdraft extends Model
{
    use HasFactory;
    protected $table = 'tfin_gl_bankoverdraft';
    protected $connection = 'tfinance';
    protected $fillable = ["brcode", "acctcode", "cutoffdate", "particulars", "amount"];
    public $timestamps = false;
}
