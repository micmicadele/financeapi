<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinVpSched extends Model
{
    use HasFactory;
    protected $connection = "sqlsrv";
    protected $table = "tfin_vp_sched";
    protected $fillable = [
        "brcode",
        "dvdate",
        "dvnumber",
        "payee",
        "current_month",
        "comparative",
        "cutoffdate"
    ];
    public $timestamps = false;
}
