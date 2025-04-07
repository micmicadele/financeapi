<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class areaGPR extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_areagpr';
    protected $connection = 'tfinance';
}
