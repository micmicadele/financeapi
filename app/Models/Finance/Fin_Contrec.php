<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fin_Contrec extends Model
{
    use HasFactory;
    protected $table = 'tfin_contrec';
    protected $connection = 'tfinance';

    public $timestamps = false;
    public $fillable = [
        "brcode",
        "areaid",
        "areaname",
        "contyr",
        "v_current",
        "non_current",
        "cn_lot",
        "cn_plan",
        "cn_plan_plu",
        "cn_gold",
        "cn_epi",
        "cutoffdate",
    ];
}
