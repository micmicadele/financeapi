<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DVHead extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tDVHead';

    protected $fillable = [
        'vatable',
        'dvnumber',
        'brcode',
        'dvtransmital',
        'dvdate',
        'payee',
        'tin',
        'terms',
        'duedate',
        'particulars',
        'refnumber',
        'payfrom',
        'payto',
        'certno',
        'rpcfnumber',
        'rrfnumber',
        'cancelled',
        'posted',
        'canceldate',
        'ContraBranch',
        'ContraBrCode',
        'preparedby',
        'checkedby',
        'auditedby',
        'recommendapp',
        'approvedby',
        'encoded',
        'edited',
        'jvnumber',
        'jvbrcode',
        'paidamount',
        'date1',
        'date2',
        'remarks',
        'dateprinted',
        'referenceDoc',
        'referenceNo',
        'invoicenumber',
        'project_code',
        'is_fundtransfer',
        'fundtrans_dvnum',
        'fundtrans_brcode',
        'fundtrans_account_from',
        'fundtrans_account_to',
    ];

    protected $casts = [
        'vatable' => 'integer',
    ];

    public $timestamps = false;
}
