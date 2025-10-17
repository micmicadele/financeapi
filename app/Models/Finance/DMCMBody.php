<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMCMBody extends Model
{
    use HasFactory;
    protected $table = 'tDmCmBody';
    protected $connection = 'tfinance';
    protected $fillable = [
        'dmcm_no',
        'BrCode',
        'particulars',
        'debit',
        'credit',
        'monthly_due'
    ];
    public $timestamps = false;
}
