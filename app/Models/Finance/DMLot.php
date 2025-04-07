<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DMLot extends Model
{
    use HasFactory;

    protected $table = 'fin_tbl_dmlot';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
