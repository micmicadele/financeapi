<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fin_Tbl_Areagpr extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_areagpr';
    protected $connection = 'tfinance';

    public $timestamps = false;
}
