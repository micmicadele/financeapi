<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JvHead extends Model
{
    use HasFactory;
    protected $connection = "tfinance";
    protected $table = "tJvHead";
    protected $fillable = [
        "jvnum",
        "jvdate",
        "rfvnum",
        "amount",
        "recipient",
        "particular",
        "printed",
        "posted",
        "cancelled",
        "brcode",
        "remarks",
        "addedby",
        "cancelledby",
        "editedby",
        "preparedby",
        "preparedpos",
        "checkedby",
        "checkedpos",
        "approvedby",
        "approvedpos"
    ];
    public $timestamps = false;
}
