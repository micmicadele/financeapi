<?php

namespace App\Models\Buildtrack;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectLedger extends Model
{
    use HasFactory;

    protected $connection = 'buildtrack';
    protected $table = "contract_balance_ledger";
    protected $primaryKey =  'UniqueId';
    protected $fillable = [
        'BrCode',
        'ProjCode',
        'RefDoc',
        'RefNumber',
        'RefDate',
        'Amount',
        'RunBal',
    ];

    public $timestamps = false;
}
