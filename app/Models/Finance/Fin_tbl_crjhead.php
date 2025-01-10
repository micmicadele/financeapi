<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fin_tbl_crjhead extends Model
{
    use HasFactory;
    protected $connection = "sqlsrv";
    protected $table = "fin_tbl_crjhead";
    public $timestamps = false;
}
