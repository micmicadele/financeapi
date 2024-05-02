<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLotPrice extends Model
{
    use HasFactory;
    protected $table = 'tLotPrice';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
