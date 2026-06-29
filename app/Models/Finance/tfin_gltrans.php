<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tFin_GlTrans extends Model
{
        use HasFactory;

        protected $connection = 'tfinance';
        protected $table      = 'tfin_gltrans';
        protected $fillable   = [
                "brcode",
                "acctcode",
                "refno",
                "refdate",
                "particulars",
                "debit",
                "credit",
                "balance",
                "cutoffdate",
                "remarks",
                "posted",
                "bbdr",
                "bbcr",
                "ebdr",
                "ebcr",
        ];
        public $timestamps = false;
}
