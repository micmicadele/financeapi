<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JVSundries extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_jvsundries';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
