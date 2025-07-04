<?php

namespace App\Models\Finance\Gardens;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoOrMaster extends Model
{
    use HasFactory;
    protected $connection = 'HO_IARS';
    protected $table = 'tOrMast';

    protected $primaryKey = 'UniqueId';

    protected $fillable = [
        'BrCode',
        'OrNumber',
        'OrDate',
        'CheckNumber',
        'CheckDate',
        'BankName',
        'RecAddress',
        'RefDoc',
        'RefDocName',
        'RefNumber',
        'RecFromName',
        'RecFrom',
        'Amount',
        'VAT',
        'Posted',
        'Cancelled',
        'OrSource',
        'Remarks',
        'PrNumber',
        'PrDate',
        'SoaNumber',
        'Ordinal',
        'ChkAmount',
        'OrNoApplied',
        'DateApplied',
        'Extracted',
        'EmpId',
    ];

    public $timestamps = false;
}
