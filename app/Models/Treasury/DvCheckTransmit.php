<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DvCheckTransmit extends Model
{
    use HasFactory;

    protected $connection = "tfinance";
    protected $table = "dvchktransmit";
    protected $fillable = [
        "sessionid",
        "brcode",
        "bank",
        "chkno",
        "tfor",
        "company",
        "dvno",
        "payee",
        "chkamt"
    ];
    public $timestamps = false;
}
