<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxPayers extends Model
{
    use HasFactory;
    protected $table = "tTaxPayer";
    protected $primaryKey = 'uid';
    protected $connection = 'tfinance';

    protected $fillable = [
        'TIN',
        'TIN1',
        'TIN2',
        'LastName',
        'FirstName',
        'MiddleName',
        'Suffix',
        'RegName',
        'PayeeName',
        'Address1',
        'Address2',
        'zipcode',
        'Individual',
        'purctype',
        'atc_code',
        'Remarks',
        'vat',
        'encodedby',
        'status',
    ];

    protected $casts = [
        'TIN' => 'string',
    ];

    public $timestamps = false;
}
