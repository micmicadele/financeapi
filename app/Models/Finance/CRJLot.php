<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJLot extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crjlot';
    protected $connection = 'tfinance';
}
