<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SJTriv extends Model
{
    use HasFactory;

    protected $table = 'fin_tbl_sjtriv';
    protected $connection = 'tfinance';
}
