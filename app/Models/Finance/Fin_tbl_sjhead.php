<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fin_tbl_sjhead extends Model
{
    use HasFactory;
    protected $connection = "tfinance";
    protected $table = "fin_tbl_sjhead";
    public $timestamps = false;
}
