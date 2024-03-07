<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tLots extends Model
{
    use HasFactory;
    protected $table = 'tLots';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
