<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tfin_advances extends Model
{
    use HasFactory;
    protected $connection = "tfinance";
    protected $table = "tfin_advances";
    protected $fillable = ["myuid", "brcode", "empid", "empname", "refno", "particulars", "current_month", "comparative", "cutoffdate"];
    public $timestamps = false;
}
