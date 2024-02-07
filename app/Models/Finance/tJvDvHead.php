<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tJvDvHead extends Model
{
    use HasFactory;
    protected $table = 'tjvdvhead';
    protected $connection = 'sqlsrv';

    public $timestamps = false;
}
