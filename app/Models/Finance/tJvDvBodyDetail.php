<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJvDvBodyDetail extends Model
{
    use HasFactory;
    protected $table = 'tjvdvbodydetail';
    protected $connection = 'tfinance';
    protected $fillable = ["brcode", "jvnumber", "acctcode", "acctname", "taxplayer", "tin", "gross", "debit", "credit", "details", "remarks", "atc_code"];
    public $timestamps = false;
}
