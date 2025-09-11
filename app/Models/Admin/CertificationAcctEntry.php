<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CertificationAcctEntry extends Model
{
    use HasFactory;

    protected $connection = 'iams';
    protected $table = "tCertificationAcctEntry";
    public $primaryKey = "CertNumber";

    protected $fillable = [
        "BrCode",
        "CertNumber",
        "AcctCode",
        "AcctName",
        "taxpayer",
        "tin",
        "details",
        "gross",
        "Debit",
        "Credit",
        "Remarks",
        "atc_code"
    ];


    public $timestamps = false;
}
