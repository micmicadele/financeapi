<?php

namespace App\Models\Treasury;

use App\Traits\TrimOnFetch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVCheckData extends Model
{
    use TrimOnFetch;
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = "tDvChkData";
    public $primaryKey = "uid";

    public $timestamps = false;

    public $fillable = [
        "brcode",
        "dvnumber",
        "bank",
        "accountnumber",
        "checkdate",
        "checknumber",
        "checkamount",
        "checkstatus",
        "payee",
        "tin",
        "releasedby",
        "clearedby",
        "cancelledby",
        "receivedby",
        "preparedon",
        "releasedon",
        "clearedon",
        "cancelledon",
        "transmitdate",
        "transmitfreq",
        "transmitfor",
        "ordinal",
        "remarks",
        "schedreldate",
        "prevchkstat",
        "cancelledfrom",
        "varioustag",
        "updated_date",
        "isScheduled",
        "schedule_date",
        "scheduled_by",


    ];
}