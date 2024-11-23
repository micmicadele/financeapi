<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tSjHead extends Model
{
    use HasFactory;

    protected $table = 'tsjhead';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
