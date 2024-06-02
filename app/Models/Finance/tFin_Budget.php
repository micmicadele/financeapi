<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tFin_Budget extends Model
{
    use HasFactory;
    protected $connection = 'sqlsrv';
    protected $table = 'tfin_budget';
    public $timestamps = false;
}
