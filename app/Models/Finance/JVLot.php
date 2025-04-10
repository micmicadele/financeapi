<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JVLot extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_jvlot';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
