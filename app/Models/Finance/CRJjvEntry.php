<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CRJjvEntry extends Model
{
    use HasFactory;
    protected $table = 'fin_tbl_crj_jventry';
    protected $connection = 'sqlsrv';
}
