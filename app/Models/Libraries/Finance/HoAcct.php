<?php

namespace App\Models\Libraries\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HoAcct extends Model
{
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = "tHoAcct";

    public $timestamps = false;
}
