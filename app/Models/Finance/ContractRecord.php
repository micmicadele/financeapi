<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractRecord extends Model
{
    use HasFactory;

    protected $table = 'tfin_contrec';
    protected $connection = 'tfinance';
}
