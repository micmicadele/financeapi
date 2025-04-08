<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tOrderpayment extends Model
{
    use HasFactory;
    protected $table = 'tOrderpayment';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
