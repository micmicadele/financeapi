<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFVBody extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';

    protected $table = 'trfvbody';

    protected $fillable = [
        'rfvnum',
        'acctcode',
        'acctname',
        'paidto',
        'tin',
        'details',
        'gross',
        'debit',
        'credit',
        'brcode',
        'remarks',
        'atc_code',
    ];

    public $timestamps = false;

    public function headForBranch()
    {
        return RFVHead::query()
            ->where('brcode', $this->brcode)
            ->where('rfvnum', $this->rfvnum);
    }
}
