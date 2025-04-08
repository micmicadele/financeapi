<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class fin_tbl_crjlot_detail extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crjlot_detail';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
