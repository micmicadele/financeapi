<?php

namespace App\Models\Treasury;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckBook extends Model
{
    use HasFactory;
    use TrimOnFetch;

    protected $connection = 'tfinance';
    protected $table = "tChckBook";
    protected $primaryKey = "UID";
    protected $fillable = [
        "BankName",
        "AcctNum",
        "ChkNumFr",
        "ChkNumTo",
        "LastChkNum",
        "ChkStat",
        "BrCode",
        "Remarks",
        "ChckPath",
        "AcctCode",
        "Issuer",
        "AcctType",
        "appath",
        "balfromap",
        "SharedBrCode",
        "Status"
    ];
    public $timestamps = false;
}
