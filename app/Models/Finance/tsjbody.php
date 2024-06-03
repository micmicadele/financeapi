<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tsjbody extends Model
{
    use HasFactory;
    protected $table = 'tsjbody';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
