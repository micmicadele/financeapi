<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvBody extends Model
{
    use HasFactory;
    protected $connection = "tfinance";
    protected $table = "tJvBody";
    protected $fillable = [
        "jvnum",
        "acctcode",
        "acctname",
        "gross",
        "debit",
        "credit",
        "paidto",
        "tin",
        "details",
        "brcode",
        "remarks"
    ];
    public $timestamps = false;
}
