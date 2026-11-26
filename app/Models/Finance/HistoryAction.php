<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryAction extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'history_actions';

    protected $primaryKey = 'uniqueid';

    public $timestamps = false;

    protected $fillable = [
        'brcode',
        'program_name',
        'transaction_number',
        'transaction_date',
        'action_type',
        'particulars',
        'empid',
        'reason',
        'audit_data',
    ];
}
