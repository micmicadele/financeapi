<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMCMLedger extends Model
{
    use HasFactory;
    protected $table = 'tDmCm_Ledger';
    protected $connection = 'tfinance';
    protected $fillable = [
        'BrCode',
        'PayCoBrCode',
        'name',
        'advance_type',
        'memo_type',
        'dmcm_no',
        'AdvNumber',
        'jvnum',
        'dvnumber',
        'TransDate',
        'memo_amount',
        'memo_bal',
        'monthly_due',
        'ledger_remarks',
        'done'
    ];
    public $timestamps = false;
}
