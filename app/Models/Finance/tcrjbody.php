<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tcrjbody extends Model
{
    use HasFactory;
    protected $table = 'tcrjbody';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
