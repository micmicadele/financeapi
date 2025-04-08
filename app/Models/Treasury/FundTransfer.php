<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FundTransfer extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = "trea_tbl_fund_transfers";
    public $primaryKey = "id";

    public $fillable = [
        'accountnumber_from',
        'accountnumber_to',
        'brcode_from',
        'brcode_to',
        'check_number',
        'check_amount',
        'check_date',
        'particulars',
        'status',
        'bankname_from',
        'bankname_to',

    ];
}
