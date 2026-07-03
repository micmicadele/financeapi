<?php

namespace App\Models\Treasury;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DepositHist extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'trea_tbl_deposits_hist';
    public $primaryKey = 'uid';
    public $timestamps = false;

    protected $fillable = [
        'brcode',
        'acctcode',
        'amount',
        'collectiondate',
        'depositdate',
        'remarks',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'edited_by',
        'edit_date',
        'deposit_id',
    ];
}
