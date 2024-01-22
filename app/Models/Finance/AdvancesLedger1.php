<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesLedger1 extends Model
{
    use HasFactory;
    protected $table = 'tAdvancesLedger1';
    protected $primaryKey = 'uid';

    protected $fillable = [
        'amount',
    ];

    public $timestamps = false;
}
