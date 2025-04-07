<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLotBuybody extends Model
{
    use HasFactory;
    protected $table = 'tLotBuybody';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
