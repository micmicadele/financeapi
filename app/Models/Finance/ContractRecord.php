<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractRecord extends Model
{
    use HasFactory;

    protected $connection = 'tfinance';
    protected $table = 'tfin_contrec';

    public $timestamps = false;
}
