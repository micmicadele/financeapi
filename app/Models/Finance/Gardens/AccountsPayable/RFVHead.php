<?php

namespace App\Models\Finance\Gardens\AccountsPayable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RFVHead extends Model
{
    use HasFactory;
    protected $connection = 'tfinance';
    protected $table = 'trfvhead';

    protected $fillable = [
        'rfvamount'
    ];

    public $timestamps = false;
}
